<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ConnectCountry;
use App\Mail\ContactUs;
use Illuminate\Http\Request;
use App\Models\UserViewed;
use Illuminate\Support\Facades\Mail;
use JWTAuth;
use App\Models\Coin;
use App\Models\Point;
use App\Models\GiftManager;
use App\Models\UserGift;
use App\Models\UserStreak;
use App\Models\UserNotification;
use App\Helper2\Helper2;
use App\Rules\ActiveUser;
use App\Models\VibeQuestion;
use Carbon\Carbon;
use DB, Config, Validator, File, stdClass;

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
        $this->data            = new stdClass();
        $this->msg             = __("messages.errorRequest");
        $this->status          = 405;
        $this->currentDatetime = date('Y-m-d H:i:s');
        $this->paginate        = Config::get('constants.ADMIN_PAGINATION_LIMIT');
        $this->radians         = 1000;
        $this->countryFlagUrl         = "https://country-code-au6g.vercel.app/";

        $lang = (isset($request->lang) ? $request->lang : "en");
        checkLocale($lang);

        $url = $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
    }


    public function getCountryList()
    {
        $countryList = [];
        $connectCountrys = ConnectCountry::where(['status' => 1])->select('*')->orderBy('name', 'asc')->get();
        if (count($connectCountrys)) {
            foreach ($connectCountrys as $row) {
                $temp['id']                 = $row->id;
                $temp['name']               = $row->name;
                $temp['country_code']       = $row->dial_code;
                $temp['flag']                = $this->countryFlagUrl . $row->image;
                $temp['emoji']              = $row->emoji;
                $countryList[] = $temp;
            }
        }

        return response()->json([
            'status' => 200,
            'msg' => __("messages.success"),
            'data' => $countryList
        ]);
    }

     public function getAllQuestionAnswer()
    {
        $userId         =       JWTAuth::user()->id;
       
        $DB             =          new VibeQuestion();
        $DB             =         $DB->newQuery();
        $data             =         $DB->with(['answers'])
            ->orderBy('id', 'desc')->paginate($this->paginate);
        $this->data->current_page         =         $data->currentPage();
        $this->data->last_page              =         $data->lastPage();
        $this->data->next_page              =         ($data->lastPage() >= ($data->currentPage() + 1)) ? $data->currentPage() + 1 : 0;
        $this->data->total                  =         $data->total();
        $this->data->data                  =         $data->items();
       
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => $this->data
        ]);
    }
    
    public function userInit(Request $request)
    {



        $countryList =   array();
        $data = $public_photos = $private_photos = $dataBodyType = $dataDrinking = $dataLifestyleChoices = $dataLookingFor = $dataReligions = $dataWorkouts = $standOuts = $partners = $some3 =  array();


        $validator = Validator::make($request->all(), [
            'user_id'       => 'required',
            'apikey'        => 'required',
            'device_type'   => 'required|in:Android,iOS',
            'device_token'  => 'required|string|max:255',
            'app_version'   => 'required|string|max:50',
            'os_version'    => 'required|string|max:50',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {

            //$userData = User::where('users.id',$request->user_id)->with('likes') // superlike CR
            $userData = User::where('users.id', $request->user_id)->select('users.id', 'gender', 'points', 'full_name', 'about_me', 'dob', 'email', 'some3', 'country', 'height_type', 'height', 'interested_in', 'body_types', 'religions', 'fantasy', 'partner', 'sub_fantasy', 'drinking', 'looking_for', 'users.workouts_id', 'users.interests_id', 'users.standouts_id', 'users.country', 'users.nationality', 'lifestyle_choices', 'nationality_with_interest', 'is_verified', 'subscription_plan', 'subscription_plan_name', 'subscription_plan_desc', 'expire_date', 'referral_code')
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
                ->first();




            $tempData['id']                = $userData->id;
            $tempData['email']             = $userData->email;
            $tempData['full_name']         = $userData->full_name;
            $tempData['some3']                = $userData->some3;
            $tempData['points']            = $userData->points;
            $tempData['dob']               = $userData->dob;
            $tempData['gender']            = $userData->gender;
            $tempData['interested_in']     = $userData->interested_in;
            $tempData['height_type']       = $userData->height_type;
            $tempData['height']            = $userData->height;
            $tempData['about_me']          = $userData->about_me;
            $tempData['is_verified']       = $userData->is_verified;
            $tempData['subscription_plan'] = $userData->subscription_plan;
            $tempData['country']           = $userData->country;
            $tempData['referral_code']           = $userData->referral_code;

            $tempData['subscription_plan_name']           = $userData->subscription_plan_name;
            $tempData['subscription_plan_desc']           = $userData->subscription_plan_desc;
            $tempData['expire_date']           = $userData->expire_date;

            $this->data->userInfo          = $tempData;
            $bodyType                      = DB::table('body_types')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($bodyType)) {
                foreach ($bodyType as $bVal) {
                    $bVal->is_selected = ($userData->body_types == $bVal->id) ? 1 : 0;
                    $dataBodyType[] = $bVal;
                }
            }
            $this->data->bodyType = $dataBodyType;

            $drinking = DB::table('drinking')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($drinking)) {
                foreach ($drinking as $dVal) {
                    $dVal->is_selected = ($userData->drinking == $dVal->id) ? 1 : 0;
                    $dataDrinking[] = $dVal;
                }
            }
            $this->data->drinking = $dataDrinking;

            $lifestyleChoices = DB::table('lifestyle_choices')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($lifestyleChoices)) {
                foreach ($lifestyleChoices as $lCVal) {
                    $lCVal->is_selected = ($userData->lifestyle_choices == $lCVal->id) ? 1 : 0;
                    $dataLifestyleChoices[] = $lCVal;
                }
            }
            $this->data->lifestyleChoices = $dataLifestyleChoices;

            $lookingFor = DB::table('looking_for')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($lookingFor)) {
                foreach ($lookingFor as $lFVal) {
                    $lFVal->is_selected = ($userData->looking_for == $lFVal->id) ? 1 : 0;
                    $dataLookingFor[] = $lFVal;
                }
            }
            $this->data->lookingFor = $dataLookingFor;

            $religions = DB::table('religions')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($religions)) {
                foreach ($religions as $rVal) {
                    $rVal->is_selected = ($userData->religions == $rVal->id) ? 1 : 0;
                    $dataReligions[] = $rVal;
                }
            }
            $this->data->religions = $dataReligions;

            $workouts = DB::table('workouts')->where('status', 1)->select('id', 'name')->get()->toArray();

            $addedWorkouts = explode(",", $userData->workouts_id);
            if (count($workouts)) {
                foreach ($workouts as $wOVal) {
                    $wOVal->is_selected = (in_array($wOVal->id, $addedWorkouts) == 1) ? 1 : 0;
                    $dataWorkouts[] = $wOVal;
                }
            }
            $this->data->workouts = $dataWorkouts;

            $interests = DB::table('interests')->where('status', 1)->select('id', 'name', 'image', 'thumb')->orderBy('name', 'asc')->get()->toArray();
            $addedInterests = explode(",", $userData->interests_id);
            if (count($interests)) {
                foreach ($interests as $val) {
                    //$val->image = url('public/uploads/interests/'.$val->image);
                    //$val->thumb = url('public/uploads/interests/'.$val->thumb);

                    $val->thumb     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . 'thumb-' . $val->image))) ? url("public/images/no-image.png") : url("public/uploads/interests/thumb-" . $val->image);


                    $val->image     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . $val->image))) ? url("public/images/no-image.png") : url("public/uploads/interests/" . $val->image);


                    $val->is_selected = (in_array($val->id, $addedInterests) == 1) ? 1 : 0;
                    $data[] = $val;
                }
            }
            $this->data->interests = $data;

            $data = array();
            $standOuts = DB::table('standouts')->where('status', 1)->select('id', 'name', 'flag')->orderBy('name', 'asc')->get()->toArray();
            $addedStandouts = explode(",", $userData->standouts_id);
            if (count($standOuts)) {
                foreach ($standOuts as $val) {



                    $val->thumb     =      ($val->flag == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "standout" . DIRECTORY_SEPARATOR . 'thumb-' . $val->flag))) ? url("public/images/no-image.png") : url("public/uploads/standout/thumb-" . $val->flag);


                    $val->image     =      ($val->flag == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "standout" . DIRECTORY_SEPARATOR . $val->flag))) ? url("public/images/no-image.png") : url("public/uploads/standout/" . $val->flag);



                    //$val->image = url('public/uploads/standout/'.$val->flag);
                    //$val->thumb = url('public/uploads/standout/'.$val->flag);
                    $val->is_selected = (in_array($val->id, $addedStandouts) == 1) ? 1 : 0;
                    $data[] = $val;
                }
            }
            $this->data->standOuts = $data;





            ////
            $drinking = DB::table('partner')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($drinking)) {
                foreach ($drinking as $dVal) {
                    $dVal->is_selected = ($userData->partner == $dVal->id) ? 1 : 0;
                    $partners[] = $dVal;
                }
            }
            $this->data->partners = $partners;


            $drinking = DB::table('fantasy_sub')->where('status', 1)->select('id', 'name', 'fantasy_id as partner_id')->orderBy('name', 'asc')->get()->toArray();
            if (count($drinking)) {
                foreach ($drinking as $dVal) {
                    $dVal->is_selected = ($userData->sub_fantasy == $dVal->id) ? 1 : 0;
                    $some3[] = $dVal;
                }
            }
            $this->data->fantasy = $some3;





            $connectCountrys = ConnectCountry::where(['status' => 1])->select('*')->orderBy('name', 'asc')->get();
            if (count($connectCountrys)) {
                foreach ($connectCountrys as $con) {
                    $temp['id']                       = $con->id;
                    $temp['name']                     = $con->name;
                    $temp['country_code']                = $con->dial_code;
                    $temp['flag']                = $this->countryFlagUrl . $con->image;
                    $temp['emoji']              = $con->emoji;
                    $temp['is_selected'] = ($con->id == $userData->country) ? 1 : 0;
                    $countryList[] = $temp;
                }
            }
            $this->data->countryList = $countryList;
            $userData->nationality_with_interest        =     explode(",", $userData->nationality_with_interest);
            $nationalities = DB::table('nationalities')->where('status', 1)->select('id', 'name', 'flag')->orderBy('name', 'asc')->get()->toArray();
            if (count($nationalities)) {
                foreach ($nationalities as $naVal) {
                    $naVal->is_selected                   = ($naVal->id == $userData->nationality) ? 1 : 0;
                    $naVal->is_selectedInterested         =  (in_array($naVal->id, $userData->nationality_with_interest) == 1) ? 1 : 0;
                    $naVal->flag                          = url("public/uploads/nationality/" . $naVal->flag);
                    $dataNationalities[]                  = $naVal;
                }
            }
            $this->data->nationalities             = $dataNationalities;

            if ($request->user_id) {
                $interests = DB::table('user_photos')->where('user_id', $request->user_id)->select('id', 'photo_type', 'image', 'thumb', 'is_primary')->get()->toArray();
                if (count($interests)) {
                    foreach ($interests as $val) {
                        $val->image = url('public/uploads/users/' . $request->user_id . "/" . $val->image);
                        $val->thumb = url('public/uploads/users/' . $request->user_id . "/" . $val->thumb);;
                        if ($val->photo_type == 1) {
                            $private_photos[] = $val;
                        } else {
                            $public_photos[] = $val;
                        }
                    }
                }
            }

            $this->data->private_photos = $private_photos;
            $this->data->public_photos = $public_photos;

            $this->data->reportCategory =
                array_values(
                    [
                        ['name' => 'Inappropriate Behaviour', 'items' => [array("name" => 'Nudity'), ['name' => 'Violent']]],
                        ['name' => 'Inappropriate Bio', 'items' => [array("name" => 'Harassment'), ['name' => 'Offensive Content']]],
                        ['name' => 'Under Aged Profile', 'items' => [array("name" => 'Under Age')]],
                        ['name' => 'Other', 'items' => []]


                    ]
                );



            $this->msg = __("messages.success");
            $this->status = 200;
        }
        return response()->json([
            'status' => $this->status,
            'msg' => $this->msg,
            'data' => $this->data
        ]);
    }


    public function signOut(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'apikey'        => 'required',
            'device_type'   => 'required|in:Android,iOS',
            'device_token'  => 'required|string|max:255',
            'app_version'   => 'required|string|max:50',
            'os_version'    => 'required|string|max:50',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {

            $userId     =     JWTAuth::user()->id;

            DB::table('users')->where(['id' => $userId])->update(['auth_token' => NULL, 'device_token' => '']);

            JWTAuth::user()->auth_token = NULL;
            JWTAuth::user()->save();
            JWTAuth::invalidate($request->token);






            $this->msg = __("messages.singOut");
            $this->status = 200;
        }
        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }

    public function reactUser(Request $request)
    {

        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'react_user_id' => ['required', 'exists:users,id', new ActiveUser],
            'action' => 'required|in:like,dislike,superlike'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {

            try {

                if ($request->action != 'dislike') {

                    //\DB::connection()->enableQueryLog();


                    //Bhoopendra Kumar
                    // $likeCount         =  DB::table('likes')->where(['user_id' => $user_id, 'action' => 'like'])->orWhere(function ($query) use ($user_id) {
                    //     $query->where(['user_id' => $user_id, 'action' => 'superlike']);
                    // })->whereRaw('DATE_FORMAT(`updated_at`,"%Y-%m-%d") = "' . date("Y-m-d") . '"')->count();

                     $user = JWTAuth::user();
                     $like_action=$request->action;
                      $today = date("Y-m-d");

                      $subscription = DB::table('user_subscriptions')
                                ->where('user_id', $user_id)
                                ->orderBy('expiry', 'desc')
                                ->first();

                    $superlikeTotalCount = DB::table('likes')
                            ->where(['user_id' => $user_id, 'action' => 'superlike'])
                            ->count();

                    $startDate = $subscription ? ($subscription->expiry < $today ? $subscription->expiry : $today) : $today;

                        // Like count from start date
                        $likeCount = DB::table('likes')
                            ->where(['user_id' => $user_id, 'action' => 'like'])
                            ->whereRaw('DATE_FORMAT(`updated_at`, "%Y-%m-%d") >= ?', [$startDate])
                            ->count();

                        // Superlike count from start date
                        $superlikeCount = DB::table('likes')
                            ->where(['user_id' => $user_id, 'action' => 'superlike'])
                            ->whereRaw('DATE_FORMAT(`updated_at`, "%Y-%m-%d") >= ?', [$startDate])
                            ->count();

                        if ($subscription) {
                            $superlikeTotalCount = $superlikeCount;
                        }





                        if ($likeCount && $user->is_verified < 1 && $likeCount >= Config::get('constants.FREE_SUBSCRIPTION_PROFILE_LIKE_THRESHOLD') && $like_action=='like') {
                            return   response()->json([
                                'msg'    => "In free subscription you can like up to " . Config::get('constants.FREE_SUBSCRIPTION_PROFILE_LIKE_THRESHOLD') . " profiles daily. Subscribe to Premium Plan just now for unlimited access.",
                                'status' => 201,
                                'data'   => []
                            ]);
                        }

                        if ($superlikeTotalCount && $user->is_verified < 1 && $superlikeTotalCount >= Config::get('constants.FREE_SUBSCRIPTION_PROFILE_SUPER_LIKE_LIFE_TIME_THRESHOLD') && $like_action=='superlike') {
                            return  response()->json([
                                'msg'    => "In free subscription you can superlike up to " . Config::get('constants.FREE_SUBSCRIPTION_PROFILE_SUPER_LIKE_LIFE_TIME_THRESHOLD') . " profiles in a lifetime. Subscribe to Premium Plan just now for unlimited access.",
                                'status' => 201,
                                'data'   => []
                            ]);
                        }

                        if ($superlikeCount && $user->is_verified < 1 && $superlikeCount >= Config::get('constants.FREE_SUBSCRIPTION_PROFILE_SUPER_LIKE_THRESHOLD') && $like_action=='superlike') {
                            return  response()->json([
                                'msg'    => "In free subscription you can superlike up to " . Config::get('constants.FREE_SUBSCRIPTION_PROFILE_SUPER_LIKE_THRESHOLD') . " profiles daily. Subscribe to Premium Plan just now for unlimited access.",
                                'status' => 201,
                                'data'   => []
                            ]);
                        }






                }





                /*
				// superlike cr
				$likeCount		 =  DB::table('likes')->where(['user_id'=>$user_id,'action'=>'later'])->whereRaw('DATE_FORMAT(`updated_at`,"%Y-%m-%d") = "'.date("Y-m-d").'"')->count();
				if($likeCount && JWTAuth::user()->is_verified < 1 && $likeCount > Config::get('constants.FREE_SUBSCRIPTION_PROFILE_MAY_BE_LATER_THRESHOLD')){

					return response()->json([
						'msg'    => "In free subscription you can mark upto ".Config::get('constants.FREE_SUBSCRIPTION_PROFILE_MAY_BE_LATER_THRESHOLD')." profiles as \"May Be Later\" daily. Subscribe Premium Plan just now for unlimited access.",
						'status' => 201,
						'data'   => []
					]);

				}
			*/

                $count             =     DB::table('likes')->where(['user_id' => $user_id, 'profile_id' => $request->react_user_id])->count();
                if ($count == 0) {
                    DB::table('likes')->insert(['user_id' => $user_id, 'profile_id' => $request->react_user_id, 'action' => $request->action]);
                } else {
                    DB::table('likes')
                        ->where(['user_id' => $user_id, 'profile_id' => $request->react_user_id])
                        ->update(['action' => $request->action, 'updated_at' => date("Y-m-d H:i:s")]);
                }
                $userDetails = User::where('id', $user_id)->first();
                $profileData = User::where('id', $request->react_user_id)->first();
                if ($request->action == 'like') {
                    // sendNotification
                    $notification_data = ["user_id" => $profileData->id, "type" => "ProfileLiked", "title" => "Your profile have a new like.", "description" => $userDetails->full_name . " liked your profile.", "link_id" => $userDetails['id']];
                    Helper2::sendPushNotification($profileData, $notification_data);
                }

                if ($request->action == 'superlike') {
                    // sendNotification
                    $notification_data = ["user_id" => $profileData->id, "type" => "ProfileSuperLiked", "title" => "Your profile have a new superlike.", "description" => $userDetails->full_name . " superliked your profile.", "link_id" => $userDetails['id']];
                    Helper2::sendPushNotification($profileData, $notification_data);
                }

                /*
            if($request->action == 'dislike'){
               //    DB::table('likes')->where(['action'=>'like','user_id'=>$request->react_user_id,'profile_id'=>$user_id])->delete();
            }
			*/

            if($request->action == 'dislike'){
                DB::table('likes')
                ->where([
                    'user_id' => $request->react_user_id,
                    'profile_id' => $user_id,
					'action' => 'like',
                ])
                ->orWhere(function ($query) use ($user_id, $request) {
                    $query->where([
                        'user_id' => $request->react_user_id,
                        'profile_id' => $user_id,
                        'action' => 'superlike'
                    ]);
                })
                ->delete();

				DB::table('likes')
                ->where([
                    'user_id' => $user_id,
                    'profile_id' => $request->react_user_id,
					'action' => 'like',
                ])
                ->orWhere(function ($query) use ($user_id, $request) {
                    $query->where([
                        'user_id' => $user_id,
                        'profile_id' => $request->react_user_id,
                        'action' => 'superlike'
                    ]);
                })
                ->delete();


            }

                $count1         =     DB::table('likes')->where(['user_id' => $user_id, 'profile_id' => $request->react_user_id, 'action' => 'like'])->orWhere(function ($query) use ($user_id, $request) {
                    $query->where(['user_id' => $user_id, 'profile_id' => $request->react_user_id, 'action' => 'superlike']);
                })->count();


                $count2         =     DB::table('likes')->where(['user_id' => $request->react_user_id, 'profile_id' => $user_id, 'action' => 'like'])->orWhere(function ($query) use ($user_id, $request) {
                    $query->where(['user_id' => $request->react_user_id, 'profile_id' => $user_id, 'action' => 'superlike']);
                })->count();


                if ($user_id < $request->react_user_id) {
                    $user_id_1        =    $user_id;
                    $user_id_2        =    $request->react_user_id;
                } else {
                    $user_id_1        =    $request->react_user_id;
                    $user_id_2        =    $user_id;
                }

                if ($count1 > 0 && $count2 > 0) {
                    $count = DB::table('mutual')->where(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2])->count();
                    if ($count == 0) {
                        DB::table('mutual')->insert(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2]);
                        // sendNotification
                        $notification_data = ["user_id" => $profileData->id, "type" => "MutualMatch", "title" => "You have a new mutual match.", "description" => "You are mutual matched with " . $userDetails->full_name . ".", "link_id" => $userDetails['id']];
                        Helper2::sendPushNotification($profileData, $notification_data);

                        $notification_data = ["user_id" => $userDetails->id, "type" => "MutualMatch", "title" => "You have a new mutual match.", "description" => "You are mutual matched with " . $profileData->full_name . ".", "link_id" => $profileData['id']];
                        Helper2::sendPushNotification($userDetails, $notification_data);

                        ///
                        // give reward to user 01
                        $rewardCount = DB::table('points')->where([
                            'action' => 'MutualMatchReward',
                            'user_id' => $user_id_1
                        ])->count();
                        if ($rewardCount  == 0) {
                            $viewCount = DB::table('mutual')->where(['user_id_1' => $user_id_1])
                                ->orWhere(['user_id_2' => $user_id_1])->count();
                            if ($viewCount == Config::get('constants.MUTUAL_MATCH_THRESHOLD_FOR_REWARD')) {
                                doWalletTransaction(
                                    $user_id_1,
                                    Config::get('constants.MUTUAL_MATCH_NO_FOR_REWARD'),
                                    'CREDIT',
                                    'MutualMatchReward',
                                    0
                                );

                                $receiverDetails         =     User::where('id', $user_id_1)->first();
                                $notification_data = [
                                    'user_id' => $receiverDetails->id, 'title' => 'You received new reward.',
                                    'description' => "Congratulations! You've earned coins for achieving " . Config::get('constants.MUTUAL_MATCH_THRESHOLD_FOR_REWARD') . " mutual matches on your profile.",
                                    'type' => 'MutualMatchReward', 'link_id' => 0
                                ];
                                Helper2::sendPushNotification($receiverDetails, $notification_data);
                            }
                        }
                        $rewardCount = DB::table('points')->where([
                            'action' => 'MutualMatchReward',
                            'user_id' => $user_id_2
                        ])->count();
                        if ($rewardCount  == 0) {
                            $viewCount = DB::table('mutual')->where(['user_id_1' => $user_id_2])
                                ->orWhere(['user_id_2' => $user_id_2])->count();
                            if ($viewCount == Config::get('constants.MUTUAL_MATCH_THRESHOLD_FOR_REWARD')) {
                                doWalletTransaction(
                                    $user_id_2,
                                    Config::get('constants.MUTUAL_MATCH_NO_FOR_REWARD'),
                                    'CREDIT',
                                    'MutualMatchReward',
                                    0
                                );

                                $receiverDetails         =     User::where('id', $user_id_2)->first();
                                $notification_data = [
                                    'user_id' => $receiverDetails->id, 'title' => 'You received new reward.',
                                    'description' => "Congratulations! You've earned coins for achieving " . Config::get('constants.MUTUAL_MATCH_THRESHOLD_FOR_REWARD') . " mutual matches on your profile.",
                                    'type' => 'MutualMatchReward', 'link_id' => 0
                                ];
                                Helper2::sendPushNotification($receiverDetails, $notification_data);
                            }
                        }
                        // give reward to user 02

                        ///
                    }
                } else {
                    DB::table('mutual')->where(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2])->delete();
                }


                if ($request->action == 'like' || $request->action == 'superlike') {

                    $rewardCount = DB::table('points')->where(['action' => 'ProfileLikedReward', 'user_id' => $request->react_user_id])->count();
                    // pr($rewardCount);die;
                    if ($rewardCount  == 0) {
                        $likeCount = DB::table('likes')->where(['action' => 'like', 'profile_id' => $request->react_user_id])->count();
                        if ($likeCount == Config::get('constants.PROFILE_LIKE_THRESHOLD_FOR_REWARD')) {
                            doWalletTransaction(
                                $request->react_user_id,
                                Config::get('constants.PROFILE_LIKE_NO_FOR_REWARD'),
                                'CREDIT',
                                'ProfileLikedReward',
                                0
                            );

                            $receiverDetails         =     User::where('id', $request->react_user_id)->first();
                            $notification_data = [
                                'user_id' => $receiverDetails->id, 'title' => 'You received new reward.',
                                'description' => "Congratulations! You've earned coins for gaining " . Config::get('constants.PROFILE_LIKE_THRESHOLD_FOR_REWARD') . " likes on your profile.",
                                'type' => 'ProfileLikedReward', 'link_id' => 0
                            ];
                            Helper2::sendPushNotification($receiverDetails, $notification_data);
                        }
                    }
                }

                $this->msg = __("Action executed successfully.");
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => []
        ]);
    }

    public function initiateChat(Request $request)
    {
        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'profile_id' => 'required',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                if ($user_id < $request->profile_id) {
                    $user_id_1        =    $user_id;
                    $user_id_2        =    $request->profile_id;
                } else {
                    $user_id_1        =    $request->profile_id;
                    $user_id_2        =    $user_id;
                }

                $count = DB::table('invitations')->where(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2])->count();
                if ($count == 0) {
                    DB::table('invitations')->insert(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2, 'from_id' => $user_id, 'to_id' => $request->profile_id]);
                }
                $this->msg = __("Action executed successfully.");
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => []
        ]);
    }
    public function receivedGiftListing(Request $request)
    {
        if (JWTAuth::user()->latitude == '') {
            JWTAuth::user()->latitude    =    0;
        }
        if (JWTAuth::user()->longitude == '') {
            JWTAuth::user()->longitude    =    0;
        }
        $haversine      =     "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
							 * cos(radians(latitude))
							 * cos(radians(longitude)
							 - radians(" . JWTAuth::user()->longitude . "))
							 + sin(radians(" . JWTAuth::user()->latitude . "))
							 * sin(radians(latitude))))";

        $DB             =          new UserGift();
        $DB             =         $DB->newQuery();
        $coinData         =         $DB->select('user_gifts.*', 'gift_managers.gift_image', 'sender.full_name as senderName', 'sender.latitude', 'sender.longitude', 'sender.is_verified', 'sender.id as senderId', 'religions.name as religionName', 'connect_countrys.name as countryName', 'connect_countrys.image as countryFlag', 'connect_countrys.emoji')
            ->selectRaw("{$haversine} AS km")
            ->selectRaw("TIMESTAMPDIFF(YEAR,sender.dob,CURDATE()) AS age")
            ->leftJoin('gift_managers', 'gift_managers.id', '=', 'user_gifts.gift_id')
            ->leftJoin('users as sender', 'sender.id', '=', 'user_gifts.user_id')
            ->leftJoin('religions', 'religions.id', '=', 'sender.religions')
            ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'sender.country')
            ->where(['receiver_id' => $request->user_id])
            ->orderBy('user_gifts.id', 'desc')->paginate($this->paginate);
        $this->data->current_page         =         $coinData->currentPage();
        $this->data->last_page              =         $coinData->lastPage();
        $this->data->next_page              =         ($coinData->lastPage() >= ($coinData->currentPage() + 1)) ? $coinData->currentPage() + 1 : 0;
        $this->data->total                  =         $coinData->total();

        $userIds                         =        [];
        if ($coinData->count() > 0) {
            foreach ($coinData as $row) {
                $userIds[]        =    $row['user_id'];
            }
            $userIds    =    array_unique($userIds);
        }

        $allPhotos  = DB::table('user_photos')->where('is_primary', 1)->whereIn('user_id', $userIds)->select('user_id', 'thumb')->get()->toArray();
        $allPhotosReArrange = [];
        foreach ($allPhotos as $photoRow) {
            $allPhotosReArrange[$photoRow->user_id] = $photoRow->thumb;
        }

        if ($coinData->count() > 0) {
            foreach ($coinData as $row) {

                $row['gift_image']   = ($row['gift_image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "giftmanager" . DIRECTORY_SEPARATOR . "thumb-" . $row['gift_image']))) ? url("public/images/no-image.png") : url("public/uploads/giftmanager/thumb-" . $row['gift_image']);

                //$row['countryFlag']		   = 	($row->countryFlag == '' or !File::exists(public_path("uploads".DIRECTORY_SEPARATOR."flag".DIRECTORY_SEPARATOR.'thumb-'.$row->countryFlag)))? url("public/images/no-image.png"):url("public/uploads/flag/thumb-".$row->countryFlag);

                $row['countryFlag']                = $this->countryFlagUrl . $row->countryFlag;
                $row['countryEmoji']                = $row->emoji;

                $mile                      =     $row->km * 0.621371;
                $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                $row['distance']           =     $distance;
                if (isset($allPhotosReArrange[$row->senderId])) {
                    $row->senderThumb =  ($allPhotosReArrange[$row->senderId] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $row->senderId . DIRECTORY_SEPARATOR . $allPhotosReArrange[$row->senderId]))) ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $row->senderId . "/" . $allPhotosReArrange[$row->senderId]);
                } else {
                    $row->senderThumb =  url("public/images/user-dummy.png");
                }
                $this->data->data[]           =        $row;
            }
        }

        $this->msg = __("Action executed successfully.");
        $this->status = 200;


        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }
    public function giftListing(Request $request)
    {

        $validator = Validator::make($request->all(), []);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {

            $DB             =          new GiftManager();
            $DB             =         $DB->newQuery();
            $coinData         =         $DB->where(['status' => 1])->orderBy('created_at', 'desc')->paginate($this->paginate);
            $this->data->current_page         =         $coinData->currentPage();
            $this->data->last_page              =         $coinData->lastPage();
            $this->data->next_page              =         ($coinData->lastPage() >= ($coinData->currentPage() + 1)) ? $coinData->currentPage() + 1 : 0;
            $this->data->total                  =         $coinData->total();

            if ($coinData->count() > 0) {
                foreach ($coinData as $row) {
                    $row->gift_image = ($row['gift_image'] == '') ? url("public/images/no-image.png") : url("public/uploads/giftmanager/thumb-" . $row['gift_image']);
                    $this->data->data[]             =        $row;
                }
            }

            $this->msg = __("Action executed successfully.");
            $this->status = 200;
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }
    public function coinListing(Request $request)
    {

        $validator = Validator::make($request->all(), []);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {

            $DB             =          new Coin();
            $DB             =         $DB->newQuery();
            $coinData         =         $DB->where(['status' => 1])->orderBy('no_of_coin', 'asc')->paginate($this->paginate);
            $this->data->current_page         =         $coinData->currentPage();
            $this->data->last_page              =         $coinData->lastPage();
            $this->data->next_page              =         ($coinData->lastPage() >= ($coinData->currentPage() + 1)) ? $coinData->currentPage() + 1 : 0;
            $this->data->total                  =         $coinData->total();
            if ($coinData->count() > 0) {
                foreach ($coinData as $row) {
                    $this->data->data[]             =        $row;
                }
            }

            $this->msg = __("Action executed successfully.");
            $this->status = 200;
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }

    public function unMatch(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'profile_id' => 'required',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                $user_id        =    JWTAuth::user()->id;
                if ($user_id < $request->profile_id) {
                    $user_id_1        =    $user_id;
                    $user_id_2        =    $request->profile_id;
                } else {
                    $user_id_1        =    $request->profile_id;
                    $user_id_2        =    $user_id;
                }

                DB::table('mutual')->where(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2])->delete();
                DB::table('likes')->where(['user_id' => $user_id, 'profile_id' => $request->profile_id])->delete();
                DB::table('likes')->where(['user_id' => $request->profile_id, 'profile_id' => $user_id])->delete();
                $this->msg = __("Unmatched successfully.");
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => []
        ]);
    }

    public function reportUser(Request $request)
    {
        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'react_user_id' => ['required', 'exists:users,id', new ActiveUser],
            'category'         => 'required',
            'reason'         => 'required'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                $count                 =     DB::table('reports')->where(['from_id' => $user_id, 'to_id' => $request->react_user_id])->count();
                $loginUserDetails     = User::where('id', $user_id)->first();
                $userDetails         = User::where('id', $request->react_user_id)->first();
                if ($count == 0) {
                    DB::table('reports')->insert(['from_id' => $user_id, 'to_id' => $request->react_user_id, 'category' => $request->category, 'reason' => $request->reason]);
                    $countTotalReport             =     DB::table('reports')->where(['to_id' => $request->react_user_id])->count();
                    $settings                     =   getSetting("Warning Profile Report Count");
                    if ($countTotalReport >= $settings->value) {

                        $notification_data = ["user_id" => $userDetails->id, "type" => "ProfileReported", "title" => "Your profile reported around " . $countTotalReport . " times.", "description" => "Your profile reported around " . $countTotalReport . " times.", "link_id" => $userDetails['id']];
                        Helper2::sendPushNotification($userDetails, $notification_data);
                    }

                    $settings                     =   getSetting("Block Profile Report Count");
                    if ($countTotalReport >= $settings->value) {
                        $notification_data = ["user_id" => $userDetails->id,  "type" => "AdminNotification", "title" => "Your profile is deactivated.", "description" => "Your profile is deactivated by admin due to inappropriate content."];
                        Helper2::sendPushNotification($userDetails, $notification_data);
                        DB::table('users')->where(['id' => $userDetails->id])->update(['status' => 0, 'auth_token' => '', 'device_token' => '']);
                    }

                    $adminDetails         =     User::where('id', 1)->first();

                    $notification_data = ["user_id" => $adminDetails->id, "type" => "AdminNotification", "title" => "Profile Reported.", "description" => $loginUserDetails->full_name . " reported " . $userDetails['full_name'] . "."];
                    Helper2::sendPushNotification($adminDetails, $notification_data);

                    $this->msg = __("User reported successfully.");
                    $this->status = 200;
                } else {
                    $this->msg = __("You already reported this user before.");
                    $this->status = 201;
                }
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => []
        ]);
    }
    public function purchaseCoin(Request $request)
    {
        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'coin_id'        => 'required',
            'transaction_id' => 'required',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                $coinDetails     = Coin::where('id', $request->coin_id)->first();
                $count             =     DB::table('points')->where(['transaction_id' => $request->transaction_id])->count();
                if ($count == 0) {
                    doWalletTransaction($user_id, $coinDetails->no_of_coin, 'CREDIT', 'PURCHASED', $request->transaction_id);

                    $affected = DB::table('points')
                        ->where(['transaction_id' => $request->transaction_id])
                        ->update(['price' => $coinDetails->price, 'coin_name' => $coinDetails->name]);

                    $userDetails         =     User::where('id', $user_id)->first();

                    $notification_data     =     ["user_id" => $userDetails->id, "type" => "CoinPurchased", "title" => "Coin Purchased.", "description" => $coinDetails->no_of_coin . " coin purchased successfully.", "link_id" => $userDetails['id']];
                    Helper2::sendPushNotification($userDetails, $notification_data);


                    $adminDetails         =     User::where('id', 1)->first();
                    $notification_data = ["user_id" => $adminDetails->id, "type" => "AdminNotification", "title" => "Coin Purchased.", "description" => $userDetails->full_name . " purchased " . $coinDetails->no_of_coin . " coins."];
                    Helper2::sendPushNotification($adminDetails, $notification_data);

                    $this->msg = __("Coin purchased successfully.");
                    $this->status = 200;
                    $this->data         =     User::where('id', $user_id)->first();
                } else {
                    $this->msg = __("This transaction id already exists.");
                    $this->status = 201;
                }
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }

    public function completeProfile(Request $request)
    {

        switch ($request->step) {

            case '2':
                $validator = Validator::make($request->all(), [
                    'user_id'       => 'required',
                    'religions'     => 'required',
                    'looking_for'   => 'required',
                    'lifestyle_choices' => 'required',
                    'drinking'      => 'required',
                    'workout'       => 'required',
                    'apikey'        => 'required',
                    'device_type'   => 'required|in:Android,iOS',
                    'device_token'  => 'required|string|max:255',
                    'app_version'   => 'required|string|max:50',
                    'os_version'    => 'required|string|max:50',
                ]);
                break;
            case '3':
                $validator = Validator::make($request->all(), [
                    'user_id'       => 'required',
                    'interests'     => 'required',
                    'apikey'        => 'required',
                    'device_type'   => 'required|in:Android,iOS',
                    'device_token'  => 'required|string|max:255',
                    'app_version'   => 'required|string|max:50',
                    'os_version'    => 'required|string|max:50',
                ]);
                break;
            case '4':
                $validator = Validator::make($request->all(), [
                    'user_id'       => 'required',
                    'standout'     => 'required',
                    'apikey'        => 'required',
                    'device_type'   => 'required|in:Android,iOS',
                    'device_token'  => 'required|string|max:255',
                    'app_version'   => 'required|string|max:50',
                    'os_version'    => 'required|string|max:50',
                ]);
                break;
            case '5':
                $validator = Validator::make($request->all(), [
                    'user_id'                   => 'required',
                    'country'                   => 'required',
                    'nationality'               => 'required',
                    'nationality_with_interest' => 'required',
                    'apikey'                    => 'required',
                    'device_type'               => 'required|in:Android,iOS',
                    'device_token'              => 'required|string|max:255',
                    'app_version'               => 'required|string|max:50',
                    'os_version'                => 'required|string|max:50',
                ]);
                break;

            default:

                $validator = Validator::make($request->all(), [
                    'user_id'       => 'required',
                    'full_name'     => 'required',
                    'dob'           => 'required',
                    'gender'        => 'required|in:1,2',
                    'interested_in' => 'required|in:1,2',
                    'body_types'    => 'required',
                    'height_type'   => 'required|in:Feet,Cm',
                    'height'        => 'required',
                    'image'         => 'nullable|image|mimes:jpeg,jpg,png,gif|max:1024',
                    'apikey'        => 'required',
                    'device_type'   => 'required|in:Android,iOS',
                    'device_token'  => 'required|string|max:255',
                    'app_version'   => 'required|string|max:50',
                    'os_version'    => 'required|string|max:50',
                    //'email'         => 'nullable|email|max:50|unique:users,email,' . $request->user_id,
                    'some3'            => 'required'
                ]);
                break;
        }
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                $Udata = User::where('id', $request->user_id)->first();

                switch ($request->step) {

                    case '1':
                        $Udata['full_name']     = $request->full_name;
                        $Udata['dob']           = $request->dob;
                        $Udata['gender']        = $request->gender;
                        $Udata['interested_in'] = $request->interested_in;
                        $Udata['body_types']    = $request->body_types;
                        $Udata['height_type']   = $request->height_type;
                        $Udata['height']        = $request->height;
                        $Udata['height']        = $request->height;
                        $Udata['email']         = $request->email;
                        $Udata['some3']         = $request->some3;
                        $Udata['sub_fantasy']   = $request->fantasy;
                        $Udata['partner']       = $request->partner;
                        $Udata['about_me']      = (isset($request->about_me) ? $request->about_me : "");

                        if (isset($request->image)) {
                            $Udata['image']         = fileUpload($request->image, '', "/uploads/users/");
                        }
                        break;

                    case '2':
                        $Udata['religions']         = $request->religions;
                        $Udata['looking_for']       = $request->looking_for;
                        $Udata['lifestyle_choices'] = $request->lifestyle_choices;
                        $Udata['drinking']          = $request->drinking;
                        $Udata['workouts_id']       = $request->workout;
                        break;

                    case '3':
                        $Udata['interests_id']       = $request->interests;
                        break;

                    case '4':
                        $Udata['standouts_id']       = $request->standout;
                        break;

                    case '5':

                        $Udata['country']     = $request->country;
                        $Udata['nationality'] = $request->nationality;
                        $Udata['nationality_with_interest'] = $request->nationality_with_interest;
                        break;
                }
                if ($Udata['is_profile_completed'] != 6) {
                    $Udata['is_profile_completed'] = (isset($request->step) == 1) ? $request->step : 1;
                }
                if ($request->step == 3) {
                    if (isset($Udata['interests_id']) && $Udata['interests_id'] != "") {
                        $explodeInterest            =    explode(",", $Udata['interests_id']);
                        $settings                     =   getSetting("Number of Interest User Can Select");
                        if ($settings->value < count($explodeInterest)) {
                            return response()->json([
                                'msg'       => "You can't select more than " . $settings->value . " Interests.",
                                'status'    => 201,
                                'data'      => $this->data
                            ]);
                        } elseif (count($explodeInterest) < 3) {
                            return response()->json([
                                'msg'       => "You can't select less than 3 Interests.",
                                'status'    => 201,
                                'data'      => $this->data
                            ]);
                        }
                    }
                }

                if ($Udata->save()) {
                }

                $this->msg = "Profile updated successfully.";
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg'       => $this->msg,
            'status'    => $this->status,
            'data'      => $this->data
        ]);
    }


    public function uploadPhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image'         => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
            'photo_type'    => 'required|in:0,1'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                $file      = fileUpload($request->image, '', "/uploads/users/" . JWTAuth::user()->id);
                resize_image("/uploads/users/" . JWTAuth::user()->id . '/' . $file, 150, 150, false, array('folder' => public_path() . "/uploads/users/" . JWTAuth::user()->id . "/", 'file' => 'thumb-' . $file, 'type' => ''));

                $data['image'] = $file;
                $data['thumb'] = 'thumb-' . $file;
                $data['user_id']    = JWTAuth::user()->id;
                $data['photo_type'] = $request->photo_type;

                $count = DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->where('is_primary', 1)->count();
                $data['is_primary'] = 0;
                if ($count == 0) {
                    $data['is_primary'] = 1;
                }

                $temp = DB::table('user_photos')->insertGetId($data);

                $count = DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->where('photo_type', 0)->count();

                $user = User::find(JWTAuth::user()->id);
                if ($user->is_profile_completed < 6)
                    if ($count >= 3) {
                        $user->is_profile_completed = 6;
                        $user->save();

                        //
                        if (!empty($user->parent_id)) {
                            $parentDetails         =     User::where('id', $user->parent_id)->first();
                            $notification_data     = [
                                "user_id" => $parentDetails->id, "type" => "ReferralJoined",
                                "title" => "One of user joined with your referral code.",
                                "description" => "One of user joined with your referral code.", "link_id" => $user->id
                            ];
                            Helper2::sendPushNotification($parentDetails, $notification_data);
                        }
                        //

                    }

                $this->data->id = $temp;
                $this->data->is_primary = $data['is_primary'];
                $this->data->image = url('public/uploads/users/' . JWTAuth::user()->id . "/" . $data['image']);
                $this->data->thumb = url('public/uploads/users/' . JWTAuth::user()->id . "/" . $data['thumb']);
                $this->data->photo_type = $request->photo_type;
                $this->msg = __("messages.photo_upload");
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }

    public function photoDelete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'            => 'required'

        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                $countOne = DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->count();
                if ($countOne == 1) {
                    return response()->json([
                        'msg' => "This photo can't be deleted this is primary photo.",
                        'status' => 201,
                        'data' => new stdClass()
                    ]);
                }

                $data = DB::table('user_photos')->find($request->id);
                unlink('public/uploads/users/' . JWTAuth::user()->id . "/" . $data->image);
                unlink('public/uploads/users/' . JWTAuth::user()->id . "/" . $data->thumb);
                DB::table('user_photos')->where('id', $request->id)->delete();

                $count = DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->where('is_primary', 1)->count();

                if ($count == 0) {
                    $data = DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->orderBy('id', 'asc')->first();
                    if (!empty($data)) { //echo $data->id;die;
                        DB::table('user_photos')
                            ->where('id', $data->id)
                            ->update(['is_primary' => 1]);
                    }
                    $this->data = array("id" => $data->id);
                }
                $dataAlready = DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->where('is_primary', 1)->orderBy('id', 'asc')->first();
                if (!empty($dataAlready)) {
                    $this->data = array("id" => $dataAlready->id);
                } else {
                    $this->data = array("id" => 0);
                }
                $this->msg = __("messages.photo_delete");
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }
    public function makeProfilePic(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'            => 'required',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->update(['is_primary' => 0]);
                DB::table('user_photos')->where('id', $request->id)->where('user_id', JWTAuth::user()->id)->update(['is_primary' => 1]);
                $this->msg = __("Profile Picture has been changed successfully.");
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }
    public function getIds(Request $request)
    {

        $userId     =     JWTAuth::user()->id;
        $iBlocked = $blockedMe = $users     =   [];

        $blockedUsers = DB::table('user_blocks')
            ->where('user_id', $userId)
            ->selectRaw('GROUP_CONCAT(block_user_id order by updated_at desc) as user_ids')
            ->value('user_ids');
        if ($blockedUsers != '') {
            $iBlocked      =     explode(",", $blockedUsers);
        }

        $blockedUsers = DB::table('user_blocks')
            ->where('block_user_id', $userId)
            ->selectRaw('GROUP_CONCAT(user_id order by updated_at desc) as user_ids')
            ->value('user_ids');
        if ($blockedUsers != '') {
            $blockedMe      =     explode(",", $blockedUsers);
        }

        $users1     =     DB::table('mutual')
            ->where('user_id_1', $userId)
            ->selectRaw('GROUP_CONCAT(user_id_2 order by updated_at desc) as user_ids')
            ->value('user_ids');
        $users2     =     DB::table('mutual')
            ->where('user_id_2', $userId)
            ->selectRaw('GROUP_CONCAT(user_id_1 order by updated_at desc) as user_ids')
            ->value('user_ids');
        if ($users1 != '') {
            $users1      =     explode(",", $users1);
        } else {
            $users1      = array();
        }
        if ($users2 != '') {
            $users2        =    explode(",", $users2);
        } else {
            $users2      = array();
        }
        $users        =    array_merge($users1, $users2);

        return response()->json([
            'msg' =>  __("messages.success"),
            'status' => 200,
            'data' =>       (object)  array(
                'mutual' => $users,
                'iBlocked' => $iBlocked,
                'blockedMe' => $blockedMe
            )
        ]);
    }
    public function getMe(Request $request)
    {


        $data = $arr = array();
        $validator = Validator::make($request->all(), [
            'type'          => 'required',

        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {



            if (empty(JWTAuth::user()->longitude)) JWTAuth::user()->longitude = 0;
            if (empty(JWTAuth::user()->latitude)) JWTAuth::user()->latitude = 0;
            $userId     =     JWTAuth::user()->id;

            if ($request->type == 'live') { // remove loggedin user from all active rooms
                DB::table('room_users')->where('user_id', $userId)->delete();
                DB::statement('UPDATE rooms SET total = (SELECT COUNT(*) FROM room_users AS o WHERE o.room_id = rooms.id)');
            }


            $users        =    array();
            $haversine  =     "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
							 * cos(radians(latitude))
							 * cos(radians(longitude)
							 - radians(" . JWTAuth::user()->longitude . "))
							 + sin(radians(" . JWTAuth::user()->latitude . "))
							 * sin(radians(latitude))))";

            $DB         =          new User();
            $DB         =         $DB->newQuery();
            if ($request->type == 'referral') {
                $users = DB::table('points')
                    ->where('user_id', $userId)
                    ->selectRaw('GROUP_CONCAT(child_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'blocked') {
                $users = DB::table('user_blocks')
                    ->where('user_id', $userId)
                    ->selectRaw('GROUP_CONCAT(block_user_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'viewed') {
                $users = DB::table('user_viewed')
                    ->where('viewed_user_id', $userId)
                    ->selectRaw('GROUP_CONCAT(user_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'likedme') {
                $users = DB::table('likes')
                    ->where('profile_id', $userId)
                    ->where('action', 'like')
                    ->selectRaw('GROUP_CONCAT(user_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'superlikedme') {
                $users = DB::table('likes')
                    ->where('profile_id', $userId)
                    ->where('action', 'superlike')
                    ->selectRaw('GROUP_CONCAT(user_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'later') {
                $users = DB::table('likes')
                    ->where('user_id', $userId)
                    ->where('action', 'later')
                    ->selectRaw('GROUP_CONCAT(profile_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'likedyou') {
                $users = DB::table('likes')->where('user_id', $userId)
                    ->where('action', 'like')
                    ->selectRaw('GROUP_CONCAT(profile_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'superlikedyou') {
                $users = DB::table('likes')->where('user_id', $userId)
                    ->where('action', 'superlike')
                    ->selectRaw('GROUP_CONCAT(profile_id order by updated_at desc) as user_ids')
                    ->value('user_ids');
            } elseif ($request->type == 'mutual') {
                $users1     =     DB::table('mutual')
                    ->where('user_id_1', $userId)
                    ->selectRaw('GROUP_CONCAT(user_id_2 order by updated_at desc) as user_ids')
                    ->value('user_ids');
                $users2     =     DB::table('mutual')
                    ->where('user_id_2', $userId)
                    ->selectRaw('GROUP_CONCAT(user_id_1 order by updated_at desc) as user_ids')
                    ->value('user_ids');
                if ($users1 != '') {
                    $users1      =     explode(",", $users1);
                } else {
                    $users1      = array();
                }
                if ($users2 != '') {
                    $users2        =    explode(",", $users2);
                } else {
                    $users2      = array();
                }
                $users        =    array_merge($users1, $users2);
                $users        =    implode(",", $users);
            } elseif ($request->type == 'friend' || $request->type == 'live' && $request->keyword != '') {
                $phoneSq = 'REPLACE(users.phone_number, "-", "")';
                $DB->where(function ($q) use ($phoneSq, $request) {
                    $q->whereRaw("{$phoneSq} LIKE '%{$request->keyword}%'")
                        ->orWhereRaw("full_name LIKE '%{$request->keyword}%'");
                });
            }
            //pr($users);die;
            if (!empty($users)) {
                $users = explode(',', $users);
                $DB->whereIn('users.id', $users);
                $implode        =    implode(',', $users);
                $DB->orderByRaw("FIELD(users.id,$implode)");
            } elseif (empty($users) && $request->type != 'friend' && $request->type != 'live') {
                $DB->whereIn('users.id', []);
            }

            if ($request->type != 'blocked' && $request->type != 'referral') {
                $users11 = $users22 = array();

                $users1 = DB::table('user_blocks')
                    ->where('user_id', $userId)
                    ->selectRaw('GROUP_CONCAT(block_user_id) as user_ids')
                    ->value('user_ids');

                $users2 = DB::table('user_blocks')
                    ->where('block_user_id', $userId)
                    ->selectRaw('GROUP_CONCAT(user_id) as user_ids')
                    ->value('user_ids');

                if (!empty($users1)) {
                    $users11 = explode(',', $users1);
                }
                if (!empty($users2)) {
                    $users22 = explode(',', $users2);
                }
                $users  = array_merge($users11, $users22);
                if (!empty($users)) {
                    $DB->whereNotIn('users.id', $users);
                }
            }


            if ($request->type == 'likedme' || $request->type == 'superlikedme' || $request->type == 'likedyou' || $request->type == 'superlikedyou') { // leave mututal
                $users1     =     DB::table('mutual')
                    ->where('user_id_1', $userId)
                    ->selectRaw('GROUP_CONCAT(user_id_2 order by updated_at desc) as user_ids')
                    ->value('user_ids');
                $users2     =     DB::table('mutual')
                    ->where('user_id_2', $userId)
                    ->selectRaw('GROUP_CONCAT(user_id_1 order by updated_at desc) as user_ids')
                    ->value('user_ids');
                if ($users1 != '') {
                    $users1      =     explode(",", $users1);
                } else {
                    $users1      = array();
                }
                if ($users2 != '') {
                    $users2        =    explode(",", $users2);
                } else {
                    $users2      = array();
                }
                $users        =    array_merge($users1, $users2);
                if (!empty($users)) {
                    $DB->whereNotIn('users.id', $users);
                }
            }





            $DB->where(['users.status' => 1, 'users.role_id' => 1]);
            $DB->where('is_profile_completed', '=', 6);
            $DB->where('users.id', '<>',  JWTAuth::user()->id);

            $DB->select(
                'phone_number',
                'is_verified',
                'users.id',
                'gender',
                'points',
                'full_name',
                'about_me',
                'dob',
                'email',
                'some3',
                'country',
                'height_type',
                'height',
                'interested_in',
                'body_types',
                'partner',
                'sub_fantasy',
                'drinking',
                'looking_for',
                'users.workouts_id',
                'users.interests_id',
                'users.standouts_id',
                'users.country',
                'users.nationality',
                'lifestyle_choices',
                'nationality_with_interest',
                'connect_countrys.name as countryName',
                'connect_countrys.image as countryFlag',
                'connect_countrys.emoji',
                'partner',
                'partner.name as partnerName',
                'sub_fantasy',
                'drinking',
                'fantasy_sub.name as fantasy_sub_name',
                'standouts.name as standoutName',
                'standouts.flag as standoutFlag',
                'users.nationality',
                'nationalities.name as nationalityName',
                'users.nationality_with_interest',
                'ns.name as nationalityWithInterest'
            )
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
                ->selectRaw("{$haversine} AS km")
                ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'users.country')
                ->leftJoin('partner', 'partner.id', '=', 'users.partner')
                ->leftJoin('standouts', 'standouts.id', '=', 'users.standouts_id')
                ->leftJoin('fantasy_sub', 'fantasy_sub.id', '=', 'users.sub_fantasy')
                ->leftJoin('nationalities', 'nationalities.id', '=', 'users.nationality')
                ->leftJoin('nationalities as ns', 'ns.id', '=', 'users.nationality_with_interest');

            if ($request->type == 'live') {
                $DB->leftJoin('rooms as room', 'room.user_id', '=', 'users.id');
                $DB->where('room.total', '>',  0);
                $DB->selectRaw('room.total as totalJoined');
                $DB->selectRaw('room.id as roomId');
            }

            $userData   =   $DB->paginate($this->paginate);


            if ($userData->count() > 0) {

                $this->data->current_page = $userData->currentPage();
                $this->data->last_page = $userData->lastPage();
                $this->data->next_page = ($userData->lastPage() >= ($userData->currentPage() + 1)) ? $userData->currentPage() + 1 : 0;
                $this->data->total = $userData->total();

                foreach ($userData as $value) {
                    $arr['totalJoined']        =     $value->totalJoined;
                    $arr['roomId']               =     $value->roomId;
                    $arr['some3']               =     $value->some3;
                    $arr['user_id']            =     $value->id;
                    $arr['full_name']          =     $value->full_name;
                    $arr['gender']             =     $value->gender == 1 ? 'Male' : 'Female';
                    $arr['interested_in']      =     $value->interested_in == 1 ? 'Male' : 'Female';
                    $arr['about_me']           =     (isset($request->about_me) ? $request->about_me : "");
                    $arr['religionName']       =     $value->religionName;
                    $arr['countryName']        =     $value->countryName;
                    $arr['verified']              =     $value->is_verified;
                    $arr['phone_number']       =     $value->phone_number;
                    $arr['age']                  =     $value->age;
                    $arr['height_type']        =     $value->height_type;
                    $arr['height']             =     $value->height;
                    $arr['partner']            =      $value->partnerName;
                    $arr['partner_id']         =      $value->partner;
                    $arr['fantasy_sub']        =      $value->fantasy_sub_name;
                    $arr['fantasy_sub_id']     =      $value->sub_fantasy;
                    $arr['standoutFlag']     =      ($value->standoutFlag == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "standout" . DIRECTORY_SEPARATOR . 'thumb-' . $value->standoutFlag))) ? url("public/images/no-image.png") : url("public/uploads/standout/thumb-" . $value->standoutFlag);
                    $arr['standoutName']     =      $value->standoutName;
                    //$arr['countryFlag']			= 	($value->countryFlag == '' or !File::exists(public_path("uploads".DIRECTORY_SEPARATOR."flag".DIRECTORY_SEPARATOR.'thumb-'.$value->countryFlag)))? url("public/images/no-image.png"):url("public/uploads/flag/thumb-".$value->countryFlag);

                    $arr['countryFlag']                = $this->countryFlagUrl . $value->countryFlag;
                    $arr['countryEmoji']                = $value->emoji;

                    $arr['nationality_id']        =     $value->nationality;
                    $arr['nationalityName']        =     $value->nationalityName;
                    $arr['nationality_with_interest_id']        =     $value->nationality_with_interest;
                    $arr['nationalityWithInterest']        =     $value->nationalityWithInterest;
                    if (!empty($value->photos)) {
                        for ($i = 0; $i < count($value->photos); $i++) {
                            $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '') ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $value->id . "/" . $value->photos[$i]['image']);
                            $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '') ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $value->id . "/" . $value->photos[$i]['thumb']);
                        }
                    } else {
                        $value->photos         = [];
                    }
                    $arr['allPhotos']            =      $value->photos;

                    $mile                      =     $value->km * 0.621371;
                    $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                    $arr['distance']           =     $distance;
                    $data[]                    =     $arr;
                }
            }
            $this->data->userInfo = $data;
            $this->data->unreadNotificationCount = DB::table('user_notifications')->where(['status' => 0, 'user_id' => $userId])->count();

            $this->msg    = __("messages.success");
            $this->status = 200;
        }
        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }

    public function explore(Request $request)
    {

        \DB::connection()->enableQueryLog();

        $data = $arr = array();
        $validator = Validator::make($request->all(), [
            'latitude'        => 'required',
            'longitude'       => 'required',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {


            $userId = JWTAuth::user()->id;

            Helper2::startStreak(JWTAuth::user()->id);

            $DB =  new User();

            $update = User::Where('id', $userId)->Update(['latitude' => $request->latitude, 'longitude' => $request->longitude]);
            if ($update) {
                JWTAuth::user()->latitude  = $request->latitude;
                JWTAuth::user()->longitude = $request->longitude;
            }

            $haversine = "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
                         * cos(radians(latitude))
                         * cos(radians(longitude)
                         - radians(" . JWTAuth::user()->longitude . "))
                         + sin(radians(" . JWTAuth::user()->latitude . "))
                         * sin(radians(latitude))))";

            $DB = $DB->newQuery();


            $users = DB::table('user_blocks')->where('user_id', $userId)->selectRaw('GROUP_CONCAT(block_user_id) as user_ids')->value('user_ids');
            //$users2 = DB::table('likes')->where('user_id',$userId)->selectRaw('GROUP_CONCAT(profile_id) as user_ids')->value('user_ids');

            $users1 = DB::table('user_blocks')->where('block_user_id', $userId)->selectRaw('GROUP_CONCAT(user_id) as user_ids')->value('user_ids');

            $users2 = DB::table('likes')->where('user_id', $userId)->where(function ($query) {
                $query->where('action', '=', 'like')
                    ->orWhere('action', '=', 'superlike')
                    ->orWhere('action', '=', 'dislike');
            })->selectRaw('GROUP_CONCAT(profile_id) as user_ids')->value('user_ids');


            ###

            $users3     =     DB::table('mutual')->where('user_id_1', $userId)->selectRaw('GROUP_CONCAT(user_id_2 order by updated_at desc) as user_ids')->value('user_ids');
            $users4     =     DB::table('mutual')->where('user_id_2', $userId)->selectRaw('GROUP_CONCAT(user_id_1 order by updated_at desc) as user_ids')->value('user_ids');

            ###

            //print_r($users); echo "<br>";
            //print_r($users2);
            if ($users1 != '') {
                $users = $users . "," . $users1;
            }
            if ($users2 != '') {
                $users = $users . "," . $users2;
            }
            if ($users3 != '') {
                $users = $users . "," . $users3;
            }
            if ($users4 != '') {
                $users = $users . "," . $users4;
            }
            if (!empty($users)) {
                $users = explode(',', $users);
                $DB->whereNotIn('users.id', $users);
            }

            if ($request->country != '') {
                $DB->where('country', $request->country);
            }

            if ($request->body_types != '') {
                $DB->where('body_types', $request->body_types);
            }
            if ($request->lifestyle_choices != '') {
                $DB->where('lifestyle_choices', $request->lifestyle_choices);
            }
            if ($request->drinking != '') {
                $DB->where('drinking', $request->drinking);
            }

            if ($request->some3 != '' && $request->some3 != 0) { // check if some3 filter is on
                /*
                    Partner is Male (id = 1)

                        Need Male (id = 1)

                        Need Female (id = 2)


                    Partner is Female (id = 2)

                        Need Male (id = 3)

                        Need Female (id = 4)


                    There is no partner (id = 3)

                        Need 1 Male + 1 Female  (id = 5)

                        Need 2 Male     (id = 6)

                        Need 2 Female   (id = 7)
                */

                if (
                    $request->sub_fantasy == 1 || $request->sub_fantasy == 3
                    || $request->sub_fantasy == 5 || $request->sub_fantasy == 6
                ) {  // need  Male

                    $DB->where(function ($query) {
                        $query->where('gender', '=', 1)
                            ->orWhere('partner', '=', 1)
                            ->orWhereIn('sub_fantasy', [1, 3, 5, 6]);
                    });
                } elseif (
                    $request->sub_fantasy == 2 || $request->sub_fantasy == 4
                    || $request->sub_fantasy == 5 || $request->sub_fantasy == 7
                ) {  // need  Female

                    $DB->where(function ($query) {
                        $query->where('gender', '=', 2)
                            ->orWhere('partner', '=', 2)
                            ->orWhereIn('sub_fantasy', [2, 4, 5, 7]);
                    });
                }

				$DB->where('some3', 1);

            } elseif ($request->interested_in != '') {
                $DB->where('gender', $request->interested_in);
            }

            if ($request->age != '') {
                $ageSq = 'TIMESTAMPDIFF(YEAR,dob,CURDATE())';
                $age = explode('-', $request->age);
                $DB->whereRaw("{$ageSq} >= ? ", $age[0]);
                $DB->whereRaw("{$ageSq} <= ? ", end($age));
            }

            if ($request->distance != '') {
                $distance = explode('-', $request->distance);
                $DB->whereRaw("{$haversine} >= ? ", ($distance[0] / 0.621371));
                $DB->whereRaw("{$haversine} <= ? ", ($distance[1] / 0.621371));
            }

            $userData = $DB->where(['users.status' => 1, 'users.role_id' => 1])->with('photos')
                ->where('users.id', '!=', $userId)
                ->where('is_profile_completed', '=', 6)
                ->select(
                    'is_verified',
                    'users.id',
                    'gender',
                    'full_name',
                    'about_me',
                    'dob',
                    'email',
                    'some3',
                    'height_type',
                    'height',
                    'interested_in',
                    'partner',
                    'partner.name as partnerName',
                    'sub_fantasy',
                    'fantasy_sub.name as fantasy_sub_name',
                    'users.workouts_id',
                    'users.interests_id',
                    'users.standouts_id',
                    'users.country',
                    'connect_countrys.name as countryName',
                    'connect_countrys.image as countryFlag',
                    'connect_countrys.emoji',
                    'users.nationality',
                    'nationalities.name as nationalityName',
                    'users.nationality_with_interest',
                    'ns.name as nationalityWithInterest'
                )
                ->selectRaw("{$haversine} AS km")
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
                ->leftJoin('partner', 'partner.id', '=', 'users.partner')
                ->leftJoin('fantasy_sub', 'fantasy_sub.id', '=', 'users.sub_fantasy')
                ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'users.country')
                ->leftJoin('nationalities', 'nationalities.id', '=', 'users.nationality')
                ->leftJoin('nationalities as ns', 'ns.id', '=', 'users.nationality_with_interest')

                ->paginate($this->paginate);


            //$queries = \DB::getQueryLog();
            //pr($queries);die;
            if ($userData->count() > 0) {


                $likes = DB::table('likes')->select('action', 'profile_id')->where('user_id', '=', $userId)->pluck('action', 'profile_id')->toArray();
                $standouts = DB::table('standouts')->select('id', 'name', 'flag')->get()->toArray();
                if (!empty($standouts)) {
                    foreach ($standouts as $row) {
                        $standoutsx[$row->id] = $row;
                    }
                }
                $this->data->current_page = $userData->currentPage();
                $this->data->last_page = $userData->lastPage();
                $this->data->next_page = ($userData->lastPage() >= ($userData->currentPage() + 1)) ? $userData->currentPage() + 1 : 0;
                $this->data->total = $userData->total();

                foreach ($userData as $key => $value) {

                    // step 01 data
                    $arr['likeStatus']           =     '';
                    if (isset($likes[$value->id])) {
                        $arr['likeStatus']           =     $likes[$value->id];
                    }
                    $arr['verified']           =     $value->is_verified;
                    $arr['user_id']            =     $value->id;
                    $arr['full_name']          =     $value->full_name;
                    $arr['dob']                =     $value->dob;
                    $arr['age']                =     $value->age;
                    $arr['gender']             =     $value->gender == 1 ? 'Male' : 'Female';
                    $arr['gender_id']          =     $value->gender;
                    $arr['interested_in']      =     $value->interested_in == 1 ? 'Male' : 'Female';
                    $arr['interested_in_id']   =     $value->interested_in;
                    $arr['some3']               =     $value->some3;
                    $arr['partner']            =      $value->partnerName;
                    $arr['partner_id']         =      $value->partner;
                    $arr['fantasy_sub']        =      $value->fantasy_sub_name;
                    $arr['fantasy_sub_id']     =      $value->sub_fantasy;
                    $arr['height_type']        =     $value->height_type;
                    $arr['height']             =     $value->height;
                    $arr['about_me']           =     (isset($request->about_me) ? $request->about_me : "");

                    // step 02 data
                    $standoutsE                =    [];
                    // step 04 data

                    if (!empty($value->standouts_id)) {
                        $standouts        =    explode(",", $value->standouts_id);
                        //pr($standouts);die;
                        foreach ($standouts as $standout) {
                            $tempStandOut        =    clone $standoutsx[$standout];
                            $tempStandOut->flag    =    ($standoutsx[$standout]->flag == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "standout" . DIRECTORY_SEPARATOR . "thumb-" . $standoutsx[$standout]->flag))) ? url("public/images/no-image.png") : url("/public/uploads/standout/thumb-" . $standoutsx[$standout]->flag);

                            $standoutsE[]  = $tempStandOut;
                            //echo $standoutsx[$standout]->flag;die;
                        }
                    }

                    $arr['standouts']    =     $standoutsE;


                    $arr['country_id']            =     $value->country;
                    $arr['countryName']            =     $value->countryName;
                    //$arr['countryFlag']			= 	($value->countryFlag == '')? url("public/images/no-image.png"):url("public/uploads/flag/thumb-".$value->countryFlag);
                    $arr['countryFlag']                = $this->countryFlagUrl . $value->countryFlag;
                    $arr['countryEmoji']                = $value->emoji;
                    $arr['nationality_id']        =     $value->nationality;
                    $arr['nationalityName']        =     $value->nationalityName;
                    $arr['nationality_with_interest_id']        =     $value->nationality_with_interest;
                    $arr['nationalityWithInterest']        =     $value->nationalityWithInterest;


                    // step 06 data

                    if (!empty($value->photos)) {
                        for ($i = 0; $i < count($value->photos); $i++) {
                            $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $value->id . DIRECTORY_SEPARATOR . $value->photos[$i]['image']))) ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $value->id . "/" . $value->photos[$i]['image']);
                            $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $value->id . DIRECTORY_SEPARATOR . $value->photos[$i]['thumb']))) ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $value->id . "/" . $value->photos[$i]['thumb']);
                        }
                    }

                    $arr['allPhotos']            =      $value->photos;
                    // Other
                    $mile                      = $value->km * 0.621371;
                    $distance                  = ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                    $arr['distance']           = $distance;
                    $arr['distance_km']        = $value->km;
                    $data[]                    = $arr;
                }
            }
            $this->data->userInfo = $data;
            $this->data->unreadNotificationCount = DB::table('user_notifications')->where(['status' => 0, 'user_id' => $userId])->count();
            $this->msg    = __("messages.success");
            $this->status = 200;
        }
        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }

    public function isViewed(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'viewed_user_id' => 'required'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            $userId = JWTAuth::user()->id;
            $count = DB::table('user_viewed')->where(['user_id' => $userId, 'viewed_user_id' => $request->viewed_user_id])->count();
            if ($count == 0) {
                DB::table('user_viewed')->insert(['user_id' => $userId, 'viewed_user_id' => $request->viewed_user_id]);
            }

            $this->msg = __('messages.success');
            $this->status = 200;
        }
        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }


    public function isBlock(Request $request)
    {
        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'block_user_id' => ['required', 'exists:users,id', new ActiveUser]
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {

            if ($request->action == 'block') {
                $count             =     DB::table('user_blocks')
                    ->where(['user_id' => $user_id, 'block_user_id' => $request->block_user_id])
                    ->count();
                if ($count == 1) {
                    $this->msg = __("User is already blocked.");
                    $this->status = 201;
                } else {
                    DB::table('user_blocks')->insert(['user_id' => $user_id, 'block_user_id' => $request->block_user_id]);
                    $this->msg = __("User blocked successfully.");
                    $this->status = 200;
                }
            } else {
                DB::table('user_blocks')->where('user_id', $user_id)
                    ->where('block_user_id', $request->block_user_id)->delete();
                $this->msg = __("User un-blocked successfully.");
                $this->status = 200;
            }
        }

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => []
        ]);
    }
    public function viewUserProfile(Request $request)
    {
        \DB::connection()->enableQueryLog();
        $validator = Validator::make($request->all(), [
            'user_id'      => 'required'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            if (empty(JWTAuth::user()->latitude)) {
                JWTAuth::user()->latitude = 0;
            }
            if (empty(JWTAuth::user()->longitude)) {
                JWTAuth::user()->longitude = 0;
            }
            $haversine = "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
                         * cos(radians(latitude))
                         * cos(radians(longitude)
                         - radians(" . JWTAuth::user()->longitude . "))
                         + sin(radians(" . JWTAuth::user()->latitude . "))
                         * sin(radians(latitude))))";

            $userId = JWTAuth::user()->id;



            // update view profile count
            if ($userId != $request->user_id) {

                $count             =     DB::table('user_viewed')->where(['user_id' => $userId, 'viewed_user_id' => $request->user_id])->count();
                if ($count == 0) {
                    DB::table('user_viewed')->insert(['user_id' => $userId, 'viewed_user_id' => $request->user_id]);

                    // sendNotification

                    $userDetails = User::where('id', $userId)->first();
                    $profileData = User::where('id', $request->user_id)->first();

                    $notification_data = ["user_id" => $profileData->id, "type" => "ProfileViewed", "title" => "Your profile have a new view.", "description" => $userDetails->full_name . " viewed your profile.", "link_id" => $userDetails['id']];
                    Helper2::sendPushNotification($profileData, $notification_data);

                    $rewardCount = DB::table('points')->where(['action' => 'ProfileViewReward', 'user_id' => $userId])->count();

                    if ($rewardCount  == 0) {


                        // \DB::connection()->enableQueryLog();
                        $viewCount = DB::table('user_viewed')->where(['user_id' => $userId])->whereRaw('DATE_FORMAT(`created_at`,"%Y-%m-%d") >= "' . date("Y-m-d", strtotime("-7 days")) . '" AND DATE_FORMAT(`created_at`,"%Y-%m-%d") <= "' . date("Y-m-d") . '"')->count();
                        //pr(\DB::connection()->getQueryLog());die;
                        if ($viewCount == Config::get('constants.PROFILE_VIEW_THRESHOLD_FOR_REWARD')) {
                            doWalletTransaction(
                                $userId,
                                Config::get('constants.PROFILE_VIEW_NO_FOR_REWARD'),
                                'CREDIT',
                                'ProfileViewReward',
                                0
                            );
                            $receiverDetails         =     User::where('id', $userId)->first();
                            $notification_data = [
                                'user_id' => $receiverDetails->id, 'title' => 'You received new reward.',
                                'description' => "Congratulations! You've earned coins for actively engaging with the app by viewing profiles of " . Config::get('constants.PROFILE_VIEW_THRESHOLD_FOR_REWARD') . " different users in a single week.",
                                'type' => 'ProfileViewReward', 'link_id' => 0
                            ];
                            Helper2::sendPushNotification($receiverDetails, $notification_data);
                        }
                    }
                } else if ($count > 0) {
                    UserViewed::where(['user_id' => $userId, 'viewed_user_id' => $request->user_id])->increment('count', 1);
                }
            }


            ///$value = User::where('users.id',$request->user_id)->with('likes') // superlike cr
            $value = User::where('users.id', $request->user_id)
                ->select(
                    'users.email',
                    'users.phone_number',
                    'users.id',
                    'gender',
                    'points',
                    'full_name',
                    'about_me',
                    'dob',
                    'notification_status',
                    'email',
                    'is_verified',
                    'some3',
                    'country',
                    'height_type',
                    'height',
                    'interested_in',
                    'body_types',
                    'body_types.name as bodyTypeName',
                    'religions',
                    'religions.name as religionName',
                    'partner',
                    'partner.name as partnerName',
                    'sub_fantasy',
                    'drinking',
                    'fantasy_sub.name as fantasy_sub_name',
                    'looking_for',
                    'looking_for.name as lookingForName',
                    'lifestyle_choices',
                    'lifestyle_choices.name as lifeStyleChoice',
                    'drinking.name as drinkingName',
                    'users.workouts_id',
                    'users.interests_id',
                    'users.standouts_id',
                    'users.country',
                    'users.status as user_status',
                    'connect_countrys.name as countryName',
                    'connect_countrys.image as countryFlag',
                    'connect_countrys.emoji',
                    'users.nationality',
                    'nationalities.name as nationalityName',
                    'users.nationality_with_interest',
                    'ns.name as nationalityWithInterest',
                    'referral_code'
                )
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
                ->selectRaw("{$haversine} AS km")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'like') as `likes_count`")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'dislike') as `dislike_count`")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'superlike') as `superlike_count`")
                ->leftJoin('partner', 'partner.id', '=', 'users.partner')
                ->leftJoin('fantasy_sub', 'fantasy_sub.id', '=', 'users.sub_fantasy')
                ->leftJoin('body_types', 'body_types.id', '=', 'users.body_types')
                ->leftJoin('religions', 'religions.id', '=', 'users.religions')
                ->leftJoin('looking_for', 'looking_for.id', '=', 'users.looking_for')
                ->leftJoin('lifestyle_choices', 'lifestyle_choices.id', '=', 'users.lifestyle_choices')
                ->leftJoin('drinking', 'drinking.id', '=', 'users.drinking')
                ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'users.country')
                ->leftJoin('nationalities', 'nationalities.id', '=', 'users.nationality')
                ->leftJoin('nationalities as ns', 'ns.id', '=', 'users.nationality_with_interest')
                ->first();

            if ($value) {

                //DB::table('likes')->select('action', 'profile_id')->where('user_id','=',$userId)->where('profile_id','=',$request->user_id)->pluck('action', 'profile_id')->toArray();
                $workouts = DB::table('workouts')->select('id', 'name')->get()->toArray();
                $interests = DB::table('interests')->select('id', 'name', 'image')->get()->toArray();
                $standouts = DB::table('standouts')->select('id', 'name', 'flag')->get()->toArray();
                $workoutsx  = $interestsx = $standoutsx = array();
                if (!empty($workouts)) {
                    foreach ($workouts as $row) {
                        $workoutsx[$row->id] = $row;
                    }
                }
                if (!empty($interests)) {
                    foreach ($interests as $row) {
                        $interestsx[$row->id] = $row;
                    }
                }
                if (!empty($standouts)) {
                    foreach ($standouts as $row) {
                        $standoutsx[$row->id] = $row;
                    }
                }

                $muttualCount             =     DB::table('mutual')
                    ->where(function ($q) use ($userId, $request) {
                        $q->whereRaw("user_id_1 = '{$userId}'")->orWhereRaw("user_id_2 = '{$userId}'");
                    })->count();

                $arr['mutualCount']       =     $muttualCount;
                $arr['notification_status']       =     $value->notification_status;
                $arr['user_id']            =     $value->id;
                $arr['full_name']          =     $value->full_name;
                $arr['email']                =     $value->email;
                $arr['phone_number']       =     $value->phone_number;
                $arr['dob']                =     $value->dob;
                $arr['age']                =     $value->age;
                $arr['gender']             =     $value->gender == 1 ? 'Male' : 'Female';
                $arr['gender_id']          =     $value->gender;
                $arr['interested_in']      =     $value->interested_in == 1 ? 'Male' : 'Female';
                $arr['interested_in_id']   =     $value->interested_in;
                $arr['some3']               =     $value->some3;
                $arr['verified']           =     $value->is_verified;
                $arr['partner']            =      $value->partnerName;
                $arr['partner_id']         =      $value->partner;
                $arr['fantasy_sub']        =      $value->fantasy_sub_name;
                $arr['fantasy_sub_id']     =      $value->sub_fantasy;
                $arr['height_type']        =     $value->height_type;
                $arr['height']             =     $value->height;
                $arr['bodyTypeName']       =     $value->bodyTypeName;
                $arr['body_types_id']      =     $value->body_types;
                $arr['about_me']           =     $value->about_me;
                $arr['points']                =     $value->points;
                $arr['referral_code']                =     $value->referral_code;
                $arr['user_status']                =     $value->user_status;


                // step 02 data

                $arr['religionName']       =     $value->religionName;
                $arr['religions_id']       =     $value->religions;
                $arr['lookingForName']     =     $value->lookingForName;
                $arr['looking_for_id']     =     $value->looking_for;
                $arr['lifeStyleChoiceName'] =     $value->lifeStyleChoice;
                $arr['lifeStyle_choice_id'] =     $value->lifestyle_choices;
                $arr['drinkingName']        =     $value->drinkingName;
                $arr['drinking_name_id']    =     $value->drinking;

                $workoutsE    = $interestsE = $standoutsE                =    [];

                if (!empty($value->workouts_id)) {
                    $works        =    explode(",", $value->workouts_id);
                    foreach ($works as $work) {
                        if (isset($workoutsx[$work])) {
                            $workoutsE[]  = $workoutsx[$work];
                        }
                    }
                }
                $arr['workouts']    =     $workoutsE;

                // step 03 data

                if (!empty($value->interests_id)) {
                    $interests        =    explode(",", $value->interests_id);
                    foreach ($interests as $interest) {
                        if (isset($interestsx[$interest])) {
                            $interestsx[$interest]->image    =    ($interestsx[$interest]->image == '') ? url("public/images/user-dummy.png") : url("public/uploads/interests/" . $interestsx[$interest]->image);
                            $interestsE[]  = $interestsx[$interest];
                        }
                    }
                }
                $arr['interests']    =     $interestsE;

                // step 04 data

                if (!empty($value->standouts_id)) {
                    $standouts        =    explode(",", $value->standouts_id);
                    foreach ($standouts as $standout) {
                        if (isset($standoutsx[$standout])) {
                            $tempStandOut        =    clone $standoutsx[$standout];
                            $tempStandOut->flag    =    ($standoutsx[$standout]->flag == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "standout" . DIRECTORY_SEPARATOR . "thumb-" . $standoutsx[$standout]->flag))) ? url("public/images/no-image.png") : url("/public/uploads/standout/thumb-" . $standoutsx[$standout]->flag);
                            $standoutsE[]  = $tempStandOut;
                        }
                    }
                }
                $arr['standouts']    =     $standoutsE;

                // step 05 data

                $arr['country_id']            =     $value->country;
                $arr['countryName']            =     $value->countryName;
                //$arr['countryFlag']			= 	($value->countryFlag == '')? url("public/images/no-image.png"):url("public/uploads/flag/thumb-".$value->countryFlag);
                $arr['countryFlag']                = $this->countryFlagUrl . $value->countryFlag;
                $arr['countryEmoji']                = $value->emoji;
                $arr['nationality_id']        =     $value->nationality;
                $arr['nationalityName']        =     $value->nationalityName;
                $arr['nationality_with_interest_id']        =     $value->nationality_with_interest;
                $arr['nationalityWithInterest']        =     $value->nationalityWithInterest;


                // step 06 data

                if (!empty($value->photos)) {
                    for ($i = 0; $i < count($value->photos); $i++) {

                        $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $request->user_id . DIRECTORY_SEPARATOR . $value->photos[$i]['image']))) ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $request->user_id . "/" . $value->photos[$i]['image']);

                        $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $request->user_id . DIRECTORY_SEPARATOR . $value->photos[$i]['thumb']))) ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $request->user_id . "/" . $value->photos[$i]['thumb']);
                    }
                }
                $arr['allPhotos']            =      $value->photos;



                // Other

                $mile                      =     $value->km * 0.621371;
                $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';

                $arr['likes_count']        =     $value->likes_count;
                $arr['dislike_count']      =     $value->dislike_count;
                $arr['superlike_count']        =     $value->superlike_count;

                $arr['distance']           =     $distance;

                $likeStatus                   =     DB::table('likes')->where(['user_id' => $userId, 'profile_id' => $request->user_id])->first();
                $arr['likeStatus']         =    '';
                if (!empty($likeStatus)) {
                    $arr['likeStatus']     =     $likeStatus->action;
                }

                //



                $DB             =          new UserGift();
                $DB             =         $DB->newQuery();
                $coinData         =         $DB->select('user_gifts.*', 'gift_managers.gift_image', 'sender.full_name as senderName', 'sender.latitude', 'sender.longitude', 'sender.is_verified', 'sender.id as senderId', 'religions.name as religionName', 'connect_countrys.name as countryName', 'connect_countrys.image as countryFlag', 'connect_countrys.emoji')
                    ->selectRaw("{$haversine} AS km")
                    ->selectRaw("TIMESTAMPDIFF(YEAR,sender.dob,CURDATE()) AS age")
                    ->leftJoin('gift_managers', 'gift_managers.id', '=', 'user_gifts.gift_id')
                    ->leftJoin('users as sender', 'sender.id', '=', 'user_gifts.user_id')
                    ->leftJoin('religions', 'religions.id', '=', 'sender.religions')
                    ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'sender.country')
                    ->where(['receiver_id' => $request->user_id])
                    ->orderBy('name', 'asc')->paginate($this->paginate);


                $userIds                         =        [];
                if ($coinData->count() > 0) {
                    foreach ($coinData as $row) {
                        $userIds[]        =    $row['user_id'];
                    }
                    $userIds    =    array_unique($userIds);
                }

                $allPhotos  = DB::table('user_photos')->where('is_primary', 1)->whereIn('user_id', $userIds)->select('user_id', 'thumb')->get()->toArray();
                $allPhotosReArrange = [];
                foreach ($allPhotos as $photoRow) {
                    $allPhotosReArrange[$photoRow->user_id] = $photoRow->thumb;
                }

                if ($coinData->count() > 0) {
                    foreach ($coinData as $row) {
                        //$row->gift_image = ($row['gift_image'] == '')? url("public/images/no-image.png"):url("public/uploads/giftmanager/thumb-".$row['gift_image']);

                        $row['gift_image']   = ($row['gift_image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "giftmanager" . DIRECTORY_SEPARATOR . "thumb-" . $row['gift_image']))) ? url("public/images/no-image.png") : url("public/uploads/giftmanager/thumb-" . $row['gift_image']);

                        //$row['countryFlag']		   = 	($row->countryFlag == '' or !File::exists(public_path("uploads".DIRECTORY_SEPARATOR."flag".DIRECTORY_SEPARATOR.'thumb-'.$row->countryFlag)))? url("public/images/no-image.png"):url("public/uploads/flag/thumb-".$row->countryFlag);
                        $row['countryFlag']                = $this->countryFlagUrl . $row->countryFlag;
                        $row['countryEmoji']                = $row->emoji;
                        $mile                      =     $row->km * 0.621371;
                        $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                        $row['distance']           =     $distance;
                        if (isset($allPhotosReArrange[$row->senderId])) {
                            $row->senderThumb =  ($allPhotosReArrange[$row->senderId] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $row->senderId . DIRECTORY_SEPARATOR . $allPhotosReArrange[$row->senderId]))) ? url("public/images/user-dummy.png") : url("public/uploads/users/" . $row->senderId . "/" . $allPhotosReArrange[$row->senderId]);
                        } else {
                            $row->senderThumb =  url("public/images/user-dummy.png");
                        }
                        $arr['gifts'][]           =        $row;
                    }
                }




                //

                $this->data->userInfo = $arr;

                $this->msg    = __("messages.success");
                $this->status = 200;
            }
        }

        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }


    public function viewUserProfileDay(Request $request)
    {
        \DB::connection()->enableQueryLog();
        $validator = Validator::make($request->all(), [
            'user_id'      => 'required'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            if (empty(JWTAuth::user()->latitude)) {
                JWTAuth::user()->latitude = 0;
            }
            if (empty(JWTAuth::user()->longitude)) {
                JWTAuth::user()->longitude = 0;
            }
            $haversine = "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
                         * cos(radians(latitude))
                         * cos(radians(longitude)
                         - radians(" . JWTAuth::user()->longitude . "))
                         + sin(radians(" . JWTAuth::user()->latitude . "))
                         * sin(radians(latitude))))";

            $userId = JWTAuth::user()->id;


                    $date = Carbon::now()->toDateString();
                    $count = DB::table('user_viewed')
                        ->where('user_id', $userId)
                        ->whereDate('created_at', $date)
                        ->count();

                    if ($count < Config::get('constants.FREE_SUBSCRIPTION_PROFILE_VIEW')) {

                        $viewCountLimit=true;
                    } else {
                        $viewCountLimit=false;
                    }



                $this->msg    = __("messages.success");
                $this->status = 200;

        }

        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'viewCountLimit'   => $viewCountLimit,
            'count'   => $count
        ]);
    }




    public function buyPlan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required',
            'transaction_id'       => 'required'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg    = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            $this->msg    = __('messages.success');
            $this->status = 200;
            try {

                $userId              =     JWTAuth::user()->id;
                $userDetails         =     User::where('id', $userId)->first();
                $transactionDetails =     DB::table('user_subscriptions')->where(['user_id' => $userId, 'transaction_id' => $request->transaction_id])->first();
                $planDetails           =     DB::table('subscription_plans')->where('id', $request->plan_id)->first();
                if ($request->transaction_id == 0) { //echo 123;die;
                    // send transaction id 0 for failed transaction
                    $notification_data = ["user_id" => $userId, "type" => "SubscriptionPurchased", "title" => "Subscription purchase failed.", "description" => "Subscription Plan '" . $planDetails->plan_name . "' purchase failed.", "link_id" => $request->plan_id];

                    Helper2::sendPushNotification($userDetails, $notification_data);
                } else {
                    if (empty($transactionDetails)) {
                        $expire_date         =     date('Y-m-d', strtotime("+ " . $planDetails->validity . "days"));
                        DB::table('user_subscriptions')->insert(['user_id' => $userId, 'plan_name' => $planDetails->plan_name, 'price' => $planDetails->price, 'validity' => $planDetails->validity, 'transaction_id' => $request->transaction_id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'), 'expiry' => $expire_date]);

                        User::where('id', $userId)->update(['is_verified' => 1, 'subscription_plan' => $planDetails->id, 'subscription_plan_name' => $planDetails->plan_name, 'subscription_plan_desc' => $planDetails->description, 'expire_date' => $expire_date, 'expiry_notification' => 0]);

                        $notification_data = ["user_id" => $userId, "type" => "SubscriptionPurchased", "title" => "Subscription purchased successfully.", "description" => "Subscription Plan '" . $planDetails->plan_name . "' purchased successfully.", "link_id" => $request->plan_id];

                        Helper2::sendPushNotification($userDetails, $notification_data);


                        $adminDetails         =     User::where('id', 1)->first();
                        $notification_data = ["user_id" => $adminDetails->id, "type" => "AdminNotification", "title" => "Subscription Plan Purchased.", "description" => $userDetails->full_name . " purchased " . $planDetails->plan_name . " subscription plan."];

                        Helper2::sendPushNotification($adminDetails, $notification_data);

                        //
                        if (JWTAuth::user()->parent_id != '') {
                            $rewardCount = DB::table('points')->where(['action' => 'SubscriptionReward', 'user_id' => JWTAuth::user()->parent_id, 'child_id' => JWTAuth::user()->id])->count();
                            if ($rewardCount  == 0) {
                                $settings                     =   getSetting("Free Coins For Refer Friends");
                                $pointId = doWalletTransaction(
                                    JWTAuth::user()->parent_id,
                                    $settings->value,
                                    'CREDIT',
                                    'SubscriptionReward',
                                    0
                                );
                                DB::table('points')
                                    ->where(['id' => $pointId])
                                    ->update(['child_id' => JWTAuth::user()->id]);

                                $receiverDetails         =     User::where('id', JWTAuth::user()->parent_id)->first();
                                $notification_data = [
                                    'user_id' => $receiverDetails->id, 'title' => 'You received new reward.',
                                    'description' => "Congratulations! You've earned " . $settings->value . " coins for referring a friend who registered and purchased a subscription through your referral.",
                                    'type' => 'SubscriptionReward', 'link_id' => JWTAuth::user()->id
                                ];
                                Helper2::sendPushNotification($receiverDetails, $notification_data);
                            }
                        }


                        //

                    } else {
                        $this->msg    = "Transaction already exists.";
                        $this->status = 201;
                    }
                }
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
            }
        }

        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }


    public function notificationList(Request $request)
    {

        $userId     =         JWTAuth::user()->id;
        $DB         =          new UserNotification();
        $DB         =         $DB->newQuery();
        $data        =        $DB->where('user_id', $userId)->orderBy('id', 'desc')->paginate($this->paginate);

        $allIds        =        [];
        $this->data->current_page = $data->currentPage();
        $this->data->last_page = $data->lastPage();
        $this->data->next_page = ($data->lastPage() >= ($data->currentPage() + 1)) ? $data->currentPage() + 1 : 0;
        $this->data->total = $data->total();

        if (!empty($data)) {
            foreach ($data as $row) {
                $allIds[]  = $row->id;
                $this->data->data[] = $row;
            }
        }




        DB::table('user_notifications')
            ->whereIn('id', $allIds)->update(['status' => 1]);

        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => $this->data
        ]);
    }
    public function updateNotificationSetting(Request $request)
    {

        $userId     =         JWTAuth::user()->id;

        DB::table('users')
            ->where('id', $userId)->update(['notification_status' => $request->flag]);
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => []
        ]);
    }
    public function deleteNotification(Request $request)
    {

        $userId     =         JWTAuth::user()->id;
        DB::table('user_notifications')
            ->where('user_id', $userId)->where('id', $request->id)->delete();
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => []
        ]);
    }
    public function subscription()
    {
        $data = DB::table('subscription_plans')
            ->select('*')
            ->where('status', 1)
            ->get()->toArray();

        foreach ($data as $val) {
            $val->is_selected = (JWTAuth::user()->subscription_plan == $val->id) ? 1 : 0;
        }
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => $data
        ]);
    }

    public function getStreakData()
    {

        $userId             =   JWTAuth::user()->id;
        $userStreak         =   UserStreak::where('user_id', $userId)->where('status', 1)->first();

		if(isset($_GET['LastUpdatedDate']) && !empty($_GET['LastUpdatedDate']) && $_GET['LastUpdatedDate'] != null){
			$dt  = $_GET['LastUpdatedDate']; // this is for testing mode only
		}else{
			$dt  = date("Y-m-d");
		}
		//$dt  				= 	"2024-07-18";
		$currentDate        =   date_create($dt);

        if (empty($userStreak)) {

			$userStreak         =   UserStreak::where('user_id', $userId)->where('status', 0)->first();


			$previousDate       =   date_create($userStreak->last_streak_ended);


			$daysDifference2     =   date_diff($currentDate, $previousDate);
            $daysDifference2     =   (int)$daysDifference2->format("%a");

			if($daysDifference2 >= 1){
				$userStreak->canStartNew  = 1;
				$this->msg = "You don't have any active streak, please start new one.";
			}else{
				$userStreak->canStartNew  = 0;
				$this->msg = "You don't have any active streak, please start new one by tomorrow.";
			}
            $this->status = 201;
			 return response()->json([
				'msg'    => $this->msg,
				'status' => $this->status,
				'data'   => $userStreak
			]);
        } else {


            $previousDate       =   date_create($userStreak->started_at);
            $daysDifference     =   date_diff($currentDate, $previousDate);
            $daysDifference     =   (int)$daysDifference->format("%a");
            $daysDifference += 1;
            $userStreak->noOfStreakCanCollect   =   $daysDifference;




            $this->msg = "";
            $this->status = 200;
            if ($daysDifference >= 7 && $userStreak->status) {
                $this->msg = "You have completed streak successfully. Please collect your rewards";
            }
        }
        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $userStreak
        ]);
    }
    public function collectStreakAward(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'day'       => 'required'
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
            return response()->json([
                'msg'    => $this->msg,
                'status' => $this->status,
                'data'   => []
            ]);
        }
        $userId     =   JWTAuth::user()->id;
        $userStreak = UserStreak::where('user_id', $userId)->where('status', 1)->first();





        if (empty($userStreak)) {
            $this->msg = "You don't have any active streak";
            $this->status = 201;
        } elseif ($userStreak->{"day" . $request->day} == 1) {
            $this->msg = "You already collected award for this day.";
            $this->status = 201;
        } else {
            $userStreak->{"day" . $request->day} = 1;
            $userStreak->save();
			if($request->day == '07'){
				$coins  = 2;
			}else{
				$coins  = 1;
			}
            doWalletTransaction(
                $userId,
                $coins,
                'CREDIT',
                'StreakReward',
                0
            );

            $receiverDetails         =     User::where('id', $userId)->first();
            $notification_data = [
                'user_id' => $receiverDetails->id, 'title' => 'You received new streak reward.',
                'description' => "You have received " . $coins . " coins as streak reward.",
                'type' => 'StreakReward', 'link_id' => 0
            ];
            Helper2::sendPushNotification($receiverDetails, $notification_data);

            $this->msg = __("Streak reward collected successfully.");
            $this->status = 200;
            $this->data = clone $userStreak;

            // if all day are 1 means streak is completed and we can deactivate it.

			if(isset($_GET['LastUpdatedDate']) && !empty($_GET['LastUpdatedDate']) && $_GET['LastUpdatedDate'] != null){
				$dt  = $_GET['LastUpdatedDate']; // this is for testing mode only
			}else{
				$dt  = date("Y-m-d");
			}

            if (
                $userStreak->day01 == 1 && $userStreak->day02 == 1 && $userStreak->day03 == 1
                && $userStreak->day04 == 1 && $userStreak->day05 == 1 && $userStreak->day06 == 1
                && $userStreak->day07 == 1
            ) {
                // if all day are 1 means all rewards collected and we can deactivate it.
               // $userStreak->day01 = $userStreak->day02 = $userStreak->day03 = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
                $userStreak->status    =   0;
                $userStreak->last_updated_at    =    null;
                $userStreak->started_at         =   null;
                $userStreak->notification         =   0;
				$userStreak->point_earned         =   0;
				$userStreak->last_streak_ended         =  $dt;
                $userStreak->save();
            }
        }
        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }
    public function startNewStreak()
    {
        $userId     =   JWTAuth::user()->id;
        $userStreak = UserStreak::where('user_id', $userId)->first();
        if ($userStreak->status == 1) {
            $this->msg = __("You have to wait till existing streak ends.");
            $this->status = 201;
        } else {
            Helper2::startStreak($userId, true);
            $this->msg = __("New Streak started successfully.");
            $this->status = 200;
        }
        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }
    public function getRewards()
    {
        $userId         =       JWTAuth::user()->id;
        $referralData    =       Point::selectRaw('COUNT(*) AS totalReferral, SUM(points) AS totalEarnedCoins')
            ->where('user_id', $userId)
            ->where('action', "SubscriptionReward")->groupBy('action')->first();
        $DB             =          new Point();
        $DB             =         $DB->newQuery();
        $data             =         $DB->where(['user_id' => $userId])
            //->where(['user_id'=>$userId])
            ->whereIn('action', ['ProfileLikedReward', 'ProfileViewReward', 'MutualMatchReward'])
            ->orderBy('id', 'desc')->paginate($this->paginate);
        $this->data->current_page         =         $data->currentPage();
        $this->data->last_page              =         $data->lastPage();
        $this->data->next_page              =         ($data->lastPage() >= ($data->currentPage() + 1)) ? $data->currentPage() + 1 : 0;
        $this->data->total                  =         $data->total();
        $this->data->data                  =         $data->items();
        $this->data->referralData        =      $referralData;
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => $this->data
        ]);
    }

    public function sendGift(Request $request)
    {


        $validator = Validator::make($request->all(), [
            'gift_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    $gift = GiftManager::find($value);
                    if ($gift->status === 0) {
                        $fail('The selected gift is inactive.');
                    }
                },
            ],
            'receiver_id'        => ['required', 'exists:users,id', new ActiveUser],

        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
            return response()->json([
                'msg'    => $this->msg,
                'status' => $this->status,
                'data'   => $this->data
            ]);
        }



        $userId         =         JWTAuth::user()->id;

        $DB             =         new User();
        $userData        =         $DB->WHERE('id', $userId)->first();

        $DB             =         new GiftManager();
        $giftData        =         $DB->WHERE('id', $request->gift_id)->first();


        // if gift is paid
        if ($userData->points < $giftData->total_price_in_coin && $giftData->gift_type == 1) {
            return response()->json([
                'msg'    => __('Insufficient Coin Balance.'),
                'status' => 201,
                'data' => $this->data
            ]);
        }

        $DB         =     new UserGift();
        $id            =     $DB->insertGetId([
            'user_id'        => $userId,
            'receiver_id'    => $request->receiver_id,
            'gift_id'        => $request->gift_id,
            'name'              => $giftData->gift_name,
            'price_coin'      => ($giftData->gift_type == 0) ? 0 : $giftData->total_price_in_coin,
            'description'      => $giftData->description,
            'message'          => $request->message
        ]);

        if ($id) {

            doWalletTransaction($userId, ($giftData->gift_type == 0) ? 0 : $giftData->total_price_in_coin, 'DEBIT', 'GIFT SENT', null);
            $receiverDetails     =     User::where('id', $request->receiver_id)->first();
            $notification_data     = ["user_id" => $receiverDetails->id, "type" => "GiftReceived", "title" => "You have received new gift.", "description" => $userData->full_name . " sent you a gift '" . $giftData['gift_name'] . "'.", "link_id" => $userData['id']];
            Helper2::sendPushNotification($receiverDetails, $notification_data);
        }
        $this->data         =     User::where('id', $userId)->first();
        return response()->json([
            'msg'    => __('Gift sent successfully.'),
            'status' => 200,
            'data'   => $this->data
        ]);
    }



    public function clearNotification()
    {
        DB::table('user_notification')
            ->where('to_id', JWTAuth::user()->id)
            ->delete();

        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => $this->data
        ]);
    }


    public function deleteUser(Request $request)
    {
        $userId = JWTAuth::user()->id;
        $this->msg    = 'Something went wrong!!';
        $this->status    = 201;
        /*Max 10MB*/
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer',
            'force' => 'required'
        ]);

        if ($validator->fails()) {
            $messages = $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg    = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            $this->status = 200;
            $this->msg = __("messages.success");
            /*
            var_dump($request->force);
            echo $request->force." ";
            if($request->force == "false" || $request->force == false){
                echo 456;die;
            }
           */
            if ($userId == $request->user_id && ($request->force == "false" || $request->force == false)) {
                DB::table('users')->where('id', $userId)->update(['status' => 3, 'auth_token' => NULL, 'device_token' => '']);
                $this->msg    = "Account deactivated successfully.";
            } elseif ($userId == $request->user_id && ($request->force == "true" or $request->force == true) && JWTAuth::user()->status != 3) {

                DB::table('users')->where('id', $userId)->update(['facebook_id'=>"00_" . JWTAuth::user()->facebook_id,'google_id'=>"00_" . JWTAuth::user()->google_id,'apple_id'=>"00_" . JWTAuth::user()->apple_id,'tiktok_id'=>"00_" . JWTAuth::user()->tiktok_id,'snapchat_id'=>"00_" . JWTAuth::user()->snapchat_id,'auth_token' => NULL, 'device_token' => '', 'status' => 3, 'is_deleted' => 1, 'email' => "00_" . JWTAuth::user()->email, 'phone_number' => "00_" . JWTAuth::user()->phone_number]);
                $this->msg    = "Account deleted successfully.";
            }
        }
        return response()->json([
            'status' => $this->status,
            'msg'    => $this->msg,
            'data'   => $this->data
        ]);
    }

    public function contactUs(request $request)
    {
        $this->msg    = 'Something went wrong!!';
        $this->status  = 201;

        $validator = Validator::make($request->all(), [
            'first_name'    => 'required',
            //'last_name'    => 'required',
            'mobile'  => 'required',
            'email'  => 'required|email',
            'description' => 'required'
        ]);

        if ($validator->fails()) {
            $messages = $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg    = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            $user_id                =    JWTAuth::user()->id;
            $userDetails                =     User::where('id', $user_id)->first();
            $userDetails['email']    =     'pankaj.gupta@octalsoftware.com';
            $data = array(
                'first_name'     => $request->first_name,
                'last_name'        => "",
                'mobile'        => $request->mobile,
                'email'            => $request->email,
                'description'    => $request->description
            );

            try {
                /* catch exception */
                DB::table('supports')->insert(['user_id' => $user_id, 'decription' => $request->description]);
                $notification_data = ["user_id" => 1, "type" => "AdminNotification", "title" => "New Support Request.", "description" => $userDetails->full_name . " submitted new support Request."];

                $adminDetails         =     User::where('id', 1)->first();
                Helper2::sendPushNotification($adminDetails, $notification_data);
                Mail::to($userDetails['email'])->send(new ContactUs($data));

                $this->msg    = "Thank you for reaching us, we will reply as soon as possible.";
                $this->status = 200;
                // return Response()->json(array('status' => 1, "message"=>"Thank you for reaching us, we will reply as soon as posible."));
            } catch (\Throwable $e) {

                $this->msg    = "An error occured, please try again later.";
                //$this->msg =  'Message: ' .$e->getMessage();
                $this->status = 201;
                // return Response()->json(array('status' => 0, "message"=>"Some error occurred, please try again."));
            }
        }

        return response()->json([
            'status' => $this->status,
            'msg'    => $this->msg,
            // 'data'   => $this->data
        ]);
    }
}
