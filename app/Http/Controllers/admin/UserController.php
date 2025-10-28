<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\CoachSubscription;
use App\Models\UserVerification;
use Illuminate\Support\Facades\Request as Input;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\UsersExport;

use Illuminate\Http\Request;
use  Hash, DB,  Config, Validator, Session, Redirect, Auth, File;
use App\Helper2\Helper2;

class UserController extends Controller
{
    public function __construct()
    {

        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    /**
     * Function is used to logout admin user
     *
     * @param null
     *
     * @return view page.
     */
    public function exportExcel()
{
    return Excel::download(new UsersExport, 'users.xlsx');
}
    public function logout(Request $request)
    {
        Auth('admin')->logout();
        $url = url()->previous();
        if ($request->session()->has('link')) {
            $request->session()->forget('link');
        }
        return redirect($url)->with('success', 'You are now logged out.');;
    } // end adminLogout()

    public function showEditProfile()
    {
        $authId = Auth::user()->id;
        $authDetail = User::WHERE('id', $authId)->first();
        $phonecode = DB::table('connect_countrys')->select('dial_code', 'id', DB::raw("concat(name, ' (', dial_code,')') as full_name"))->orderBy('name')->pluck('full_name', 'dial_code');
        return view('admin.user.editProfile', compact('authDetail','phonecode'));
    }

    public function UpdateProfile(Request $request)
    {
        $authId = Auth::user()->id;

		Validator::extend('phone_unick', function ($attribute, $value, $parameters) {
            $temp = str_replace('+', '', $parameters[0]);
            $usersData = DB::table('users')->where('id', '!=', $parameters[1])->where('phone_number', $temp)->first();
            if (is_object($usersData)) {
                return false;
            } else {
                return true;
            }
        });


        $rules = array(
            'first_name'     => 'required|max:30|min:2',
            'last_name'     => 'required|max:30|min:2',
            'email'         => ['required','email','max:100','min:2',Rule::unique('users', 'email')->ignore($authId)],
            'phone_number'     => 'required|numeric|digits_between:6,12|phone_unick:' . $request->contry_code . '-' . $request->phone_number . ',' . $authId,
        );
        $validator = Validator::make($request->all(), $rules,
            array(
                'phone_number.phone_unick' => 'Phone number already exists.'
            ));
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $user               = 	User::find($authId);
			$userOld            = 	clone $user;

            $image = $request->file('image');
            if (is_object($image)) {
                $imagename = $authId . "_" . time() . '.' . $image->getClientOriginalExtension();
                $path = public_path() . '/uploads/admin/';
                File::makeDirectory($path, $mode = 0777, true, true);

                $image->move("/uploads/admin/", $imagename);
                $user->image = "/uploads/admin/" . $imagename;
                if (!empty($userOld->image) ) {
                    @unlink($userOld->image);

                }
                Auth::user()->image = $user->image;
                // $imageName = $imagename;
            }

            $user->first_name    = $request->first_name;
            $user->last_name    = $request->last_name;
            $user->full_name    = $request->first_name . " " . $request->last_name;
            $user->email           = $request->email;
            $request->contry_code    =    str_replace('+', '', $request->contry_code);
            $user->phone_number = $request->contry_code . '-' . $request->phone_number;
            $user->save();
            return redirect()->route('edit-profile')
                ->with('success', 'Account info updated successfully.');
        }
    }

    public function ChangePassword()
    {

        return view('admin.user.change-password', compact([]));
    }

    public function updatePassword(Request $request)
    {
        $authId = Auth::user()->id;

        $messages = array(
            'new_password.required'                 => trans('The New Password field is required.'),
            'new_password_confirmation.required'     => trans('The confirm password field is required.'),
            'new_password.confirmed'                 => trans('The confirm password must be match to new password.'),
            'new_password.min'                         => trans('The password must be at least 8 characters.'),
            'new_password_confirmation.min'         => trans('The confirm password must be at least 8 characters.'),
            "new_password.custom_password"            =>    "Password must have combination of numeric, alphabet and special characters.",
            "current_password.regex"                =>    "Your password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character.",
            "new_password.regex"                    =>    "Your password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character.",
            "confirm_password.regex"                =>    "Your password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character.",
        );

        $validator = Validator::make(
            $request->all(),
            array(
                'current_password'     => ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:30', 'min:8'],
                'new_password'        => ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:30', 'min:8'],
                'confirm_password'  => ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:30', 'min:8', 'same:new_password'],

            ),
            $messages
        );

        // Check if the new password is the same as the old password
        if (Hash::check($request->new_password, Auth::user()->password)) {
           // return redirect()->back()->withErrors(['new_password' => 'New password must be different from  current password'])->withInput();
		   $request->session()
                        ->flash('error', 'New password must be different from current password.');
                    return back()->withInput();
        }

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $profileDetails = User::where('id', $authId)->first();
            if (!empty($profileDetails)) {
                $old_password = $profileDetails->password;
                if (Hash::check($request->current_password, $old_password)) {

                    $data_array = ['password' => Hash::make($request->new_password)];

                    User::WHERE('id', $authId)->update($data_array);

                    $request->session()
                        ->flash('success', 'Password has been updated successfully.');

                    return back();
                } else {
                    $request->session()
                        ->flash('error', 'Current password does not match');
                    return back()->withInput();
                }
            }
        }
    }

   

     public function listUsers(Request $request)
    {
        $DB                     =   User::query();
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
                    unset($searchData['start_from']);
                    unset($searchData['start_to']);

                    foreach ($searchData as $fieldName => $fieldValue) {
                        $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
                    }

                if ($request->filled('full_name_mobile')) {
            $full_name_mobile = $request->input('full_name_mobile');
            $phone_number = $request->input('phone_number');
            $DB->orWhere(function ($query) use ($full_name_mobile) {
                    $query->where('full_name', 'like', '%' . $full_name_mobile . '%')
                        ->orWhereRaw("REPLACE(phone_number, '+', '') LIKE ?", ['%' . str_replace('+', '', $full_name_mobile) . '%']);
                });
            }


            if ($request->filled('status')) {
                $DB->where('status', $request->input('status'));
            }

            if ($request->filled('subscription_type')) {
                if($request->input('subscription_type')==0){
                $DB->where('subscription_plan',1);
                }else{
                    $DB->where('subscription_plan', '!=', 1);

                }
                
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
        }

        $sortBy                 =   (Input::get('sortBy')) ? Input::get('sortBy') : 'id';
        $order                  =   (Input::get('order')) ? Input::get('order')   : 'DESC';

        $result =   $DB->select('users.*')
            ->where('users.role_id', 1)
            ->where('users.is_deleted', 0)
            ->where('users.status','!=' ,3)
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.user.listUser', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    } // end listUsers

    public function listcoaches(Request $request)
    {
        $DB                     =   User::query();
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
                    unset($searchData['start_from']);
                    unset($searchData['start_to']);

                    foreach ($searchData as $fieldName => $fieldValue) {
                        $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
                    }

                if ($request->filled('full_name_mobile')) {
            $full_name_mobile = $request->input('full_name_mobile');
            $phone_number = $request->input('phone_number');
            $DB->orWhere(function ($query) use ($full_name_mobile) {
                    $query->where('full_name', 'like', '%' . $full_name_mobile . '%')
                        ->orWhereRaw("REPLACE(phone_number, '+', '') LIKE ?", ['%' . str_replace('+', '', $full_name_mobile) . '%']);
                });
            }


            if ($request->filled('status')) {
                $DB->where('coaches.status', $request->input('status'));
            }

            if ($request->filled('subscription_type')) {
                if($request->input('subscription_type')==0){
                $DB->where('subscription_plan',1);
                }else{
                    $DB->where('subscription_plan', '!=', 1);

                }
                
            }

            if (isset($searchData['from']) && $searchData['from'] != '' && isset($searchData['to']) && $searchData['to'] != '') {
                $DB->where("coaches.created_at", '>=', $searchData['from'] . " 00:00:00");
                $DB->where("coaches.created_at", '<=', $searchData['to'] . " 23:59:00");
                $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
                $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
            } else if (isset($searchData['from']) && $searchData['from'] != '') {
                $DB->where("coaches.created_at", '>=', $searchData['from'] . " 00:00:00");
                $searchVariable =   array_merge($searchVariable, array('from' => $searchData['from']));
            } else if (isset($searchData['to']) && $searchData['to'] != '') {
                $DB->where("coaches.created_at", '<=', $searchData['to'] . " 23:59:59");
                $searchVariable =   array_merge($searchVariable, array('to' => $searchData['to']));
            }
        }

        $sortBy                 =   (Input::get('sortBy')) ? Input::get('sortBy') : 'id';
        $order                  =   (Input::get('order')) ? Input::get('order')   : 'DESC';
   $result =   $DB->select('users.*','coaches.status as coach_status','coaches.specialization','coaches.profile_completed','coaches.bio','coaches.amount')
            ->Join('coaches', 'coaches.user_id', '=', 'users.id')
            ->where('users.role_id', 1)
            ->where('users.is_deleted', 0)
             ->where('users.status','!=' ,3)
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);
            
            $subscribersByCoach = DB::table('coach_subscriptions')
    ->select('coach_id', DB::raw('COUNT(*) as total_subscribers'))
    ->groupBy('coach_id')
    ->pluck('total_subscribers', 'coach_id')
    ->toArray();
        foreach ($result as $coach) {
            $coach->subscribersByCoach = isset($subscribersByCoach[$coach->id]) ? $subscribersByCoach[$coach->id] : 0;
        }
        $specializations = DB::table('specializations')->pluck('name', 'id')->toArray();
        foreach ($result as $coach) {
            if (!empty($coach->specialization)) {
                $ids = explode(',', $coach->specialization);
                $names = [];
                foreach ($ids as $id) {
                    if (isset($specializations[$id])) {
                        $names[] = $specializations[$id];
                    }
                }
                $coach->specialization_names = implode(', ', $names);
            } else {
                $coach->specialization_names = '';
            }
        }

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.user.listCoach', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    } // end listUsers


    public function keyword_search(Request $request)
    {
        try {
            $keyword = $request['keyword'];
            if (empty($keyword)) {
                $suggestions = [];
            } else {
                $suggestions = User::where('full_name', 'like', '%' . $keyword . '%')->where('role_id', 1)->where('is_deleted',0)->orderBy('full_name')->take(10)->pluck('full_name')->all();
            }
            return response()->json($suggestions);
        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }


    public function status($Id, $value)
    {
        DB::table('users')->where('id', $Id)->update(['status' => $value, 'auth_token' => '','device_token'=>'']);
        Session::flash('success', trans("Status has been updated successfully."));
        return redirect()->back();
    }

       public function coachstatus($Id, $value, Request $request)
    {
        $reason = $request->input('reason');
         $profileData = User::where('id', $Id)->first();
        if ($value == 3 && $reason) {
          DB::table('coaches')->where('user_id', $Id)->update(['status' => $value,'reason' => $reason]);
            Session::flash('success', trans("Status has been updated successfully. Reason: " . $reason));
            $notification_data = ["user_id" => $profileData->id, "type" => "status_changed", "title" => "Your coach profile has been rejected.", "description" => " Your coach profile has been rejected by admin due to " . $reason, "link_id" => $profileData['id']];
            Helper2::sendPushNotification($profileData, $notification_data);
        } else {
             DB::table('coaches')->where('user_id', $Id)->update(['status' => $value]);
            Session::flash('success', trans("Status has been updated successfully."));
            $notification_data = ["user_id" => $profileData->id, "type" => "status_changed", "title" => "Your coach profile has been Approved.", "description" => " Your coach profile has been Approved by admin.", "link_id" => $profileData['id']];
            Helper2::sendPushNotification($profileData, $notification_data);
        }
       
  

        return redirect()->back();
    }

    public function delete($Id)
    {
        die;
        DB::table('users')->where('id', $Id)->delete();
        return redirect()->route('admin.listUsers')
            ->with('success', 'User has been deleted successfully.');
    }

    public function addUser()
    {
        die;
        $phonecode = DB::table('connect_countrys')->select('dial_code', 'id', DB::raw("concat(name, ' (', dial_code,')') as full_name"))->orderBy('name')->pluck('full_name', 'id');
        $religions = DB::table('religions')->where('status', 1)->pluck('name', 'id')->all();
        $body_types = DB::table('body_types')->where('status', 1)->pluck('name', 'id')->all();
        $looking_for = DB::table('looking_for')->where('status', 1)->pluck('name', 'id')->all();
        return  View('admin.user.add', compact('phonecode', 'religions', 'body_types', 'looking_for'));
    }

    public function saveUser(Request $request)
    {
        Validator::extend('phone_unick', function ($attribute, $value, $parameters) {
            $temp = str_replace('+', '', $parameters[0]);
            $usersData = DB::table('users')->where('phone_number', $temp)->first();
            if (is_object($usersData)) {
                return false;
            } else {
                return true;
            }
        });
        $validator                  =   Validator::make(
            $request->all(),
            array(
                'full_name'                => 'required',
                //'phone_number'  => 'required|min:10|numeric|phone_unick:' . $request->contry_code . '-' . $request->phone_number,
                'phone_number'  => 'required|digits_between:6,12|numeric',
                'image'         => 'nullable|image|mimes:jpeg,jpg,png,gif|max:1024',
                'height_type'   => 'required|in:Feet,Cm',
                'height'        => 'required|numeric',
            ),
            array(
                'phone_number.phone_unick' => 'Phone number already exists.'
            )
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $phonecode = DB::table('connect_countrys')->where('id', $request->contry_code)->pluck('dial_code')->first();
            $obj               = new User();
            $obj->full_name    = $request->full_name;
            $obj->phone_number = str_replace('+', '', $phonecode . '-' . $request->phone_number);
            $obj->body_types   = isset($request->body_types) ? $request->body_types : 0;
            $obj->gender       = isset($request->gender) ? $request->gender : 0;
            $obj->religions    = isset($request->religions) ? $request->religions : 0;
            $obj->looking_for  = isset($request->looking_for) ? $request->looking_for : 0;
            $obj->height_type  = $request->height_type;
            $obj->height       = $request->height;
            $obj->country      = $request->contry_code;
            if (isset($request->image)) {
                $obj->image    = fileUpload($request->image, '', "/uploads/users/");
            }

            $obj->password      = Hash::make('octal@123');
            $obj->save();

            $userId             =   $obj->id;
            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success', trans("User has been added successfully"));
            return Redirect::to('admin/user-list');
        }
    } // saveUser()

    public function editUser($id)
    {
        die;
        $data = User::WHERE('id', $id)->first();
        $phonecode = DB::table('connect_countrys')->select('dial_code', 'id', DB::raw("concat(name, ' (', dial_code,')') as full_name"))->orderBy('name')->pluck('full_name', 'id');
        $religions = DB::table('religions')->where('status', 1)->pluck('name', 'id')->all();
        $body_types = DB::table('body_types')->where('status', 1)->pluck('name', 'id')->all();
        $looking_for = DB::table('looking_for')->where('status', 1)->pluck('name', 'id')->all();
        return  View('admin.user.edit', compact('data', 'phonecode', 'religions', 'body_types', 'looking_for'));
    }

    public function updateUser($id, Request $request)
    {

        Validator::extend('phone_unick', function ($attribute, $value, $parameters) {
            $temp = str_replace('+', '', $parameters[0]);
            $usersData = DB::table('users')->where('id', '!=', $parameters[1])->where('phone_number', $temp)->first();
            if (is_object($usersData)) {
                return false;
            } else {
                return true;
            }
        });
        $validator                  =   Validator::make(
            $request->all(),
            array(
                'full_name'                => 'required',
                'phone_number'  => 'required|min:10|numeric|phone_unick:' . $request->contry_code . '-' . $request->phone_number . ',' . $id,
                'image'         => 'nullable|image|mimes:jpeg,jpg,png,gif|max:1024',
                'height_type'   => 'required|in:Feet,Cm',
                'height'        => 'required|numeric',
            ),
            array(
                'phone_number.phone_unick' => 'Phone number already exists.'
            )
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $phonecode = DB::table('connect_countrys')->where('id', $request->contry_code)->pluck('dial_code')->first();

            $obj                = User::find($id);
            $obj->full_name     = $request->full_name;
            $obj->phone_number  = str_replace('+', '', $phonecode . '-' . $request->phone_number);
            $obj->body_types    = isset($request->body_types) ? $request->body_types : 0;
            $obj->gender        = isset($request->gender) ? $request->gender : 0;
            $obj->religions     = isset($request->religions) ? $request->religions : 0;
            $obj->looking_for   = isset($request->looking_for) ? $request->looking_for : 0;
            $obj->height_type  = $request->height_type;
            $obj->height       = $request->height;
            $obj->country      = $request->contry_code;
            if (isset($request->image)) {

                $image = ($obj->image != "") ? $obj->image : '';
                $obj->image    = fileUpload($request->image, $image, "/uploads/users/");
            }
            $obj->save();
            $userId             =   $obj->id;
            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            Session::flash('success', trans("User has been updated successfully."));
            return Redirect::to('admin/user-list');
        }
    }

      public function viewCoach($id)
    {
        // $data = User::find($id);
        $data = User::with('coach')->where('users.id', $id)
            ->select(
                'users.id',
                'full_name',
                'first_name',
                'last_name',
                'nick_name',
                'phone_number',
                'dob',
                'gender',
                'looking_for',
                'image',
                'about_me',
                'email',
                'partner',
                'country',
                'height_type',
                'height',
                'body_types',
                'interested_in',
                'interests_id',
                'nationality_with_interest',
                'lifestyle_choices',
                'religions',
                'drinking',
                'partner.name as partnerName',
                'users.created_at',
                'users.subscription_plan',
				'users.is_verified',
				'users.subscription_plan_name',
				'users.subscription_plan_desc',
				'users.expire_date',
				'users.notification_status',
            )
            ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
            ->leftJoin('partner', 'partner.id', '=', 'users.partner')
            //->leftJoin('subscription_plans', 'subscription_plans.id', '=', 'users.subscription_plan')
            ->first();
        $religions   = DB::table('religions')->where('id', $data->religions)->value('name');
        $body_types  = DB::table('body_types')->where('id', $data->body_types)->value('name');
        $looking_for = DB::table('looking_for')->where('id', $data->looking_for)->value('name');
        $drinking    = DB::table('drinking')->where('id', $data->looking_for)->value('name');
        $photo       = getUserPhoto($id);
        $privatePhoto       = getUserPhoto($id, 1);
        return  View('admin.user.viewcoach', compact('data', 'religions', 'body_types', 'looking_for', 'drinking', 'photo', 'privatePhoto'));
    }

    public function viewUser($id)
    {
        // $data = User::find($id);
        $data = User::where('users.id', $id)
            ->select(
                'users.id',
                'full_name',
                'first_name',
                'last_name',
                'nick_name',
                'phone_number',
                'dob',
                'gender',
                'looking_for',
                'image',
                'about_me',
                'email',
                'partner',
                'country',
                'height_type',
                'height',
                'body_types',
                'interested_in',
                'interests_id',
                'nationality_with_interest',
                'lifestyle_choices',
                'religions',
                'drinking',
                'partner.name as partnerName',
                'users.created_at',
                'users.subscription_plan',
				'users.is_verified',
				'users.subscription_plan_name',
				'users.subscription_plan_desc',
				'users.expire_date',
				'users.notification_status',
            )
            ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
            ->leftJoin('partner', 'partner.id', '=', 'users.partner')
            //->leftJoin('subscription_plans', 'subscription_plans.id', '=', 'users.subscription_plan')
            ->first();

        $religions   = DB::table('religions')->where('id', $data->religions)->value('name');
        $body_types  = DB::table('body_types')->where('id', $data->body_types)->value('name');
        $looking_for = DB::table('looking_for')->where('id', $data->looking_for)->value('name');
        $drinking    = DB::table('drinking')->where('id', $data->looking_for)->value('name');
        $photo       = getUserPhoto($id);
        $privatePhoto       = getUserPhoto($id, 1);
        return  View('admin.user.view', compact('data', 'religions', 'body_types', 'looking_for', 'drinking', 'photo', 'privatePhoto'));
    }

    public function pushNotification()
    {
        // $userType = array(1 => 'All', 2 => 'Paid', 3 => 'Free');
        $userType = array(1 => 'All User', 2 => 'Any Particular User', 3 => 'All Sub-Admin');
		$selected_user_type = (Session::has('selected_user_type'))?Session::get('selected_user_type'):'';
		$selected_user_id = (Session::has('selected_user_id'))?Session::get('selected_user_id'):'';
        return  View('admin.user.push_notification', compact('userType','selected_user_type','selected_user_id'));
    }

    public function ListNotification()
    {
        //return  View('admin.user.list_notification');
        $DB                     =   UserNotification::query(); //->with('user');
        $searchVariable         =   array();
        $inputGet               =   Input::all();
        $sort_by_data           =   Input::get("sortBy");
        /* seacrching on the basis of username and email */
        if ((Input::all()) || isset($inputGet['display']) || isset($inputGet['page'])) {

            $searchData         =   Input::all();
            //pr($searchData); die;
            foreach ($searchData as $fieldName => $fieldValue) {
                if (!empty($fieldValue)) {
                    if ($fieldName == 'username') {
                        $DB->whereHas('user', function ($q) use ($fieldValue) {
                            $q->where('full_name', 'like', '%' . $fieldValue . '%');
                        });
                    }
                    if ($fieldName == 'title') {
                        $DB->where($fieldName, 'like', '%' . $fieldValue . '%');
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
                    // $DB->whereHas('user', function($q)
                    // {
                    //     $q->where('full_name','like','%'.Input::get('title').'%');
                    // });
                    // $DB->Orwhere("$fieldName",'like','%'.$fieldValue.'%');
                }
                $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
            }
        }

        $sortBy                 =   (Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
        $order                  =   (Input::get('order')) ? Input::get('order')   : 'desc';
		if(Input::get('sortBy')){
			$result =   $DB->select('user_notifications.*')
            ->where('user_id', '=', Auth::user()->id)
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);
		}else{
			$result =   $DB->select('user_notifications.*')
            ->where('user_id', '=', Auth::user()->id)
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);
		}


		$allIds			=	[];
		if(!empty($result)){
			foreach($result as $row){
				$allIds[]  = $row->id;
			}
		}






        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();

        DB::table('user_notifications')->whereIn('id',$allIds)->update(['status' => 1]);
        return  View('admin.user.list_notification', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    }

    public function NotificationDelete($Id)
    {

        $DB = UserNotification::find($Id);
        $DB->where('id', $Id)->delete();
        return redirect()->route('admin.ListNotification')
            ->with('success', 'Notification has been deleted successfully.');
    }

     public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids');
        if ($ids && is_array($ids)) {
            UserNotification::whereIn('id', $ids)->delete();
            return  redirect()->route('admin.ListNotification')
            ->with('success', 'Selected notifications deleted successfully.');
        }
        return  redirect()->route('admin.ListNotification')
            ->with('error', 'No notifications selected.');
    }

    public function sendNotification(Request $request)
    {
        $validator          =  Validator::make(
            $request->all(),
            array(
                'title' => 'required|max:100|min:2',
                'user_type' => 'required',
                //'user_type' => 'required',
                'description'  => 'required|max:500|min:2'
            )
        );
        if ($validator->fails()) {
			Session::put('selected_user_type',$request->user_type);
			Session::put('selected_user_id',$request->user_id);
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            $allUSer = User::select('id', 'device_token', 'device_type')->where('notification_status', 1)->where('status', 1);
            if ($request->user_type == 1) {
                $allUSer =  $allUSer->where('role_id', 1);
            } else if ($request->user_type == 3) {
                $allUSer =   $allUSer->where('role_id', 2);
            } else {
                $allUSer =  $allUSer->where('id', $request->user_id);
            }
            $allUSer =  $allUSer->get();
            //echo count($allUser); die;
            //if (!$allUser->isEmpty()) {
            if (count($allUSer) > 0) {
                $temp = [];
                foreach ($allUSer as $val) {

                    $temp['user_id']        = $val->id;
                    $temp['title']          = $request->title;
                    $temp['description']    = $request->description;
					$temp['type']    		= 'AdminNotification';

                    $device_token = $request->device_token;
                    try {
                        Helper2::sendPushNotification($val,$temp);//die;
                    } catch (Exception $exception) {
                        //echo $exception->getMessage();
                        file_put_contents('notificationLog.txt', 'Date & Time : ' . date('Y-m-d H:i:s') . "\n\nRequest : {" . print_r(json_encode($val), true) . "}\n\n\n", FILE_APPEND);
                    }
                }
            }
			Session::forget('selected_user_type');
			Session::forget('selected_user_id');
            Session::flash('success', trans("All notifications sent successfully."));
            return Redirect::to('admin/push-notification');
        }
    }


    public function userVerificationList()
    {
        $DB                     =   UserVerification::query();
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
            // dump($searchData); die;
            /*foreach($searchData as $fieldName => $fieldValue){
                if(!empty($fieldValue)){
                    $DB->where("users.$fieldName",'like','%'.$fieldValue.'%');
                    }
                $searchVariable =   array_merge($searchVariable,array($fieldName => $fieldValue));
                }*/
        }
        $sortBy =   (Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
        $order  =   (Input::get('order')) ? Input::get('order')   : 'DESC';

        $result =   $DB->select('user_verification.*')
            ->selectRaw("(SELECT full_name from users where id=user_id) as name")
            ->where('is_accepted', 0)
            // ->where('users.is_deleted',0)
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.user.verificationList', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    }
    public function verificationStatus($id, $val)
    {
        if ($val == 1) {
            User::where('id', $id)->update(['is_verified' => 2]);
            UserVerification::where('user_id', $id)->update(['is_accepted' => $val]);
            $msg = 'Your picture request has been accepted!!';
        } else {
            User::where('id', $id)->update(['is_verified' => 0]);
            $msg = 'Your picture request has been declined!!';
            UserVerification::where('user_id', $id)->delete();
        }
        return redirect::back()->with('success', 'Status has been updated successfully.');
    }

    /**
     * Sub admin list
     */
    public function listSubadmin(Request $request)
    {
        $DB                     =   User::query();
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
            unset($searchData['start_from']);
            unset($searchData['start_to']);

            foreach ($searchData as $fieldName => $fieldValue) {
                // if (!empty($fieldValue)) {
                //     $DB->where("users.$fieldName", 'like', '%' . $fieldValue . '%');
                // }
                $searchVariable =   array_merge($searchVariable, array($fieldName => $fieldValue));
            }

            if ($request->filled('full_name_mobile')) {
                $full_name_mobile = $request->input('full_name_mobile');
                $phone_number = $request->input('phone_number');
                $DB->orWhere(function ($query) use ($full_name_mobile, $phone_number) {
                    $query->orWhere('full_name', 'like', '%' . $full_name_mobile . '%')
                        ->orWhere('phone_number', 'like', '%' . $full_name_mobile . '%')
						->orWhere('email', 'like', '%' . $full_name_mobile . '%');
                });
            }

            if ($request->filled('status')) {
                $DB->where('status', $request->input('status'));
            }

            if ($request->filled('subscription_type')) {
                if ($request->input('subscription_type') == 0) {
                    $DB->where('subscription_plan', $request->input('subscription_type'));
                }
                if ($request->input('subscription_type') == 1) {
                    $DB->where('subscription_plan', '>', $request->input('subscription_type'));
                }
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
        }

        $sortBy                 =   (Input::get('sortBy')) ? Input::get('sortBy') : 'updated_at';
        $order                  =   (Input::get('order')) ? Input::get('order')   : 'DESC';

        $result =   $DB->select('users.*')->with('permissions')
            ->where('users.role_id', 3)
            ->where('users.is_deleted', 0)
            ->where('id', '!=', Auth::user()->id)
            ->orderBy($sortBy, $order)
            ->paginate($this->paginate);

        $complete_string        =   Input::query();
        unset($complete_string["sortBy"]);
        unset($complete_string["order"]);
        $query_string           =   http_build_query($complete_string);
        $result->appends(Input::all())->render();
        return  View('admin.user.listSubadmin', compact('result', 'searchVariable', 'sortBy', 'order', 'query_string', 'sort_by_data'));
    }
    /**
     * Add Sub admin
     */
    public function addSubadmin()
    {
        $phonecode = DB::table('connect_countrys')->select('dial_code', 'id', DB::raw("concat(name, ' (', dial_code,')') as full_name"))->orderBy('name')->pluck('full_name', 'dial_code');
        $religions = DB::table('religions')->where('status', 1)->pluck('name', 'id')->all();
        $body_types = DB::table('body_types')->where('status', 1)->pluck('name', 'id')->all();
        $looking_for = DB::table('looking_for')->where('status', 1)->pluck('name', 'id')->all();
        return  View('admin.user.subadmin_add', compact('phonecode', 'religions', 'body_types', 'looking_for'));
    }
    /**
     * Save Sub admin
     */
    public function saveSubadmin(Request $request)
    {
        Validator::extend('phone_unick', function ($attribute, $value, $parameters) use ($request) {
            $request->contry_code    =    str_replace('+', '', $request->contry_code);
            $usersData = DB::table('users')->where('phone_number', $request->contry_code . '-' . $request->phone_number)->first();
            //pr($usersData);die;
            if (is_object($usersData)) {
                return false;
            }
            return true;
        });

        $validator                  =   Validator::make(
            $request->all(),
            array(
                'first_name' => 'required|max:30|min:2',
                'last_name' => 'required|max:30|min:2',
                'email' => 'required|email|unique:users,email|min:2|max:100',
                'phone_number'  => 'required|digits_between:6,12|numeric|phone_unick',
                'password'        => ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:30', 'min:8'],
                'confirm_password'  => ['required', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/', 'max:30', 'min:8', 'same:password'],

            ),
            array(
                'phone_number.phone_unick' => 'Phone number already exists.',
                'password.required'                 => trans('The Password field is required.'),
                'confirm_password.required'     => trans('The confirm password field is required.'),
                'confirm_password.confirmed'                 => trans('The confirm password must be match to new password.'),
                'password.min'                         => trans('The password must be at least 8 characters.'),
                'confirm_password.min'         => trans('The confirm password must be at least 8 characters.'),
                "password.custom_password"            =>    "Password must have combination of numeric, alphabet and special characters.",
                "password.regex"                =>    "Password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character.",
                "confirm_password.regex"                =>    "Confirm password must be more than 8 characters long, should contain at-least 1 Uppercase, 1 Lowercase, 1 Numeric and 1 special character."
            )
        );
        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            //pr($_POST); die("Working");

            $obj               = new User();
            $obj->first_name   = $request->first_name;
            $obj->last_name    = $request->last_name;
            $obj->full_name    = $request->first_name . " " . $request->last_name;
            $obj->email    = $request->email;
            $obj->country    = $request->contry_code;
            $obj->role_id    = 3; // Sub admin
            $obj->phone_number = str_replace('+', '', $request->contry_code . '-' . $request->phone_number);

            $obj->password      = Hash::make($request->password);
            $obj->save();
            $userId             =   $obj->id;
            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
            if (!empty($request->permissions)) {
                if (count($request->permissions) > 0) {
                    foreach ($request->permissions as $key => $value) {
                        $data['user_id'] = $userId;
                        $data['permission_id'] = $value;
                        DB::table('user_permissions')->insert($data);
                    }
                }
            }
            Session::flash('success', trans("Sub-admin has been added successfully"));
            return Redirect::to('admin/sub-admin-list');
        }
    }
    /**
     * Edit Sub admin
     */
    public function editSubadmin($id)
    {
        $data = User::where('id', $id)->where('role_id', 3)->first();
		if(! $data){
			return redirect()->route('admin.dashboard')
                ->with('error', 'You are not authorized for this action.');
		}
        $phonecode = DB::table('connect_countrys')->select('dial_code', 'id', DB::raw("concat(name, ' (', dial_code,')') as full_name"))->orderBy('name')->pluck('full_name', 'dial_code');


        $user_permissions = DB::table('user_permissions')
            ->where('user_id', $id)
            ->pluck('permission_id')->toArray();
        return  View('admin.user.subadmin_edit', compact('data', 'phonecode', 'user_permissions','id'));
    }
    /**
     * Update Sub admin
     */
    public function updateSubadmin($id, Request $request)
    {

        Validator::extend('phone_unick', function ($attribute, $value, $parameters) use($id,$request){
			$request->contry_code	=	str_replace('+', '', $request->contry_code);
            $usersData = DB::table('users')->where('id', '!=', $id)->where('phone_number', $request->contry_code . '-' . $request->phone_number)->first();
            if (is_object($usersData)) {
                return false;
            }
            return true;
        });




        $validator                  =   Validator::make(
            $request->all(),
            array(
                'first_name' => 'required|max:30|min:2',
                'last_name' => 'required|max:30|min:2',
                'phone_number'  => 'required|digits_between:6,12|phone_unick',
                'email' => [
                    'required',
                    'email',
                    'max:100',
                    Rule::unique('users', 'email')->ignore($id), // $userId is the ID of the current user being updated
                ]


            ),
            array(
                 'phone_number.phone_unick' => 'Phone number already exists.',

            )
        );
        if ($validator->fails()) {

            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {


            $obj                = User::find($id);
            $obj->first_name   = $request->first_name;
            $obj->last_name    = $request->last_name;
            $obj->full_name    = $request->first_name . " " . $request->last_name;
            $obj->email    = $request->email;
            $obj->country    = $request->contry_code;
            $request->contry_code    =    str_replace('+', '', $request->contry_code);
            $obj->phone_number = $request->contry_code . '-' . $request->phone_number;

            //$obj->password      = Hash::make('octal@123');
            $obj->save();
            $userId             =   $obj->id;

            if (!$userId) {
                DB::rollback();
                Session::flash('error', trans("Something went wrong."));
                return Redirect::back()->withInput();
            }
			if(Auth::user()->role_id ==2){
				if (!empty($request->permissions)) {

					if (count($request->permissions) > 0) {

						DB::table('user_permissions')->where('user_id', $id)->delete();
						foreach ($request->permissions as $key => $value) {
							$data['user_id'] = $userId;
							$data['permission_id'] = $value;
							DB::table('user_permissions')->insert($data);
						}
					}
				} else {
					DB::table('user_permissions')->where('user_id', $id)->delete();
				}
			}
            Session::flash('success', trans("Sub-admin has been updated successfully"));
            return Redirect::to('admin/sub-admin-list');
        }
    }

    /**
     * Show all coach subscriptions in admin panel
     */
   public function coachSubscriptions(Request $request)
{
    $query = CoachSubscription::with(['coach', 'user']);

    // Search by coach/user name
    if ($request->filled('name')) {
        $name = $request->input('name');
        $query->where(function($q) use ($name) {
            $q->whereHas('coach', function($q2) use ($name) {
                $q2->where('full_name', 'like', "%$name%")
                   ->orWhere('first_name', 'like', "%$name%")
                   ->orWhere('last_name', 'like', "%$name%");
            })->orWhereHas('user', function($q3) use ($name) {
                $q3->where('full_name', 'like', "%$name%")
                   ->orWhere('first_name', 'like', "%$name%")
                   ->orWhere('last_name', 'like', "%$name%");
            });
        });
    }

    // Search by transaction id
    if ($request->filled('transaction_id')) {
        $query->where('stripe_charge_id', 'like', "%" . $request->input('transaction_id') . "%");
    }

    // Search by from-to date
    if ($request->filled('from') && $request->filled('to')) {
        $from = date('Y-m-d 00:00:00', strtotime($request->input('from')));
        $to   = date('Y-m-d 23:59:59', strtotime($request->input('to')));
        $query->whereBetween('coach_subscriptions.created_at', [$from, $to]);
    } elseif ($request->filled('from')) {
        $from = date('Y-m-d 00:00:00', strtotime($request->input('from')));
        $query->where('.coach_subscriptions.created_at', '>=', $from);
    } elseif ($request->filled('to')) {
        $to = date('Y-m-d 23:59:59', strtotime($request->input('to')));
        $query->where('coach_subscriptions.created_at', '<=', $to);
    }

    $subscriptions = $query->orderBy('created_at', 'desc')->paginate($this->paginate);
    return view('admin.coach_subscriptions.index', compact('subscriptions', 'request'));
}

}
