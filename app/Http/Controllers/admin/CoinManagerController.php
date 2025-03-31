<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\GiftManager;
use App\Models\CoinManager;
use App\Models\Point;

use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;

class CoinManagerController extends Controller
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
        $DB                     =   CoinManager::query();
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
        return  View('admin.coinmanager.index', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    }

    public function status($Id, $value)
    {
        $DB = new CoinManager();
        // dd($value);
        $DB->where('id', $Id)->update(['status' => $value, 'updated_at' => date('Y-m-d h:i:s')]);
        return redirect()->route('admin.CoinManagerlist')
            ->with('success', 'Status has been updated successfully.');
    }

    public function delete($Id)
    {
        $DB             = CoinManager::find($Id);
        // $gift_image = $DB->where('id',$Id)->value('gift_image');
        // if(file_exists(public_path()."/uploads/giftmanager/".$gift_image)){
        //     unlink(public_path()."/uploads/giftmanager/".$gift_image);
        // }
        $DB->where('id', $Id)->delete();
        return redirect()->route('admin.CoinManagerlist')
            ->with('success', 'CoinManager has been deleted successfully.');
    }

    public function add()
    {
        return  View('admin.coinmanager.add');
    }
    public function save(Request $request)
    {


        $DB  = new CoinManager();
        // $messages = [
        //     'gift_image.required' => 'Image is required.',
        //     'gift_image.image' => 'The type of the uploaded file should be an image.',
        //     'gift_image.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        // ];
        // $attributes = [
        //     'gift_image' => 'image',
        // ];
        $validator = Validator::make(
            $request->all(),
            array(
                'name' => 'required|min:2|max:30|unique:coins',
                'no_of_coin' => 'required|numeric|digits_between:1,8',
                'price' => 'required|numeric|between:0.1,100000',
                'description' => 'required',
            )
            // $messages,$attributes
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            // $file      = fileUpload($request->gift_image,'',"/uploads/giftmanager/");
            $id = $DB->insertGetId([
                'name'        => $request->name,
                'no_of_coin'    => $request->no_of_coin,
                'price'    => $request->price,
				'product_id'    => $request->product_id,
                'description'   => $request->description,


            ]);
            if (!$id) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success',"Coin pack has been added successfully.");
            return Redirect::to('admin/coin-manager-list');
            // admin/gift-manager-list
        }
    }

    public function edit($id)
    {
        $DB             = new CoinManager();

        $data = $DB->WHERE('id', $id)->first();


        return  View('admin.coinmanager.edit', compact('data'));
    }

    public function update($id, Request $request)
    {

        $data      = [];
        $DB        = new CoinManager();
        // $messages = [
        //     'gift_image.required' => 'Image is required.',
        //     'gift_image.image' => 'The type of the uploaded file should be an image.',
        //     'gift_image.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        // ];
        // $attributes = [
        //     'gift_image' => 'image',
        // ];
        $validator = Validator::make(
            $request->all(),
            array(
               'name' => 'required|min:2|max:30|unique:coins,name,' . $id,
                'no_of_coin' => 'required|numeric|digits_between:1,8',
                'price' => 'required|numeric|between:0.1,100000',
                'description' => 'required',

            )
            // $messages,$attributes
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $data['name'] = $request->name;

            $data['no_of_coin'] = $request->no_of_coin;
			$data['product_id'] = $request->product_id;
            $data['price'] = $request->price;
            $data['description'] = $request->description;



            $update = $DB->where('id', $id)->update($data);
            // dd($update);
            if (!$update) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }

            Session::flash('success', "Coin pack has been updated successfully.");
            return Redirect::to('admin/coin-manager-list');
        }
    }

    public function view($id)
    {
        $data = CoinManager::find($id);
        // dd($data);
        return  View('admin.coinmanager.view', compact('data'));
    }

    // public function purchase_list()
    // {
    //     $purchase_list = CoinManager::all();
    //     return view('admin.coinmanager.purchaselist', compact('purchase_list'));
    // }

    public function purchase_list()
    {
        try {

            $DB                     =   Point::query();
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
                    $DB->where("points.created_at", '>=', $searchData['from'] . " 00:00:00");
                    $DB->where("points.created_at", '<=', $searchData['to'] . " 23:59:00");
                    $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
                    $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
                } else if (isset($searchData['from']) && $searchData['from'] != '') {
                    $DB->where("points.created_at", '>=', $searchData['from'] . " 00:00:00");
                    $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
                } else if (isset($searchData['to']) && $searchData['to'] != '') {
                    $DB->where("points.created_at", '<=', $searchData['to'] . " 23:59:59");
                    $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
                }
                unset($searchData['from']);
                unset($searchData['to']);
                //print_r($searchData);die;
                foreach ($searchData as $fieldName => $fieldValue) {

                    if ($fieldName == 'user_name' && $fieldValue !='') {
                        $DB->whereHas('user', function ($q) use ($fieldValue) {
                            $q->where('full_name', 'like', '%' . $fieldValue . '%');
                        });
                    }
                    if ($fieldName == 'coin_name' && $fieldValue !='') {
                        $DB->where($fieldName, 'like', '%' . $fieldValue . '%');
                    }


                    $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
                }
            }
            $sortBy = (Input::get('sortBy')) ? Input::get('sortBy') : 'created_at';
            $order  = (Input::get('order')) ? Input::get('order')   : 'desc';

            $result =   $DB->select('points.*','users.full_name')
            ->where("points.action", 'PURCHASED')
				->leftJoin('users', 'points.user_id', '=', 'users.id')
				 ->orderBy($sortBy, $order)
                ->paginate($this->paginate);

            $complete_string        =   Input::query();
            unset($complete_string["sortBy"]);
            unset($complete_string["order"]);
            $query_string           =   http_build_query($complete_string);
            $result->appends(Input::all())->render();


            return  View('admin.coinmanager.purchaselist', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }
}
