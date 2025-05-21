<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ConnectCountry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Validator;
use stdClass;
use Carbon\Carbon;

class UserController extends Controller
{
    protected $data;
    protected $msg;
    protected $status;
    protected $currentDatetime;
    protected $paginate;
    protected $radians;
    protected $countryFlagUrl;

    public function __construct(Request $request)
    {
        $this->data = new stdClass();
        $this->msg = __("messages.errorRequest");
        $this->status = 405;
        $this->currentDatetime = date('Y-m-d H:i:s');
        $this->paginate = Config::get('constants.ADMIN_PAGINATION_LIMIT');
        $this->radians = 1000;
        $this->countryFlagUrl = "https://country-code-au6g.vercel.app/";

        $lang = $request->get('lang', 'en');
        checkLocale($lang);
    }

    public function getCountryList()
    {
        $countryList = ConnectCountry::where('status', 1)
            ->select('id', 'name', 'dial_code', 'image', 'emoji')
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($row) {
                return [
                    'id'           => $row->id,
                    'name'         => $row->name,
                    'country_code' => $row->dial_code,
                    'flag'         => $this->countryFlagUrl . $row->image,
                    'emoji'        => $row->emoji,
                ];
            });

        return response()->json([
            'status' => 200,
            'msg'    => __("messages.success"),
            'data'   => $countryList,
        ]);
    }

    public function userInit(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'user_id' => 'required',
            ]
        );

        if ($validator->fails()) {
            $this->msg = $validator->errors()->first();
            $this->status = 201;

            return response()->json([
                'status' => $this->status,
                'msg'    => $this->msg,
                'data'   => new stdClass(),
            ]);
        }

        $userData = User::where('id', $request->user_id)
            ->select(
                'id',
                'address',
                'photo_verified',
                'diet_status',
                'ethnicity_status',
                'user_language',
                'latitude',
                'longitude',
                'work_location_country',
                'work_location_city',
                'home_town_country',
                'home_town_city',
                'gender',
                'user_occupation',
                'user_study',
                'user_education',
                'points',
                'full_name',
                'about_me',
                'dob',
                'first_name',
                'last_name',
                'nick_name',
                'relationship_status',
                'children_status',
                'email',
                'country',
                'height_type',
                'height',
                'interested_in',
                'body_types',
                'religions',
                'partner',
                'drinking',
                'looking_for',
                'interests_id',
                'lifestyle_choices',
                'nationality_with_interest',
                'is_verified',
                'subscription_plan',
                'subscription_plan_name',
                'subscription_plan_desc',
                'expire_date',
                'referral_code'
            )
            ->selectRaw("TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age")
            ->first();

        if (!$userData) {
            return response()->json([
                'status' => 404,
                'msg'    => 'User not found',
                'data'   => new stdClass(),
            ]);
        }

        $settings = DB::table('settings')
            ->where('name', 'invitationTiming')
            ->first();

        $this->data->userInfo = [
            'id'                    => $userData->id,
            'email'                 => $userData->email,
            'full_name'             => $userData->full_name,
            'first_name'            => $userData->first_name,
            'last_name'             => $userData->last_name,
            'nick_name'             => $userData->nick_name,
            'latitude'              => $userData->latitude,
            'longitude'             => $userData->longitude,
            'points'                => $userData->points,
            'address'               => $userData->address,
            'dob'                   => $userData->dob,
            'user_education'        => $userData->user_education,
            'user_study'            => $userData->user_study,
            'user_occupation'       => $userData->user_occupation,
            'height_type'           => $userData->height_type,
            'height'                => $userData->height,
            'about_me'              => $userData->about_me,
            'is_verified'           => $userData->is_verified,
            'country'               => $userData->country,
            'work_location_country' => $userData->work_location_country,
            'work_location_city'    => $userData->work_location_city,
            'home_town_country'     => $userData->home_town_country,
            'home_town_city'        => $userData->home_town_city,
            'referral_code'         => $userData->referral_code,
            'invitationTimeDuration' => (int) optional($settings)->value,
            'expire_date'           => $userData->expire_date,
            'photo_verified'        => $userData->photo_verified,
        ];

        $this->data->drinking = $this->getOptionsWithSelection(
            'drinking',
            $userData->drinking
        );
        $this->data->gender = $this->getOptionsWithSelection(
            'genders',
            $userData->gender
        );
        $this->data->relationship_status = $this->getOptionsWithSelection(
            'relationships',
            $userData->relationship_status
        );
        $this->data->children_status = $this->getOptionsWithSelection(
            'children_data',
            $userData->children_status
        );
        $this->data->height_unit = Config::get('constants.height_units');

        $this->data->interested_in = $this->getMultiSelectOptions(
            'genders',
            $userData->interested_in
        );
        $this->data->ethnicity = $this->getMultiSelectOptions(
            'ethnicitys',
            $userData->ethnicity_status
        );
        $this->data->dietary = $this->getMultiSelectOptions(
            'dietarys',
            $userData->diet_status
        );

        return response()->json([
            'status' => 200,
            'msg'    => __('messages.success'),
            'data'   => $this->data,
        ]);
    }

    private function getOptionsWithSelection($table, $selectedId)
    {
        return DB::table($table)
            ->where('status', 1)
            ->select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(function ($item) use ($selectedId) {
                $item->is_selected = ($item->id == $selectedId) ? 1 : 0;

                return $item;
            });
    }

    private function getMultiSelectOptions($table, $selectedIds)
    {
        $ids = explode(',', $selectedIds);

        return DB::table($table)
            ->where('status', 1)
            ->select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(function ($item) use ($ids) {
                $item->is_selected = in_array($item->id, $ids) ? 1 : 0;

                return $item;
            });
    }
}
