<?php
namespace App\Http\Controllers\api;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UsersOtp;
use Illuminate\Http\Request;
use JWTAuth;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Hash,DB,Validator,stdClass;
require public_path(). "/twilio/Twilio/autoload.php";
use Twilio\Rest\Client;
use App\Helper2\Helper2;

class AuthController extends Controller
{
    protected $data;
    protected $msg;
    protected $status;
    protected $currentDatetime;
	public function __construct(Request $request)
    {
        $this->data            = new stdClass();
        $this->msg             = __("messages.errorRequest");
        $this->status          = 405;
        $this->currentDatetime = date('Y-m-d H:i:s');
        $this->countryFlagUrl         = "https://country-code-au6g.vercel.app/";

    }


    function sendSms($phone_number,$otp){
        $sms = $otp." is your Secret One Time Password (OTP).Do not Share it with anyone.";
        $to = "+".preg_replace('/[^0-9+]/', '', $phone_number);
        $client = new Client('AC06750cea0c39f9746ab149ec9b89117a', '0b5e0283d5b95f7c4b772af9b84af2a4');
        try {
            $return = $client->messages->create(
                // Where to send a text message (your cell phone?)
                $to,
                array(
                    'from' =>'+16562202333',
                    'body' => $sms
                )
            );
           // return $client;
        } catch (\Exception $e) {
             //dd($e->getCode(),$e->getMessage());
            if($e->getCode() == 21211)
            {

               $this->status = 422;
               $this->msg = 'Mobile Number is not valid.';
               return false;

            }

        }

        return true;
    }


    public function sendOtpForLogin(Request $request){

        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|numeric',
            'country_code' => 'required'
        ]);

        if ($validator->fails()) {
             $messages = $validator->messages();
            if( $messages->count() > 0 ) {
                foreach( $messages->all() as $message ) {
                    $this->msg    = $message;
                    $this->status = 201;
                    break;
                }
            }
        }else{

                $temp = User::where('phone_number',$request->country_code."-".$request->phone_number)->first();
                if(!$temp){
					return response()->json([
						'status' => 201,
						'msg'    => __('Please register your account.'),
						'data'   => $this->data
					]);
				}

				if($temp->status==0 || $temp->status == 3){
					return response()->json([
						'status' => 201,
						'msg'    => __('messages.deactiveAccount'),
						'data'   => $this->data
					]);
				}
                // if($temp->status == 3){ // reactivate deactivated account in case of login
				// 	DB::table('users')->where(['id'=>$temp->id])->update(['status' => 1]);
				// }
				$otp = newOtp();
                $otp=1234;
				if(($request->country_code == 91 && $request->phone_number == '6376704847') || ($request->country_code == 91 && $request->phone_number == '1122334455')){ // 1234 OTP requested by tarun and sagar
					//$otp=1234;
				}
				$checkOtp = UsersOtp::where('phone_number',$request->country_code.$request->phone_number)->first();
				if($checkOtp){
					$checkOtp->otp = $otp;
                    $checkOtp->expired_at = time()+300;
					$checkOtp->save();
					$otpId = $checkOtp->id;
				}else{
					$data['otp']          = $otp;
                    $data['expired_at'] = time()+300;
					$data['phone_number'] = $request->country_code.$request->phone_number;
					$otpId                = UsersOtp::create($data)->id;
				}
				$this->sendSms($request->country_code.$request->phone_number,$otp);

				$this->status    = 200;
				$this->msg       = __('messages.otp_send');
				$this->data->otp = $otp;

        }

        return response()->json([
            'status' => $this->status,
            'msg'    => $this->msg,
            'data'   => $this->data
         ]);

    }
	public function sendOtpForReg(Request $request){

        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|numeric',
            'country_code' => 'required',
        ]);

        if ($validator->fails()) {
             $messages = $validator->messages();
            if( $messages->count() > 0 ) {
                foreach( $messages->all() as $message ) {
                    $this->msg    = $message;
                    $this->status = 201;
                    break;
                }
            }
        }else{

                $temp = User::where('phone_number',$request->country_code."-".$request->phone_number)->first();
                if($temp){

					return response()->json([
						'status' => 201,
						'msg'    => __('Your Number is already registered.'),
						'data'   => $this->data
					]);

				}

				$otp 	  = newOtp();
                $otp=1234;
				$checkOtp = UsersOtp::where('phone_number',$request->country_code.$request->phone_number)->first();
				if($checkOtp){
					$checkOtp->otp = $otp;
                    $checkOtp->expired_at = time()+300;
					$checkOtp->save();
					$otpId = $checkOtp->id;
				}else{
					$data['otp']          = $otp;
                    $data['expired_at']          = time()+300;
					$data['phone_number'] = $request->country_code.$request->phone_number;
					$otpId                = UsersOtp::create($data)->id;
				}
				$this->sendSms($request->country_code.$request->phone_number,$otp);
				$this->status    = 200;
				$this->msg       = __('messages.otp_send');
				$this->data->otp = $otp;

        }

        return response()->json([
            'status' => $this->status,
            'msg'    => $this->msg,
            'data'   => $this->data
         ]);

    }
	public function getAccessToken(Request $request){

		/* PankajG */

		try {

			$validator = Validator::make($request->all(), [
				'token' => 'required',
			]);

			if ($validator->fails()) {
				 $messages = $validator->messages();
				if( $messages->count() > 0 ) {
					foreach( $messages->all() as $message ) {
						$this->msg    = $message;
						$this->status = 201;
						break;
					}
				}

			}else{
				$key 			= 	env("JWT_SECRET");
				$decoded 		= 	JWT::decode($request->token, new Key($key, 'HS256'));
				$payload = [
					"iss" => env("APP_URL"),
					"iat" => time(),
					"exp" => time()+7200,
					"nbf" => time()-3600,
					"jti" => time(),
					"sub" => $decoded->sub,
					"prv" => ""
				];
				$token			= 	JWT::encode($payload, $key, 'HS256');
				$tokenData		=	array('token'=>$token);

				DB::table('users')
				->where(['id'=>$decoded->sub])
				->update(['auth_token' => $token]);

				 $this->status	 = 	 200;
				 $this->msg		 =	'success';
				 $this->data	 =	$tokenData;
			}

			return response()->json([
					'status' => $this->status,
					'msg'    => $this->msg,
					'data'   => $this->data
				]);

		}catch(\Exception $e) {
			return response()->json([
				'status' => 201,
				'msg'    => $e->getMessage(),
				'data'   => $this->data
			]);
		}catch(\Throwable $e) {
			return response()->json([
				'status' => 201,
				'msg'    => $e->getMessage(),
				'data'   => $this->data
			]);
		}

	}
    public function signIn(Request $request){
        $lang = (isset($request->lang)?$request->lang:"en");
        checkLocale($lang);
        $message = array(
            'phone_number.required'=>__('messages.mobileRequired'),
            'phone_number.numeric' =>__('messages.mobileNumeric'),
            'phone_number.unique'  =>__('messages.mobileUnique')
        );
        $validator = Validator::make($request->all(), [
            'otp'           => 'required|digits:4',
            'phone_number'  => 'required|numeric',
            'country_code'  => 'required',
        ],$message);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if( $messages->count() > 0 ) {
                foreach( $messages->all() as $message ) {
                    $this->msg    = $message;
                    $this->status = 201;
                    break;
                }
            }
        }else {

            $this->status = 201;
            $this->msg    = __("Invalid OTP. Please try again.");
            $checkOtp     = DB::table('users_otp')
            ->where(['phone_number'=>$request->country_code.$request->phone_number,'otp'=>$request->otp])
            ->where('expired_at','>=',time())
            ->first();
            if(is_object($checkOtp)){

				$temp = User::where('phone_number',$request->country_code."-".$request->phone_number)->first();

				if(!$temp){
					// if user is not registered then register user
					$phonecode = DB::table('connect_countrys')->where('dial_code',"+".$request->country_code)->first();
					if(empty($phonecode)){
						return response()->json([
                            'status' => 201,
                            'msg'    => __("We doesn't provide service in your country, connect to support team."),
                            'data'   => $this->data
                        ]);
					}
					$DB               = new  User();
					$DB->phone_number = $request->country_code.'-'.$request->phone_number;
					$DB->apikey       = $request->apikey;
					$DB->device_type  = $request->device_type;
					$DB->device_token = $request->device_token;
					$DB->app_version  = $request->app_version;
					$DB->os_version   = $request->os_version;
                    $DB->first_name   = $request->first_name;
                    $DB->last_name   = $request->last_name;
                    $DB->email   = $request->email;
                    $DB->full_name =$request->first_name.' '.$request->last_name;
					$DB->password     = Hash::make('octal@123');
					$DB->country      = $phonecode->id;
                    $DB->referral_code      = time().newOtp();

					if(isset($request->social_key)){
						$DB->{$request->social_type}  = $request->social_key;
					}
					$DB->save();
                    Helper2::startStreak($DB->id);
        $userId=$DB->id;
        $planDetails           =     DB::table('subscription_plans')->where('id', 1)->first();
        $expire_date         =     date('Y-m-d', strtotime("+ " . $planDetails->validity . "days"));

        DB::table('user_subscriptions')->insert(['user_id' => $userId,'plan_id' => $planDetails->id, 'plan_name' => $planDetails->plan_name, 'price' => $planDetails->price, 'validity' => $planDetails->validity, 'transaction_id' => $request->transaction_id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'), 'expiry' => $expire_date]);

        User::where('id', $userId)->update(['is_verified' => 1, 'subscription_plan' => $planDetails->id, 'subscription_plan_name' => $planDetails->plan_name, 'subscription_plan_desc' => $planDetails->description, 'expire_date' => $expire_date, 'expiry_notification' => 0]);



					$adminDetails		 = 	User::where('id', 1)->first();
					$notification_data = ['user_id'=> 1,'title'=> 'New User Registered.',
                    'description'=>"A new user registered with contact no. +".$DB->phone_number,
                    'type'=>'AdminNotification'];
					Helper2::sendPushNotification($adminDetails,$notification_data);

                    if(isset($request->referralCode) && $request->referralCode != ''){
                        // update parent_id based on referral code
                        $parentDetails		 = 	User::where('referral_code', $request->referralCode)->first();
                        if(!empty($parentDetails)){
                            User::Where('id',$DB->id)->Update(['parent_id'=>$parentDetails->id]);

                           /*

                            $notification_data 	= ["user_id" => $parentDetails->id, "type" =>"ReferralJoined",
                            "title" => "One of user joined with your referral code.",
                            "description" => "One of user joined with your referral code.","link_id"=>$DB->id];
                            Helper2::sendPushNotification($parentDetails,$notification_data);
                            */
                        }

                    }

				}

                $credentials = ['phone_number'=>$request->country_code.'-'.$request->phone_number,'password'=>'octal@123','role_id'=>1];
                if (!$token = JWTAuth::attempt($credentials)) {
                        $this->msg    = "You need to register your account";
                        $this->status = 201;
                }else{

					    $this->data->token = $token;

                        $user = JWTAuth::user();




                        if($user->status==0){
                            unset($this->data->token);

                            return response()->json([
                                'status' => 201,
                                'msg'    => __('messages.deactiveAccount'),
                                'data'   => $this->data
                            ]);
                        }
                        if($user->is_deleted==1){
                            unset($this->data->token);
                            return response()->json([
                                'status' => 201,
                                'msg'    => __('messages.accountDeleted'),
                                'data'   => $this->data
                            ]);
                        }


                        if(!isset($request->latitude) && !isset($request->longitude)){
                            $request->latitude  = (JWTAuth::user()->latitude=='')?'26.9124':JWTAuth::user()->latitude;
                            $request->longitude = (JWTAuth::user()->longitude=='')?'70.7873':JWTAuth::user()->latitude;
                        }


                        $user->auth_token   = $token;
						if($user->status==3){ // if user deactived own account then activate again on login
							$user->status   = 1;
						}

                        $user->updated_at   = $this->currentDatetime;
                        $user->device_type  = $request->device_type;
                        $user->device_token = $request->device_token;
                        $user->app_version  = $request->app_version;
                        $user->os_version   = $request->os_version;

                        $user->save();


                        $image   = ($user->image=='')?"public/images/user-dummy.png":"public/uploads/users/".$user->image;
                        $user->image = $image;
                        $value = User::where('users.id', $user->id)
                        ->select(
                            'users.email',
                            'users.country',
                            'connect_countrys.name as countryName',
                            'connect_countrys.image as countryFlag',
                            'connect_countrys.emoji',
        
                        )
                        ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'users.country')
                        ->first();


                $userId =  $user->id;
                $existingSubscription = DB::table('user_subscriptions')
                    ->where('user_id', $userId)
                    ->first();

                if (!$existingSubscription) {
                    $planDetails = DB::table('subscription_plans')->where('id', 1)->first();

                    if ($planDetails) {
                        $expire_date = date('Y-m-d', strtotime("+{$planDetails->validity} days"));

                        DB::table('user_subscriptions')->insert([
                            'user_id'         => $userId,
                            'plan_id'         => $planDetails->id,
                            'plan_name'       => $planDetails->plan_name,
                            'price'           => $planDetails->price,
                            'validity'        => $planDetails->validity,
                            'transaction_id'  => $request->transaction_id,
                            'created_at'      => now(),
                            'updated_at'      => now(),
                            'expiry'          => $expire_date,
                        ]);

                        User::where('id', $userId)->update([
                            'is_verified'             => 1,
                            'subscription_plan'       => $planDetails->id,
                            'subscription_plan_name'  => $planDetails->plan_name,
                            'subscription_plan_desc'  => $planDetails->description,
                            'expire_date'             => $expire_date,
                            'expiry_notification'     => 0,
                        ]);
                    }
                }
                      $coach = User::where('users.id', $userId)->with('coach')->first();
                        if(!empty($coach->coach)){
                            $user->coach_profile_completed = $coach->coach['profile_completed'] ?? 0;
                        }else{
                            $user->coach_profile_completed = 0;
                        }
                        $user->image = $image;
                        $user->countryName           =     $value->countryName;
                        $user->countryFlag                = $this->countryFlagUrl . $value->countryFlag;
                        $user->countryEmoji                = $value->emoji;
                        $this->data->userInfo = $user;
                        $this->msg    = __("messages.success");
                        $this->status = 200;
                }
            }
        }
        return response()->json([
            'status' => $this->status,
            'msg'    => $this->msg,
            'data'   => $this->data
        ]);
    }

    public function socialLogin(Request $request){
        $lang = (isset($request->lang)?$request->lang:"en");
        checkLocale($lang);

        $validator = Validator::make($request->all(), [
            'social_key'    => 'required',
            'social_type'   => 'required|in:apple_id,facebook_id,google_id,snapchat_id,tiktok_id',
        ]);
        if ($validator->fails()) {
            $messages     =   $validator->messages();
            if( $messages->count() > 0 ) {
                foreach( $messages->all() as $message ) {
                    $this->msg    = $message;
                    $this->status = 201;
                    break;
                }
            }
        }else {

                $credentials = [$request->social_type=>$request->social_key,'password'=>'octal@123','role_id'=>1];
                if(!$token = JWTAuth::attempt($credentials)) {
                        $this->msg    = "You need to register your account";
                        $this->status = 202;
                }else{
                        $this->data->token = $token;
                        $user = JWTAuth::user();

                        if($user->status==0){
                            unset($this->data->token);

                            return response()->json([
                                'status' => 201,
                                'msg'    => __('messages.deactiveAccount'),
                                'data'   => $this->data
                            ]);
                        }

                        if($user->is_deleted==1){
                            unset($this->data->token);
                            return response()->json([
                                'status' => 201,
                                'msg'    => __('messages.accountDeleted'),
                                'data'   => $this->data
                            ]);
                        }


                        if(!isset($request->latitude) && !isset($request->longitude)){
                            $request->latitude  = (JWTAuth::user()->latitude=='')?'26.9124':JWTAuth::user()->latitude;
                            $request->longitude = (JWTAuth::user()->longitude=='')?'70.7873':JWTAuth::user()->latitude;
                        }

                        $user->latitude   = $request->latitude;
                        $user->longitude  = $request->longitude;

                        /*==========User Token Update=========*/
                        $user->auth_token   = $token;
                        $user->updated_at   = $this->currentDatetime;
                        $user->device_type  = $request->device_type;
                        $user->device_token = $request->device_token;
                        $user->app_version  = $request->app_version;
                        $user->os_version   = $request->os_version;
                        $user->save();

                        $image   = ($user->image=='')?"public/mages/user-dummy.png":"public_uploads/users/".$user->image;

                        $userId=$user->id;
                        $planDetails           =     DB::table('subscription_plans')->where('id', 1)->first();
                        $expire_date         =     date('Y-m-d', strtotime("+ " . $planDetails->validity . "days"));
                        DB::table('user_subscriptions')->insert(['user_id' => $userId,'plan_id' => $planDetails->id, 'plan_name' => $planDetails->plan_name, 'price' => $planDetails->price, 'validity' => $planDetails->validity, 'transaction_id' => $request->transaction_id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'), 'expiry' => $expire_date]);
                
                        User::where('id', $userId)->update(['is_verified' => 1, 'subscription_plan' => $planDetails->id, 'subscription_plan_name' => $planDetails->plan_name, 'subscription_plan_desc' => $planDetails->description, 'expire_date' => $expire_date, 'expiry_notification' => 0]);
                         $coach = User::where('users.id', $userId)->with('coach')->first();
                        if(!empty($coach->coach)){
                            $user->coach_profile_completed = $coach->coach['profile_completed'] ?? 0;
                        }else{
                            $user->coach_profile_completed = 0;
                        }
                        $user->image = $image;
                        $this->data->userInfo = $user;
                        $this->msg            = __("messages.success");
                        $this->status         = 200;
                }
        }
        return response()->json([
            'status' => $this->status,
            'msg'    => $this->msg,
            'data'   => $this->data
        ]);
    }

}
?>
