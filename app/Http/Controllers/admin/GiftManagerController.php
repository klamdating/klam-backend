<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\GiftManager;
use App\Models\UserGift;

use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;

class GiftManagerController extends Controller
{
    //
    public function __construct()
    {

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }
    public function index(Request $request)
    {
        // dd('gkjghfjg');
        $DB                     =   GiftManager::query();
        $searchVariable         =   array();
        $inputGet               =   Input::all();
        $sort_by_data           =   Input::get("sortBy");
        /* seacrching on the basis of username and email */
        if ((Input::all()) || isset($inputGet['display']) || isset($inputGet['page'])) {
            $searchData         =   Input::all();
            unset($searchData['display']);
            unset($searchData['_token']);

            if (isset($searchData['order'])) {
                unset($searchData['order']);
            }
            if (isset($searchData['sortBy'])) {
                unset($searchData['sortBy']);
            }
            if (isset($searchData['page'])) {
                unset($searchData['page']);
            }


            if (isset($searchData['from']) && $searchData['from'] != '' && isset($searchData['to']) && $searchData['to'] != '') {
                $DB->where("created_at", '>=', $searchData['from'] . " 00:00:00");
                $DB->where("created_at", '<=', $searchData['to'] . " 23:59:00");
                $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
                $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
            } else if (isset($searchData['from']) && $searchData['from'] != '') {
                $DB->where("created_at", '>=', $searchData['from'] . " 00:00:00");
                $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
            } else if (isset($searchData['to']) && $searchData['to'] != '') {
                $DB->where("created_at", '<=', $searchData['to'] . " 23:59:59");
                $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
            }
            unset($searchData['from']);
            unset($searchData['to']);
            //print_r($searchData);die;
            foreach ($searchData as $fieldName => $fieldValue) {

                if ($fieldName == 'status' && $fieldValue != '') {
                    $DB->where("$fieldName", '=', $fieldValue);
                } elseif (!empty($fieldValue)) {
                    $DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
                }
                $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
            }
        }
        $sortBy = (Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
        $order  = (Input::get('order')) ? Input::get('order')   : 'desc';

        $result =   $DB->select('*')
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.giftmanager.index', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    } // end listUsers

    public function status($Id, $value)
    {
        $DB = new GiftManager();
        // dd($value);
        $DB->where('id', $Id)->update(['status' => $value, 'updated_at' => date('Y-m-d h:i:s')]);
        return redirect()->route('admin.GiftManagerlist')
            ->with('success', 'Status has been updated successfully.');
    }

    public function delete($Id)
    {
        $DB             = GiftManager::find($Id);
        $gift_image = $DB->where('id', $Id)->value('gift_image');
        if (file_exists(public_path() . "/uploads/giftmanager/" . $gift_image)) {
            unlink(public_path() . "/uploads/giftmanager/" . $gift_image);
        }
        $DB->where('id', $Id)->delete();
        return redirect()->route('admin.GiftManagerlist')
            ->with('success', 'Gift has been deleted successfully.');
    }

    public function add()
    {
        return  View('admin.giftmanager.add');
    }
    public function save(Request $request)
    {

	
        $DB        = new GiftManager();
        $messages = [
            'gift_image.required' => 'Image is required.',
            'gift_image.image' => 'The type of the uploaded file should be an image.',
            'gift_image.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        ];
        $attributes = [
            'gift_image' => 'image',
        ];
        if ($request['gift_type'] == 1) {
            $validator = Validator::make(
                $request->all(),
                array(
                    'gift_name' => 'required|string|max:30|min:2|unique:gift_managers',
                    'gift_image' => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
                    'total_price_in_coin' => 'required|numeric|between:0,100000',
                    'description' => 'required',
                ),
                $messages,
                $attributes
            );
        } else {
            $validator = Validator::make(
                $request->all(),
                array(
                    'gift_name' => 'required|string|max:30|min:2|unique:gift_managers',
                    'gift_image' => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
					'total_price_in_coin' => 'numeric|between:0,100000',
                    'description' => 'required',
                ),
                $messages,
                $attributes
            );
        }

        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $file      = fileUpload($request->gift_image, '', "/uploads/giftmanager/");
            resize_image("/uploads/giftmanager/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/giftmanager/", 'file' => 'thumb-' . $file, 'type' => ''));

            $image = $file;
            $thumb = 'thumb-' . $file;
            $id = $DB->insertGetId([
                'gift_name'        => $request->gift_name,
                'gift_image'        => $file,
                'total_price_in_coin'    => $request->total_price_in_coin,
                'description'        => $request->description,
                'gift_type'        => $request->gift_type,

            ]);
            if (!$id) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success', trans("Gift has been added successfully."));
            return Redirect::to('admin/gift-manager-list');
            // admin/gift-manager-list
        }
    }

    public function edit($id)
    {
        $DB             = new GiftManager();

        $data = $DB->WHERE('id', $id)->first();

        return  View('admin.giftmanager.edit', compact('data'));
    }

    public function update($id, Request $request)
    {
        // dd($request->all());
        $data      = [];
        $DB        = new GiftManager();
        $messages = [
            'gift_image.required' => 'Image is required.',
            'gift_image.image' => 'The type of the uploaded file should be an image.',
            'gift_image.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        ];
        $attributes = [
            'gift_image' => 'image',
        ];
        if ($request['gift_type'] == 1) {
            $validator = Validator::make(
                $request->all(),
                array(
                    'gift_name' => 'required|string|max:30|min:2|unique:gift_managers,gift_name,' . $id,
                    'gift_image' => 'image|mimes:jpeg,jpg,png,gif|max:1024',
                    'total_price_in_coin' => 'required|numeric|between:0,100000',
                    'description' => 'required',
                ),
                $messages,
                $attributes
            );
        } else {
            $validator = Validator::make(
                $request->all(),
                array(
                    'gift_name' => 'required|string|max:30|min:2|unique:gift_managers,gift_name,' . $id,
                    'gift_image' => 'image|mimes:jpeg,jpg,png,gif|max:1024',
					'total_price_in_coin' => 'numeric|digits_between:1,4',
                    'description' => 'required',
                ),
                $messages,
                $attributes
            );
        }
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $data['gift_name'] = $request->gift_name;
            if (!empty($request->gift_image)) {
                $temp = $DB->where('id', $id)->value('gift_image');
                if ($temp != '') {
                    @unlink(public_path() . "/uploads/giftmanager/" . $temp);
                    @unlink(public_path() . "/uploads/giftmanager/thumb-" . $temp);
                }
                $file  = fileUpload($request->gift_image, $temp, "/uploads/giftmanager/");
                resize_image("/uploads/giftmanager/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/giftmanager/", 'file' => 'thumb-' . $file, 'type' => ''));

                $image = $file;
                $thumb = 'thumb-' . $file;
                $data['gift_image']  = $file;
                // $data['gift_image']  = fileUpload($request->gift_image, $temp, "/uploads/giftmanager/");
            }
            $data['total_price_in_coin'] = $request->total_price_in_coin;
            $data['description'] = $request->description;
            $data['gift_type'] = $request->gift_type;


            $update = $DB->where('id', $id)->update($data);
            // dd($update);
            if (!$update) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success', trans("Gift has been updated successfully."));
            return Redirect::to('admin/gift-manager-list');
        }
    }

    public function view($id)
    {
        $data = GiftManager::find($id);
        // dd($data);
        return  View('admin.giftmanager.view', compact('data'));
    }

    public function purchase_list()
    {
        try {

            $DB                     =   UserGift::query();
            $searchVariable         =   array();
            $inputGet               =   Input::all();
            $sort_by_data           =   Input::get("sortBy");
            /* seacrching on the basis of username and email */
            if ((Input::all()) || isset($inputGet['display']) || isset($inputGet['page'])) {
                $searchData         =   Input::all();
                unset($searchData['display']);
                unset($searchData['_token']);

                if (isset($searchData['order'])) {
                    unset($searchData['order']);
                }
                if (isset($searchData['sortBy'])) {
                    unset($searchData['sortBy']);
                }
                if (isset($searchData['page'])) {
                    unset($searchData['page']);
                }


                if (isset($searchData['from']) && $searchData['from'] != '' && isset($searchData['to']) && $searchData['to'] != '') {
                    $DB->where("user_gifts.created_at", '>=', $searchData['from'] . " 00:00:00");
                    $DB->where("user_gifts.created_at", '<=', $searchData['to'] . " 23:59:00");
                    $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
                    $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
                } else if (isset($searchData['from']) && $searchData['from'] != '') {
                    $DB->where("user_gifts.created_at", '>=', $searchData['from'] . " 00:00:00");
                    $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
                } else if (isset($searchData['to']) && $searchData['to'] != '') {
                    $DB->where("user_gifts.created_at", '<=', $searchData['to'] . " 23:59:59");
                    $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
                }
                unset($searchData['from']);
                unset($searchData['to']);
                //print_r($searchData);die;
                foreach ($searchData as $fieldName => $fieldValue) {

                    if ($fieldName == 'status' && $fieldValue != '') {
                        $DB->where("$fieldName", '=', $fieldValue);
                    } elseif (!empty($fieldValue)) {
                        if ($fieldName == "name_price") {
                            $DB->where("name", 'like', '%' . $fieldValue . '%');
                            $DB->Orwhere("price_coin", 'like', '%' . $fieldValue . '%');
                        } else {
                            $DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
                        }
                    }
                    $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
                }
            }
            $sortBy = (Input::get('sortBy')) ? Input::get('sortBy') : 'user_gifts.created_at';
            $order  = (Input::get('order')) ? Input::get('order')   : 'desc';
			
            $result =   $DB->select('user_gifts.*','user_gifts.created_at as userGiftCreated','gift_managers.gift_name','gift_managers.gift_image','receiver.full_name as receiverFullName')
                ->leftjoin('users', 'users.id', '=', 'user_gifts.user_id')
				->leftjoin('users as receiver', 'receiver.id', '=', 'user_gifts.receiver_id')
                 ->leftjoin('gift_managers', 'gift_managers.id', '=', 'user_gifts.gift_id')
                ->orderBy($sortBy, $order)
                ->paginate($this->paginate);

            $complete_string        =   Input::query();
            unset($complete_string["sortBy"]);
            unset($complete_string["order"]);
            $query_string           =   http_build_query($complete_string);
            $result->appends(Input::all())->render();
            return  View('admin.giftmanager.purchaselist', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }
}
