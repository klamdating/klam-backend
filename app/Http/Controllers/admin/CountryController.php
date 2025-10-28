<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ConnectCountry;

use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;

class CountryController extends Controller
{
    public function __construct()
    {

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    public function index(Request $request)
    {
        $DB                     =   ConnectCountry::query();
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
            // dump($searchData); die;
            foreach ($searchData as $fieldName => $fieldValue) {
                if ($fieldName == 'status' && $fieldValue != '') {
                    $DB->where("$fieldName", '=', $fieldValue);
                } else if (!empty($fieldValue)) {
                    $DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
                }
                $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
            }
        }
        $sortBy                 =   (Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
        $order                  =   (Input::get('order')) ? Input::get('order')   : 'desc';

        $result =   $DB->select('*')
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.country.index', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    } // end listUsers


    public function status($Id, $value)
    {
        $DB             = new ConnectCountry();
        $DB->where('id', $Id)->update(['status' => $value, 'updated_at' => date('Y-m-d h:i:s')]);
        return redirect()->route('admin.Countrylist')
            ->with('success', 'Status has been updated successfully.');
    }

    public function delete($Id)
    {
        $DB             = new ConnectCountry();
        $flag = $DB->where('id', $Id)->value('flag');
        if (file_exists(public_path() . "/uploads/flag/" . $flag)) {
            unlink(public_path() . "/uploads/flag/" . $flag);
        }
        $DB->where('id', $Id)->delete();
        return redirect()->route('admin.Countrylist')
            ->with('success', 'Country has been deleted successfully.');
    }

    public function add()
    {
        return  View('admin.country.add');
    }

    public function save(Request $request)
    {

        $DB        = new ConnectCountry();
        $messages = [
            'flag.required' => 'Image is required.',
            'flag.image' => 'The type of the uploaded file should be an image.',
            'flag.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        ];
        $validator = Validator::make(
            $request->all(),
            array(
                'name' => 'required|unique:connect_countrys|max:30|min:2',
                'flag' => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
                'country_code' => 'required|numeric|digits_between:1,4|unique:connect_countrys',
            ),
            $messages
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            // $file      = fileUpload($request->flag, '', "/uploads/flag/", strtolower($request->name));
            $file      = fileUpload($request->flag, '', "/uploads/flag/", strtolower($request->name));
            resize_image("/uploads/flag/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/flag/", 'file' => 'thumb-' . $file, 'type' => ''));

            $image = $file;
            $thumb = 'thumb-' . $file;
            $id = $DB->insertGetId([
                'name'        => $request->name,
                'flag'        => $file,
                'country_code' => $request->country_code
            ]);
            if (!$id) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success', trans("Country has been added successfully"));
            return Redirect::to('admin/country-list');
        }
    }

    public function edit($id)
    {
        $DB             = new ConnectCountry();
        $data = $DB->WHERE('id', $id)->first();

        return  View('admin.country.edit', compact('data'));
    }

    public function update($id, Request $request)
    {
        $data      = [];
        $DB        = new ConnectCountry();
        $messages = [
            'flag.required' => 'Image is required.',
            'flag.image' => 'The type of the uploaded file should be an image.',
            'flag.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
        ];
        $validator = Validator::make(
            $request->all(),
            array(
                'name' => 'required|min:2|max:30|unique:connect_countrys,name,' . $id,
                'flag' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:1024',
                'country_code' => 'required|numeric|digits_between:1,4|unique:connect_countrys,country_code,' . $id,
            ),
            $messages
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $data['name'] = $request->name;
            $data['country_code'] = $request->country_code;
            // if (!empty($request->flag)) {
            //     $temp = $DB->where('id', $id)->value('flag');
            //     $data['flag']  = fileUpload($request->flag, $temp, "/uploads/flag/", strtolower($request->name));
            // }
            if (!empty($request->flag)) {
                $temp = $DB->where('id', $id)->value('flag');
                if ($temp != '') {
                    @unlink(public_path() . "/uploads/flag/" . $temp);
                    @unlink(public_path() . "/uploads/flag/thumb-" . $temp);
                }
                $file  = fileUpload($request->flag, $temp, "/uploads/flag/", strtolower($request->name));
                resize_image("/uploads/flag/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/flag/", 'file' => 'thumb-' . $file, 'type' => ''));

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
            Session::flash('success', trans("Country has been updated successfully"));
            return Redirect::to('admin/country-list');
        }
    }
}
