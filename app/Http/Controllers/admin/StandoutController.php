<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Standout;

use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;

class StandoutController extends Controller
{
    public function __construct()
    {

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    public function index(Request $request)
    {
        /* $DB =  new User();
		$DB = $DB->newQuery();

		$userData = $DB->with('photos')->withCount(['photos','photosx'])->get()->toArray();
		pr($userData);//die; */

        $DB                     =   Standout::query();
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
        return  View('admin.standout.index', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    } // end listUsers


    public function status($Id, $value)
    {
        $DB = new Standout();
        $DB->where('id', $Id)->update(['status' => $value, 'updated_at' => date('Y-m-d h:i:s')]);
        return redirect()->route('admin.Standoutlist')
            ->with('success', 'Status has been updated successfully.');
    }

    public function delete($Id)
    {
        $DB             = new Standout();
        $flag = $DB->where('id', $Id)->value('flag');
        if (file_exists(public_path() . "/uploads/standout/" . $flag)) {
            unlink(public_path() . "/uploads/standout/" . $flag);
        }
        $DB->where('id', $Id)->delete();
        return redirect()->route('admin.Standoutlist')
            ->with('success', 'Standout has been deleted successfully.');
    }

    public function add()
    {
        return  View('admin.standout.add');
    }

    public function save(Request $request)
    {
        $DB        = new Standout();
        $messages = [
            'flag.required' => 'Image is required.',
            'flag.image' => 'The type of the uploaded file should be an image.',
            'flag.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        ];
        $attributes = [
            'flag' => 'image',
        ];
        $validator = Validator::make(
            $request->all(),
            array(
                'name' => 'required|unique:standouts|max:30|min:2',
                'flag' => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
            ),
            $messages,
            $attributes
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $file      = fileUpload($request->flag, '', "/uploads/standout/");
            resize_image("/uploads/standout/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/standout/", 'file' => 'thumb-' . $file, 'type' => ''));

            $image = $file;
            $thumb = 'thumb-' . $file;
            $id = $DB->insertGetId([
                'name'        => $request->name,
                'flag'        => $file
            ]);
            if (!$id) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success', trans("Standout has been added successfully"));
            return Redirect::to('admin/standout-list');
        }
    }

    public function edit($id)
    {
        $DB             = new Standout();
        $data = $DB->WHERE('id', $id)->first();

        return  View('admin.standout.edit', compact('data'));
    }

    public function update($id, Request $request)
    {
        $data      = [];
        $DB        = new Standout();
        $messages = [
            'flag.required' => 'Image is required.',
            'flag.image' => 'The type of the uploaded file should be an image.',
            'flag.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        ];
        $attributes = [
            'flag' => 'image',
        ];
        $validator = Validator::make(
            $request->all(),
            array(
                'name' => 'required|min:2|max:30|unique:standouts,name,' . $id,
                'flag' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:1024',
            ),
            $messages,
            $attributes
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $data['name'] = $request->name;
            if (!empty($request->flag)) {
                $temp = $DB->where('id', $id)->value('flag');

                if ($temp != '') {
                    @unlink(public_path() . "/uploads/standout/" . $temp);
                    @unlink(public_path() . "/uploads/standout/thumb-" . $temp);
                }
                //$data['flag']  = fileUpload($request->flag,$temp,"/uploads/standout/");
                $file  = fileUpload($request->flag, $temp, "/uploads/standout/");
                resize_image("/uploads/standout/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/standout/", 'file' => 'thumb-' . $file, 'type' => ''));

                $image = $file;
                $thumb = 'thumb-' . $file;
                $data['flag']  = $file;
            }
            $update = $DB->where('id', $id)->update($data);
            if (!$update) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success', trans("Standout has been updated successfully"));
            return Redirect::to('admin/standout-list');
        }
    }
}
