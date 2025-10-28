<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Nationality;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\NationalityExport;
use Illuminate\Support\Facades\Request as Input;

use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;

class NationalityController extends Controller
{
    public function __construct()
    {

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

        public function exportExcel()
        {
            return Excel::download(new NationalityExport, 'nationality.xlsx');
        }

    public function index(Request $request)
    {
        $DB                     =   Nationality::query();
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
            foreach ($searchData as $fieldName => $fieldValue) {
                if ($fieldName == 'status' && $fieldValue != '') {
                    $DB->where("$fieldName", '=', $fieldValue);
                } elseif (!empty($fieldValue)) {
                    $DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
                }
                $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
            }
        }
        $sortBy = (Input::get('sortBy')) ? Input::get('sortBy') : 'id';
        $order  = (Input::get('order')) ? Input::get('order')   : 'desc';

        $result =   $DB->select('*')
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.nationality.index', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    } // end listUsers


    public function status($Id, $value)
    {
        $DB = new Nationality();
        $DB->where('id', $Id)->update(['status' => $value, 'updated_at' => date('Y-m-d h:i:s')]);
        return redirect()->route('admin.Nationalitylist')
            ->with('success', 'Status has been updated successfully.');
    }

    public function delete($Id)
    {
        $DB             = new Nationality();
        $flag = $DB->where('id', $Id)->value('flag');
        if (file_exists(public_path() . "/uploads/nationality/" . $flag)) {
            unlink(public_path() . "/uploads/nationality/" . $flag);
        }
        $DB->where('id', $Id)->delete();
        return redirect()->route('admin.Nationalitylist')
            ->with('success', 'Nationality has been deleted successfully.');
    }

    public function add()
    {
        return  View('admin.nationality.add');
    }

    public function save(Request $request)
    {
        $DB        = new Nationality();
        $messages = [
            'flag.required' => 'Flag is required.',
            'flag.image' => 'The type of the uploaded file should be an flag.',
            'flag.uploaded' => 'Failed to upload an flag. The flag maximum size is 1MB.'
        ];
        $validator = Validator::make(
            $request->all(),
            array(
                'name' => 'required|unique:nationalities|max:30|min:2',
                'flag' => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
            ),
            $messages
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            // $file      = fileUpload($request->flag, '', "/uploads/flag/");
            $file      = fileUpload($request->flag, '', "/uploads/nationality/");
            resize_image("/uploads/nationality/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/nationality/", 'file' => 'thumb-' . $file, 'type' => ''));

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
            Session::flash('success', trans("Nationality has been added successfully"));
            return Redirect::to('admin/nationality-list');
        }
    }

    public function edit($id)
    {
        $DB             = new Nationality();
        $data = $DB->WHERE('id', $id)->first();

        return  View('admin.nationality.edit', compact('data'));
    }

    public function update($id, Request $request)
    {
        $data      = [];
        $DB        = new Nationality();
        $validator = Validator::make(
            $request->all(),
            array(
                'name' => 'required|min:2|max:30|unique:nationalities,name,' . $id,
            )
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $data['name'] = $request->name;
            // if (!empty($request->flag)) {
            //     $temp = $DB->where('id', $id)->value('flag');
            //     $data['flag']  = fileUpload($request->flag, $temp, "/uploads/flag/");
            // }
            if (!empty($request->flag)) {
                $temp = $DB->where('id', $id)->value('flag');

                if ($temp != '') {
                    @unlink(public_path() . "/uploads/nationality/" . $temp);
                    @unlink(public_path() . "/uploads/nationality/thumb-" . $temp);
                }
                //$data['flag']  = fileUpload($request->flag,$temp,"/uploads/standout/");
                $file  = fileUpload($request->flag, $temp, "/uploads/nationality/");
                resize_image("/uploads/nationality/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/nationality/", 'file' => 'thumb-' . $file, 'type' => ''));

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
            Session::flash('success', trans("Nationality has been updated successfully"));
            return Redirect::to('admin/nationality-list');
        }
    }
}
