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
                'min' => 'Warning profile report count cannot be less than 0.',
                'max' => 'Warning profile report count max length 999.',
            ],
            'block_prc' => [
                'required' => 'Block profile report count is required.',
                'numeric' => 'Block profile report count only digits.',
                'min' => 'Block profile report count cannot be less than 0.',
                'max' => 'Block profile report count max length 999.',
            ],
           
            'no_in_u_c_select' => [
                'required' => 'Number of interest user can select is required.',
                'numeric' => 'Number of interest user can select only digits.',
                'min' => 'Number of interest user can select cannot be less than 0.',
                'max' => 'Number of interest user can select max length 999.',
            ],
            'invitationTiming' => [
                'required' => 'Invitation time is required.',
                'numeric' => 'Number of Invitation time can select only digits.',
                'min' => 'Number of Invitation time can select min length 0.',
                'max' => 'Number of Invitation time can select max length 10.',
            ],
            'photo_min_limit' => [
                'required' => 'Minimum Photos to show on profile is required.',
                'numeric' => 'Minimum Photos to show on profile only digits.',
                'min' => 'Minimum Photos to show on profile cannot be less than 0.',
                'max' => 'Minimum Photos to show on profile max length 999.',
            ],
            'photo_max_limit' => [
                'required' => 'Maximum Photos to show on profile is required.',
                'numeric' => 'Maximum Photos to show on profile only digits.',
                'min' => 'Maximum Photos to show on profile cannot be less than 0.',
                'max' => 'Maximum Photos to show on profile max length 999.',
            ],
            'minimum_match_required' => [
                'required' => 'Minimum match required is required.',
                'numeric' => 'Minimum match required only digits.',
                'min' => 'Minimum match required cannot be less than 0.',
            ],
            'minimum_virtual_date_required' => [
                'required' => 'Minimum virtual date required is required.',
                'numeric' => 'Minimum virtual date required only digits.',
                'min' => 'Minimum virtual date required cannot be less than 0.',
            ],
            'minimum_payment_amount' => [
                'required' => 'Minimum payment amount is required.',
                'numeric' => 'Minimum payment amount only digits.',
                'min' => 'Minimum payment amount cannot be less than 0.',
            ],
            'maximum_payment_amount' => [
                'required' => 'Maximum payment amount is required.',
                'numeric' => 'Maximum payment amount only digits.',
                'min' => 'Maximum payment amount cannot be less than 0.',
            ],
        ];
        $validator = Validator::make(
            $request->all(),
            array(
                'warning_prc' => 'required|numeric|min:0|max:999',
                'block_prc' => 'required|numeric|min:0|max:999',
                'minimum_match_required' => 'required|numeric|min:0',
                'minimum_virtual_date_required' => 'required|numeric|min:0',
                'minimum_payment_amount' => 'required|numeric|min:0',
                'maximum_payment_amount' => 'required|numeric|min:0',
                'no_in_u_c_select' => 'required|numeric|min:0|max:999',
                'invitationTiming' => 'required|numeric|min:0|max:10',
                'photo_min_limit' => 'required|numeric|min:0|max:999',
                'photo_max_limit' => 'required|numeric|min:0|max:999',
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
                ['name' => 'invitationTiming'],
                [
                    'name' => 'invitationTiming',
                    'value' => $request->input('invitationTiming')
                ]
            );

            Setting::updateOrInsert(
                ['name' => 'Photos Max'],
                [
                    'name' => 'Photos Max',
                    'value' => $request->input('photo_max_limit')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'minimum_match_required'],
                [
                    'name' => 'minimum_match_required',
                    'value' => $request->input('minimum_match_required')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'minimum_virtual_date_required'],
                [
                    'name' => 'minimum_virtual_date_required',
                    'value' => $request->input('minimum_virtual_date_required')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'minimum_payment_amount'],
                [
                    'name' => 'minimum_payment_amount',
                    'value' => $request->input('minimum_payment_amount')
                ]
            );
            Setting::updateOrInsert(
                ['name' => 'maximum_payment_amount'],
                [
                    'name' => 'maximum_payment_amount',
                    'value' => $request->input('maximum_payment_amount')
                ]
            );
            Session::flash('success', trans("Settings has been updated successfully"));
            return Redirect::to('admin/settings');
        }
    }
}
