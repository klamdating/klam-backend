<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Setting;
use App\Models\Interest;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

use Illuminate\Support\Facades\Request as Input;


use Illuminate\Http\Request;
use Response, Hash, DB, App, Config, Validator, Session, Redirect, URL, Auth, File;

class DropdownController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    public function exportExcel($name)
{
    if (!\Schema::hasTable($name)) {
        abort(404, 'Table not found.');
    }
    return Excel::download(new DynamicTableExport($name), $name . '.xlsx');
}


    public function add($type, Request $request)
    {
        if ($type == "body_types") {
            $permission = 'BODY_TYPE_ADD';
        } else if ($type == "drinking") {
            $permission = 'DRINKING_ADD';
        } else if ($type == "lifestyle_choices") {
            $permission = 'LIFESTYLE_CHOICES_ADD';
        } else if ($type == "looking_for") {
            $permission = 'LOOKING_FOR_ADD';
        } else if ($type == "religions") {
            $permission = 'RELIGION_ADD';
        } else if ($type == "workouts") {
            $permission = 'WORKOUT_ADD';
        } else if ($type == "partner") {
            $permission = 'PARTNER_ADD';
        } else if ($type == "genders") {
            $permission = 'GENDER_ADD';
        }
        else if ($type == "ethnicitys") {
            $permission = 'ETHNICTY_ADD';
        }
        else if ($type == "languages") {
            $permission = 'LANGUAGE_ADD';
        }
        else if ($type == "dietarys") {
            $permission = 'DIETARY_ADD';
        }
        else if ($type == "questions") {
            $permission = 'QUESTION_ADD';
        }
        else if ($type == "specializations") {
            $permission = 'SPECIALIZATION_ADD';
        }

        if (Auth::user()->hasPermission($permission) || Auth::user()->role_id == 2) {
            // User has the required permission, proceed with the action
            if ($request->all()) {
                if($type=='questions'){
                    $validator = Validator::make(
                        $request->all(),
                        array('name' => 'required|unique:' . $type . '|max:100|min:2',)
                    );
                }else{
                    $validator = Validator::make(
                        $request->all(),
                        array('name' => 'required|unique:' . $type . '|max:30|min:2',)
                    );
                }
               
                if ($validator->fails()) {
                    return redirect()->back()
                        ->withErrors($validator)->withInput();
                } else {
                    $db = DB::table($type);
                    // $db->name = $request->name;
                    $db->insert(['name' => $request->name]);
                    return redirect('/admin/dropdown/index/' . $type)
                        ->with('success', ucfirst($type) . ' has been added successfully.');
                }
            }
            if ($type == "questions") {
                return view('admin.dropdown.questionadd', compact('type'));
            }else{
                return view('admin.dropdown.add', compact('type'));
            }
           
        } else {
            // User does not have the required permission, handle the permission denied scenario
            abort(403); // You can customize this response as needed
        }
    }

    public function index($type, Request $request)
    {

        if ($type == "body_types") {
            $permission = 'BODY_TYPE_LIST';
        } else if ($type == "drinking") {
            $permission = 'DRINKING_LIST';
        } else if ($type == "lifestyle_choices") {
            $permission = 'LIFESTYLE_CHOICES_LIST';
        } else if ($type == "looking_for") {
            $permission = 'LOOKING_FOR_LIST';
        } else if ($type == "religions") {
            $permission = 'RELIGION_LIST';
        } else if ($type == "workouts") {
            $permission = 'WORKOUT_LIST';
        } else if ($type == "partner") {
            $permission = 'PARTNER_LIST';
        } else if ($type == "genders") {
            $permission = 'GENDER_LIST';
        }else if ($type == "ethnicitys") {
            $permission = 'ETHNICTY_LIST';
        }
        else if ($type == "languages") {
            $permission = 'LANGUAGE_LIST';
        }
        else if ($type == "dietarys") {
            $permission = 'DIETARY_LIST';
        } else if ($type == "questions") {
            $permission = 'QUESTION_LIST';
        }
        else if ($type == "specializations") {
            $permission = 'SPECIALIZATION_LIST';
        }

        if (Auth::user()->hasPermission($permission) || Auth::user()->role_id == 2) {
            $DB = DB::table($type);
            $searchVariable     =   array();
            $inputGet           =   $request->all();
            //if (isset($request->name) || isset($request->display) || isset($request->page)) {
            if ((Input::all()) || isset($inputGet['display']) || isset($inputGet['page'])) {
                $searchData         =   (array) $inputGet;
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

                foreach ($searchData as $fieldName => $fieldValue) { //echo 15;die;
                    if ($fieldName == 'status' && $fieldValue != '') {
                        $DB->where("$fieldName", '=', $fieldValue);
                    } else if (!empty($fieldValue)) {
                        $DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
                    }
                    $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
                }
            }
            $sortBy = ($request->sortBy) ? $request->sortBy : 'id';
            $order  = ($request->order) ? $request->order  : 'desc';
            $result = $DB->orderBy($sortBy, $order)->paginate($this->paginate);
            $complete_string        =   Input::query();
            unset($complete_string["sortBy"]);
            unset($complete_string["order"]);
            $query_string           =   http_build_query($complete_string);
            $result->appends(Input::all())->render();
            return view('admin.dropdown.index', compact('type', 'result', 'sortBy', 'order', 'query_string', 'searchVariable'));
        } else {
            // User does not have the required permission, handle the permission denied scenario
            abort(403); // You can customize this response as needed
        }
    }

    public function edit($Id, $type, Request $request)
    {
        $permission ='';
        if ($type == "body_types") {
            $permission = 'BODY_TYPE_EDIT';
        } else if ($type == "drinking") {
            $permission = 'DRINKING_EDIT';
        } else if ($type == "lifestyle_choices") {
            $permission = 'LIFESTYLE_CHOICES_EDIT';
        } else if ($type == "looking_for") {
            $permission = 'LOOKING_FOR_EDIT';
        } else if ($type == "religions") {
            $permission = 'RELIGION_EDIT';
        } else if ($type == "workouts") {
            $permission = 'WORKOUT_EDIT';
        } else if ($type == "partner") {
            $permission = 'PARTNER_EDIT';
        }else if ($type == "genders") {
            $permission = 'GENDER_EDIT';
        }else if ($type == "ethnicitys") {
            $permission = 'ETHNICTY_EDIT';
        }
        else if ($type == "languages") {
            $permission = 'LANGUAGE_EDIT';
        } else if ($type == "dietarys") {
            $permission = 'DIETARY_EDIT';
        }else if ($type == "questions") {
            $permission = 'QUESTION_EDIT';
        }else if ($type == "specializations") {
            $permission = 'SPECIALIZATION_EDIT';
        }

        if (Auth::user()->hasPermission($permission) || Auth::user()->role_id == 2) {
            $data  =   DB::table($type)->find($Id);
            if ($request->all()) {
                if($type=='questions'){
                    $validator = Validator::make(
                        $request->all(),
                        array('name' => 'required|min:2|max:100|unique:' . $type . ',name,' . $Id,)
                    );
                }else{
                    $validator = Validator::make(
                        $request->all(),
                        array('name' => 'required|min:2|max:30|unique:' . $type . ',name,' . $Id,)
                    );
                }
               
                if ($validator->fails()) {
                    return redirect()->back()
                        ->withErrors($validator)->withInput();
                } else {
                    DB::table($type)->where('id', $Id)->update(['name' => $request->name, 'updated_at' => date('Y-m-d h:i:s')]);
                    return redirect('/admin/dropdown/index/' . $type)
                        ->with('success', ucfirst($type) . ' has been updated successfully.');
                }
            }
            if ($type == "questions") {
                return view('admin.dropdown.questionedit', compact('type', 'data'));
            }else{
                return view('admin.dropdown.edit', compact('type', 'data'));
            }
           
        } else {
            // User does not have the required permission, handle the permission denied scenario
            abort(403); // You can customize this response as needed
        }
    }

    public function status($Id, $type, $value)
    {

        $permission = '';
        if ($type == "body_types") {
            $permission = 'BODY_TYPE_CHANGE_STATUS';
        } else if ($type == "drinking") {
            $permission = 'DRINKING_CHANGE_STATUS';
        } else if ($type == "lifestyle_choices") {
            $permission = 'LIFESTYLE_CHOICES_CHANGE_STATUS';
        } else if ($type == "looking_for") {
            $permission = 'LOOKING_FOR_CHANGE_STATUS';
        } else if ($type == "religions") {
            $permission = 'RELIGION_CHANGE_STATUS';
        } else if ($type == "workouts") {
            $permission = 'WORKOUT_CHANGE_STATUS';
        } else if ($type == "partner") {
            $permission = 'PARTNER_CHANGE_STATUS';
        } else if ($type == "genders") {
            $permission = 'GENDER_CHANGE_STATUS';
        }else if ($type == "ethnicitys") {
            $permission = 'ETHNICTY_CHANGE_STATUS';
        }
        else if ($type == "language") {
            $permission = 'LANGUAGE_CHANGE_STATUS';
        }else if ($type == "dietarys") {
            $permission = 'DIETARY_CHANGE_STATUS';
        }else if ($type == "questions") {
            $permission = 'QUESTION_CHANGE_STATUS';
        }
        else if ($type == "specializations") {
            $permission = 'SPECIALIZATION_CHANGE_STATUS';
        }

        if (Auth::user()->hasPermission($permission) || Auth::user()->role_id == 2) {
            DB::table($type)->where('id', $Id)->update(['status' => $value, 'updated_at' => date('Y-m-d h:i:s')]);
            return redirect('/admin/dropdown/index/' . $type)
                ->with('success', 'Status has been updated successfully.');
        } else {
            // User does not have the required permission, handle the permission denied scenario
            abort(403); // You can customize this response as needed
        }
    }

    public function delete($Id, $type)
    {
        DB::table($type)->where('id', $Id)->delete();
        return redirect('/admin/dropdown/index/' . $type)
            ->with('success', 'Data has been deleted successfully.');
    }

    public function interestList(Request $request)
    {

        $DB = DB::table('interests');
        $searchVariable     =   array();
        $inputGet           =   $request->all();
        if ((Input::all()) || isset($inputGet['display']) || isset($inputGet['page'])) {
            $searchData         =   (array) $inputGet;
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
            foreach ($searchData as $fieldName => $fieldValue) { //echo 15;die;
                if ($fieldName == 'status' && $fieldValue != '') {
                    $DB->where("$fieldName", '=', $fieldValue);
                } else if (!empty($fieldValue)) {
                    $DB->where("$fieldName", 'like', '%' . $fieldValue . '%');
                }
                $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
            }
        }
        $sortBy = ($request->sortBy) ? $request->sortBy : 'updated_at';
        $order  = ($request->order) ? $request->order  : 'desc';
        $result = $DB->orderBy($sortBy, $order)->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);


        $result->appends(Input::all())->render();
        return view('admin.dropdown.interestList', compact('result', 'sortBy', 'order', 'query_string', 'searchVariable'));
    }

    public function interestAdd(Request $request)
    {
        if ($request->all()) {
            $messages = [
                'image.required' => 'Image is required.',
                'image.image' => 'The type of the uploaded file should be an image.',
                'image.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
            ];
            $validator = Validator::make(
                $request->all(),
                array(
                    'name' => 'required|unique:interests|max:30|min:2',
                    'image'         => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
                ),
                $messages
            );
            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)->withInput();
            } else {
                //pr($request->image); die;
                $db = DB::table('interests');
                $file      = fileUpload($request->image, '', "/uploads/interests/");
                resize_image("/uploads/interests/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/interests/", 'file' => 'thumb-' . $file, 'type' => ''));

                $image = $file;
                $thumb = 'thumb-' . $file;
                $db->insert(['name' => $request->name, 'image' => $image, 'thumb' => $thumb]);
                return redirect('/admin/dropdown/interestList')
                    ->with('success', 'Interest has been added successfully.');
            }
        }
        return view('admin.dropdown.interestAdd');
    }

    public function interestStatus($Id, $value)
    {
        if ($value == 2) {
            $interestSetting = (int) Setting::where('name', "Number of Interest User Can Select")->pluck('value')->first();
            $activeInterestsCount = Interest::where('status', 1)->count();
            if ($activeInterestsCount - 1 < $interestSetting) {
                return redirect()->back()
                    ->with('error', 'The number of active interests is less than the allowed maximum as per the user settings.');
            }
        }


        DB::table('interests')->where('id', $Id)->update(['status' => $value, 'updated_at' => date('Y-m-d h:i:s')]);
        return redirect('/admin/dropdown/interestList')
            ->with('success', 'Status has been updated successfully.');
    }

    public function interestEdit($Id, Request $request)
    {

        $data  =   DB::table('interests')->find($Id);
        if ($request->all()) {
            $messages = [
                'image.required' => 'Image is required.',
                'image.image' => 'The type of the uploaded file should be an image.',
                'image.uploaded' => 'Failed to upload an image. The image maximum size is 1MB.'
            ];
            $validator = Validator::make(
                $request->all(),
                array(
                    'name'             => 'required|min:2|max:30|unique:interests,name,' . $Id,
                    'image'         => 'nullable|image|mimes:jpeg,jpg,png,gif|max:1024',
                ),
                $messages
            );
            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)->withInput();
            } else {
                if (!empty($request->image)) {
                    $file      = fileUpload($request->image, '', "/uploads/interests/");
                    resize_image("/uploads/interests/" . $file, 150, 150, false, array('folder' => public_path() . "/uploads/interests/", 'file' => 'thumb-' . $file, 'type' => ''));
                    $image = $file;
                    $thumb = 'thumb-' . $file;

                    $temp = DB::table('interests')->where('id', $Id)->value('image');
                    if ($temp != '') {
                        @unlink(public_path() . "/uploads/interests/" . $temp);
                        @unlink(public_path() . "/uploads/interests/thumb-" . $temp);
                    }
                    DB::table('interests')->where('id', $Id)->update(['name' => $request->name, 'updated_at' => date('Y-m-d h:i:s'), 'image' => $image, 'thumb' => $thumb]);
                } else {
                    DB::table('interests')->where('id', $Id)->update(['name' => $request->name, 'updated_at' => date('Y-m-d h:i:s')]);
                }

                return redirect('/admin/dropdown/interestList')
                    ->with('success', 'Interest has been updated successfully.');
            }
        }
        return view('admin.dropdown.interestEdit', compact('data'));
    }
    public function interestDelete($Id)
    {
        $temp = DB::table('interests')->where('id', $Id)->value('image');
        if ($temp != '') {
            @unlink(public_path() . "/uploads/interests/" . $temp);
            @unlink(public_path() . "/uploads/interests/thumb-" . $temp);
        }
        DB::table('interests')->where('id', $Id)->delete();
        return redirect('/admin/dropdown/interestList')
            ->with('success', 'Data has been deleted successfully.');
    }
}
