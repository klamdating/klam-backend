<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    protected $paginate;

    public function __construct()
    {
        $this->middleware('auth:admin');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->forget('link');

        return redirect()->back()->with('success', 'You are now logged out.');
    }

    public function showEditProfile()
    {
        $authId = Auth::id();
        $authDetail = User::findOrFail($authId);
        $phonecode = DB::table('connect_countrys')
            ->select('dial_code', 'id', DB::raw("CONCAT(name, ' (', dial_code, ')') as full_name"))
            ->orderBy('name')
            ->pluck('full_name', 'dial_code');

        return view('admin.user.editProfile', compact('authDetail', 'phonecode'));
    }

    public function updateProfile(Request $request)
    {
        $authId = Auth::id();

        Validator::extend('phone_unique', function () use ($request, $authId) {
            $fullPhone = str_replace('+', '', $request->country_code) . '-' . $request->phone_number;
            return !DB::table('users')
                ->where('id', '!=', $authId)
                ->where('phone_number', $fullPhone)
                ->exists();
        });

        $rules = [
            'first_name'   => 'required|string|max:30|min:2',
            'last_name'    => 'required|string|max:30|min:2',
            'email'        => [
                'required',
                'email',
                'max:100',
                Rule::unique('users')->ignore($authId)
            ],
            'country_code' => 'required|string|max:5',
            'phone_number' => [
                'required',
                'numeric',
                'digits_between:6,12',
                'phone_unique'
            ],
            'image'        => 'nullable|image|max:2048'
        ];

        $messages = [
            'phone_number.phone_unique' => 'Phone number already exists.'
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $user = User::findOrFail($authId);
        $userOldImage = $user->image;

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = $authId . "_" . time() . '.' . $image->getClientOriginalExtension();
            $imagePath = public_path('uploads/admin/');

            if (!File::exists($imagePath)) {
                File::makeDirectory($imagePath, 0777, true, true);
            }

            $image->move($imagePath, $imageName);
            $user->image = 'public/uploads/admin/' . $imageName;

            if (!empty($userOldImage) && File::exists(public_path($userOldImage))) {
                File::delete(public_path($userOldImage));
            }
        }

        $user->first_name   = $request->first_name;
        $user->last_name    = $request->last_name;
        $user->full_name    = $request->first_name . ' ' . $request->last_name;
        $user->email        = $request->email;
        $user->phone_number = str_replace('+', '', $request->country_code) . '-' . $request->phone_number;
        $user->save();

        return redirect()->route('edit-profile')->with('success', 'Account info updated successfully.');
    }

    public function changePassword()
    {
        return view('admin.user.change-password');
    }

    public function updatePassword(Request $request)
    {
        $authUser = Auth::user();

        $messages = [
            'current_password.required' => 'The current password field is required.',
            'new_password.required'     => 'The new password field is required.',
            'new_password.min'          => 'The new password must be at least 8 characters.',
            'new_password.max'          => 'The new password may not be greater than 30 characters.',
            'new_password.regex'        => 'Password must contain at least 1 uppercase letter, 1 lowercase letter, 1 digit, and 1 special character.',
            'confirm_password.required' => 'The confirm password field is required.',
            'confirm_password.same'     => 'The confirm password must match the new password.',
        ];

        $rules = [
            'current_password' => 'required',
            'new_password'     => [
                'required',
                'min:8',
                'max:30',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s]).+$/'
            ],
            'confirm_password' => 'required|same:new_password'
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        if (!Hash::check($request->current_password, $authUser->password)) {
            return redirect()->back()
                ->withErrors(['current_password' => 'Current password is incorrect.'])
                ->withInput();
        }

        if (Hash::check($request->new_password, $authUser->password)) {
            return redirect()->back()
                ->withErrors(['new_password' => 'New password must be different from current password.'])
                ->withInput();
        }

        $authUser->password = Hash::make($request->new_password);
        $authUser->save();

        session()->flash('success', 'Password has been updated successfully.');
        return redirect()->back();
    }

    public function listUsers(Request $request)
    {
        $query = User::query()->where('role_id', 1)->where('is_deleted', 0);
        $searchVariable = [];

        if ($request->filled('full_name_mobile')) {
            $search = $request->input('full_name_mobile');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%$search%")
                    ->orWhere('phone_number', 'like', "%$search%");
            });
            $searchVariable['full_name_mobile'] = $search;
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
            $searchVariable['status'] = $request->status;
        }

        if ($request->filled('subscription_type')) {
            $query->where('is_verified', $request->subscription_type);
            $searchVariable['subscription_type'] = $request->subscription_type;
        }

        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->from . " 00:00:00");
            $searchVariable['from'] = $request->from;
        }

        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->to . " 23:59:59");
            $searchVariable['to'] = $request->to;
        }

        $sortBy = $request->get('sortBy', 'updated_at');
        $order = $request->get('order', 'DESC');
        $users = $query->orderBy($sortBy, $order)->paginate($this->paginate);
        $queryString = $request->except(['sortBy', 'order']);

        return view(
            'admin.user.listUser',
            compact('users', 'searchVariable', 'sortBy', 'order', 'queryString')
        );
    }

    public function keyword_search(Request $request)
    {
        try {
            $keyword = trim($request->keyword);
            if (empty($keyword)) {
                return response()->json([]);
            }

            $suggestions = User::where('role_id', 1)
                ->where('is_deleted', 0)
                ->where('full_name', 'like', "%$keyword%")
                ->orderBy('full_name')
                ->limit(10)
                ->pluck('full_name');

            return response()->json($suggestions);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Something went wrong.'], 500);
        }
    }

    public function status($id, $value)
    {
        User::where('id', $id)->update([
            'status'       => $value,
            'auth_token'   => '',
            'device_token' => ''
        ]);

        Session::flash('success', 'Status has been updated successfully.');
        return redirect()->back();
    }
}
