<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\Interest;
use Validator, Session, Redirect;

class SettingController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index()
    {
        $settings = Setting::pluck('value', 'name');
        return view('admin.settings.list', compact('settings'));
    }

    public function save(Request $request)
    {

        $messages = [
            'warning_prc' => [
                'required' => 'Warning profile report count is required.',
                'numeric' => 'Warning profile report count only digits.',
                'min' => 'Warning profile report count min length 1.',
                'max' => 'Warning profile report count max length 999.',
            ],
            'block_prc' => [
                'required' => 'Block profile report count is required.',
                'numeric' => 'Block profile report count only digits.',
                'min' => 'Block profile report count min length 1.',
                'max' => 'Block profile report count max length 999.',
            ],
            'free_coins_nu' => [
                'required' => 'Free coins for new user is required.',
                'numeric' => 'Free coins for new user only digits.',
                'min' => 'Free coins for new user min length 1.',
                'max' => 'Free coins for new user max length 999.',
            ],
            'free_coins_rf' => [
                'required' => 'Free coins for refer friends is required.',
                'numeric' => 'Free coins for refer friends only digits.',
                'min' => 'Free coins for refer friends min length 1.',
                'max' => 'Free coins for refer friends max length 999.',
            ],
            'no_in_u_c_select' => [
                'required' => 'Number of interest user can select is required.',
                'numeric' => 'Number of interest user can select only digits.',
                'min' => 'Number of interest user can select min length 1.',
                'max' => 'Number of interest user can select max length 999.',
            ],
            'no_in_u_c_select' => [
                'required' => 'Number of interest user can select is required.',
                'numeric' => 'Number of interest user can select only digits.',
                'min' => 'Number of interest user can select min length 3.',
                'max' => 'Number of interest user can select max length 9.',
            ],
            'photo_min_limit' => [
                'required' => 'Minimum Photos to show on profile is required.',
                'numeric' => 'Minimum Photos to show on profile only digits.',
                'min' => 'Minimum Photos to show on profile min length 1.',
                'max' => 'Minimum Photos to show on profile max length 999.',
            ],
            'photo_max_limit' => [
                'required' => 'Maximum Photos to show on profile is required.',
                'numeric' => 'Maximum Photos to show on profile only digits.',
                'min' => 'Maximum Photos to show on profile min length 1.',
                'max' => 'Maximum Photos to show on profile max length 999.',
            ],
        ];
        $validator = Validator::make(
            $request->all(),
            array(
                'warning_prc' => 'required|numeric|min:1|max:999',
                'block_prc' => 'required|numeric|min:1|max:999',
                'free_coins_nu' => 'required|numeric|min:1|max:9999',
                'free_coins_rf' => 'required|numeric|min:1|max:9999',
                'no_in_u_c_select' => 'required|numeric|min:3|max:9',
                'photo_min_limit' => 'required|numeric|min:1|max:999',
                'photo_max_limit' => 'required|numeric|min:1|max:999',
            ),
            $messages
        );
        $activeInterestsCount = Interest::where('status', 1)->count();


        if ($activeInterestsCount < $request->no_in_u_c_select) {
            $validator->after(function ($validator) {
                $validator->errors()->add('no_in_u_c_select', 'The number of active interests is less than the allowed maximum as per the user settings.');
            });
        }

        if ($validator->fails()) {
            $errors = $validator->messages();
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        } else {
            Setting::updateOrInsert(
                ['name' => 'Warning Profile Report Count'],
                [
                    'name' => 'Warning Profile Report Count',
                    'value' => $request->input('warning_prc')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'Block Profile Report Count'],
                [
                    'name' => 'Block Profile Report Count',
                    'value' => $request->input('block_prc')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'Free Coins For New User'],
                [
                    'name' => 'Free Coins For New User',
                    'value' => $request->input('free_coins_nu')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'Free Coins For Refer Friends'],
                [
                    'name' => 'Free Coins For Refer Friends',
                    'value' => $request->input('free_coins_rf')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'Number of Interest User Can Select'],
                [
                    'name' => 'Number of Interest User Can Select',
                    'value' => $request->input('no_in_u_c_select')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'Photos Min'],
                [
                    'name' => 'Photos Min',
                    'value' => $request->input('photo_min_limit')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'Photos Max'],
                [
                    'name' => 'Photos Max',
                    'value' => $request->input('photo_max_limit')
                ]
            );
            Session::flash('success', trans("Settings has been updated successfully"));
            return Redirect::to('admin/settings');
        }
    }
}
