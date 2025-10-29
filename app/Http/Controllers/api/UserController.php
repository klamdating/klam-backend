<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Question;
use App\Models\ConnectCountry;
use App\Mail\ContactUs;
use Illuminate\Http\Request;
use App\Models\UserViewed;
use Illuminate\Support\Facades\Mail;
use JWTAuth;
use App\Models\Coin;
use App\Models\Point;
use App\Models\Coach;
use App\Models\CoachRating;
use App\Models\GiftManager;
use App\Models\UserGift;
use App\Models\Setting;
use App\Models\UserStreak;
use App\Models\UserNotification;
use App\Helper2\Helper2;
use Illuminate\Validation\Rule;
use App\Rules\ActiveUser;
use App\Mail\OnboardComplete;
use Carbon\Carbon;
use Stripe\Stripe;
use Stripe\Customer;
use Stripe\Balance;
use Stripe\PaymentMethod;
use Stripe\Account;
use Stripe\EphemeralKey;
use Stripe\PaymentIntent;
use App\Services\PlaceService;
use DB, Config, Validator, File, stdClass;
use Stripe\AccountLink;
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
        $this->countryFlagUrl = "https://country-code-au6g.vercel.app/";

        $lang = (isset($request->lang) ? $request->lang : "en");
        checkLocale($lang);

        $url = $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
        Stripe::setApiKey(config('services.stripe.secret'));
    }

        public function checkSubscription(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer',
            'coach_id' => 'required|integer',
        ]);

        $expire_date = DB::table('coach_subscriptions')
            ->where('user_id', $request->user_id)
            ->where('payment_status', 1)
            ->where('coach_id', $request->coach_id)
            ->orderBy('id', 'desc')
            ->value('plan_expire_date');

        $already_subscribed = 0;

        if ($expire_date && strtotime($expire_date) > time()) {
            $already_subscribed = 1;
        }

        return response()->json([
            'status' => 200,
            'already_subscribed' => $already_subscribed,
            'expire_date' => $expire_date,
        ]);
    }


     public function createOrGetAccount(Request $request)
    {
      
        $request->validate([
            'coach_id' => 'required|exists:users,id',
        ]);

        $coach = Coach::where('user_id', $request->coach_id)->first();

        // Create Stripe Account if not exists
        if (!$coach->stripe_account_id) {
            $account = Account::create([
                'type' => 'standard',
                'country' => 'IN', // Customize per your use case
                'email' => $coach->email,
                'capabilities' => [
                    'transfers' => ['requested' => true],
                ],
            ]);

            $coach->stripe_account_id = $account->id;
            $coach->save();
        }

        // Create Stripe onboarding link
        $accountLink = AccountLink::create([
            'account' => $coach->stripe_account_id,
            'refresh_url' => config('app.APP_URL') . '/stripe/onboarding-refresh',
            'return_url' => config('app.APP_URL') . '/stripe/onboarding-return',
            'type' => 'account_onboarding',
        ]);
        return response()->json([
            'status' => true,
            'stripe_account_id' => $coach->stripe_account_id,
            'onboarding_url' => $accountLink->url,
        ]);
    }

    // (Optional) return handler after onboarding
    public function handleReturn()
    {
        return response()->json([
            'status' => true,
            'msg' => 'Stripe onboarding complete',
        ]);
    }

    // (Optional) refresh handler if link expires
    public function handleRefresh()
    {
        return response()->json([
            'status' => false,
            'msg' => 'Onboarding link expired. Please try again.',
        ]);
    }
    public function explorePlaces(Request $request)
    {
        $request->validate([
            'lat1' => 'required|numeric',
            'lng1' => 'required|numeric',
            'lat2' => 'required|numeric',
            'lng2' => 'required|numeric',
            'radius' => 'nullable|integer',
            'page_token' => 'nullable|string',
        ]);

        $lat1 = $request->lat1;
        $lng1 = $request->lng1;
        $lat2 = $request->lat2;
        $lng2 = $request->lng2;
        $radius = $request->radius ?? 3000;
        $pageToken = $request->page_token ?? null;

        $places = PlaceService::getNearbyPlaces($lat1, $lng1, $lat2, $lng2, $radius, $pageToken);

        // Transform results to include photo URL
        $results = collect($places['results'] ?? [])->map(function ($place) {
            return [
                'name' => $place['name'] ?? null,
                'address' => $place['vicinity'] ?? null,
                'location' => $place['geometry']['location'] ?? null,
                'photo_url' => isset($place['photos'][0]['photo_reference'])
                    ? PlaceService::getPhotoUrl($place['photos'][0]['photo_reference'])
                    : null,
            ];
        });

        return response()->json([
            'results' => $results,
            'next_page_token' => $places['next_page_token'] ?? null,
        ]);
    }

    public function createCustomerAndCharge(Request $request)
    {
        $request->validate([
            'user_email' => 'required|email',
            'user_name' => 'required|string',
            'payment_method_id' => 'required|string',
            'coach_id' => 'required|exists:users,id',
        ]);

        Stripe::setApiKey(config('services.stripe.secret'));

        // Create Customer
        $customer = Customer::create([
            'email' => $request->user_email,
            'name' => $request->user_name,
        ]);

        // Attach Payment Method to Customer
        $paymentMethod = PaymentMethod::retrieve($request->payment_method_id);
        $paymentMethod->attach([
            'customer' => $customer->id,
        ]);

        // Get Coach
        $coach = User::findOrFail($request->coach_id);

        // Check if coach has a Stripe account
        if (!$coach->stripe_account_id) {
            $account = Account::create([
                'type' => 'standard',
                'country' => 'IN', // Change country as needed
                'email' => $coach->email,
                'capabilities' => [
                    'transfers' => ['requested' => true],
                ],
            ]);

            // Save stripe account ID to coach
            $coach->stripe_account_id = $account->id;
            $coach->save();
        }

        // Create PaymentIntent
        $amount = 10000; // ₹100 in paise
        $adminFee = 1000; // ₹10 in paise

        $paymentIntent = PaymentIntent::create([
            'amount' => $amount,
            'currency' => 'inr',
            'customer' => $customer->id,
            'payment_method' => $request->payment_method_id,
            'off_session' => true,
            'confirm' => true,
            'application_fee_amount' => $adminFee,
            'transfer_data' => [
                'destination' => $coach->stripe_account_id,
            ],
        ]);

        return response()->json([
            'msg' => 'Payment successful',
            'payment_intent_id' => $paymentIntent->id,
            'coach_account_id' => $coach->stripe_account_id,
        ]);
    }


     public function getSpecialization(Request $request)
    {
        $userId = JWTAuth::user()->id;
        try {
            $userDetails = User::where('id', $userId)->first();
            if (!$userDetails) {
                return response()->json([
                    'msg' => 'User not found.',
                    'status' => 404,
                    'data' => null
                ]);
            }

            $coach = $userDetails->coach;
            $settings = Setting::whereIn('name', ['minimum_payment_amount', 'maximum_payment_amount'])
            ->pluck('value', 'name');
            foreach ($settings as $key => $value) {
                $this->data->$key = $value;
            }
        

           $dataSpecialization = [];
            $specializations = DB::table('specializations')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
             $specializations_datas = explode(",", $coach->specialization);
                    if (count($specializations_datas)) {
                        foreach ($specializations as $val) {
                            $val->is_selected = (in_array($val->id, $specializations_datas) == 1) ? 1 : 0;
                            $dataSpecialization[] = $val;
                        }
                    }
                $this->data->specialization = $dataSpecialization;


            return response()->json([
                'msg' => 'Specialization retrieved successfully.',
                'status' => 200,
                'data' => $this->data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'msg' => $e->getMessage(),
                'status' => 500,
                'data' => null
            ]);
        }
    }



    public function updateProfileCoach(Request $request)
    {
        $userId = JWTAuth::user()->id;
        try {
            $userDetails = User::where('id', $userId)->first();
            if (!$userDetails) {
                return response()->json([
                    'msg' => 'User not found.',
                    'status' => 404,
                    'data' => null
                ]);
            }

            $coach = $userDetails->coach;
            if (!$coach) {
                return response()->json([
                    'msg' => 'Coach profile not found.',
                    'status' => 404,
                    'data' => null
                ]);
            }

            $coach->specialization = $request->input('specialization', $coach->specialization);
            $coach->bio = $request->input('bio', $coach->bio);
            $coach->amount = $request->input('amount', $coach->amount);
            $coach->profile_completed = 1;
            $coach->save();

                Stripe::setApiKey(config('services.stripe.secret'));
                $coachdata = auth()->user();
                if (!$coachdata->stripe_customer_id) {
                    $customer = \Stripe\Customer::create([
                        'email' => $coachdata->email,
                        'name'  => $coachdata->full_name,
                    ]);

                    $coachdata->stripe_customer_id = $customer->id;
                    $coachdata->save();
                }

                if (!$coachdata->stripe_account_id) {
                        $account = \Stripe\Account::create([
                            'type' => 'express',
                            'country' => 'US',
                            'email' => $coachdata->email,
                            'capabilities' => [
                                'card_payments' => ['requested' => true],
                                'transfers' => ['requested' => true],
                            ],
                        ]);

                        $coachdata->stripe_account_id = $account->id;
                        $coachdata->save();
                    }

                    $account = \Stripe\Account::retrieve($coachdata->stripe_account_id);

                    if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {

                        $accountLink = \Stripe\AccountLink::create([
                            'account' => $coachdata->stripe_account_id,
                            'refresh_url' => url('/onboardingComplete?coach_id=' . $coachdata->id),
                            'return_url' => url('/onboardingComplete?coach_id=' . $coachdata->id),
                            'type' => 'account_onboarding',
                        ]);
                    $email 				=  $coachdata->email;
					$full_name			=  $coachdata->full_name;
					$route_url      	=  $accountLink->url;
					//echo $route_url;die;
					$data = ['username' => $full_name, 'link' => $route_url];
					
					try {
						Mail::to($email)->send(new OnboardComplete($data));
					} catch (\Exception $e) { echo $e->getMessage();die;
						//  Block of code to handle errors
					}
                        return response()->json([
                            'status' => 200,
                            'onboarding_url' => $accountLink->url,
                            'msg' => 'Coach needs to complete the Stripe onboarding process. Please check your email to complete the required steps.',
                        ]);
                    }

                    return response()->json([
                        'status' => 200,
                        'msg' => 'Coach profile updated successfully',
                        'data' => $coach
                    ]);
        } catch (\Throwable $e) {
            return response()->json([
                'msg' => $e->getMessage(),
                'status' => 500,
                'data' => null
            ]);
        }
    }

     public function resendOnboardingRequest(Request $request)
    {
        $userId = JWTAuth::user()->id;
        try {
            $userDetails = User::where('id', $userId)->first();
            if (!$userDetails) {
                return response()->json([
                    'msg' => 'User not found.',
                    'status' => 404,
                    'data' => null
                ]);
            }

            $coach = $userDetails->coach;
            if (!$coach) {
                return response()->json([
                    'msg' => 'Coach profile not found.',
                    'status' => 404,
                    'data' => null
                ]);
            }

                Stripe::setApiKey(config('services.stripe.secret'));
                $coachdata = auth()->user();
                if (!$coachdata->stripe_customer_id) {
                    $customer = \Stripe\Customer::create([
                        'email' => $coachdata->email,
                        'name'  => $coachdata->full_name,
                    ]);

                    $coachdata->stripe_customer_id = $customer->id;
                    $coachdata->save();
                }

                if (!$coachdata->stripe_account_id) {
                        $account = \Stripe\Account::create([
                            'type' => 'express',
                            'country' => 'US',
                            'email' => $coachdata->email,
                            'capabilities' => [
                                'card_payments' => ['requested' => true],
                                'transfers' => ['requested' => true],
                            ],
                        ]);

                        $coachdata->stripe_account_id = $account->id;
                        $coachdata->save();
                    }

                    $account = \Stripe\Account::retrieve($coachdata->stripe_account_id);

                    if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {

                        $accountLink = \Stripe\AccountLink::create([
                            'account' => $coachdata->stripe_account_id,
                            'refresh_url' => url('/onboardingComplete?coach_id=' . $coachdata->id),
                            'return_url' => url('/onboardingComplete?coach_id=' . $coachdata->id),
                            'type' => 'account_onboarding',
                        ]);
                    $email 				=  $coachdata->email;
					$full_name			=  $coachdata->full_name;
					$route_url      	=  $accountLink->url;
					//echo $route_url;die;
					$data = ['username' => $full_name, 'link' => $route_url];
					
					try {
						Mail::to($email)->send(new OnboardComplete($data));
					} catch (\Exception $e) { echo $e->getMessage();die;
						//  Block of code to handle errors
					}
                        return response()->json([
                            'status' => 200,
                            'onboarding_url' => $accountLink->url,
                            'msg' => 'Please check your email to complete the required steps.',
                        ]);
                    }

                    return response()->json([
                        'status' => 200,
                        'msg' => 'Coach profile updated successfully',
                        'data' => $coach
                    ]);
        } catch (\Throwable $e) {
            return response()->json([
                'msg' => $e->getMessage(),
                'status' => 500,
                'data' => null
            ]);
        }
    }

 public function becomeCoach(Request $request)
    {
		$userId     =       JWTAuth::user()->id;
            try {
                $userDetails                        =   User::where('id',$userId)->first();
                if (!$userDetails) {
                    $this->msg = "User not found.";
                    $this->status = 404;
                    return response()->json([
                        'msg'       => $this->msg,
                        'status'    => $this->status,
                        'data'      => $this->data
                    ]);
                }

                $profileDetails                      =   [];
                $profileDetails['status']            =   1;
                if ($userDetails->save()) {
                  
                     $coach = $userDetails->coach;

                        if ($coach) {
                              if ($coach->status == 2) {
                                return response()->json([
                                    'status' => 201,
                                    'msg' => 'Already approved coach',
                                    'data'      => $userDetails
                                ], 200);
                            }
                            $coach->update($profileDetails);
                        } else {
                            $userDetails->coach()->create($profileDetails);
                        }

                    $userDetails = User::where('id', $userId)->first();
                    $profileData = User::where('id', 1)->first();

                    $notification_data = ["user_id" => 1, "type" => "CreatorApplied", "title" => "Applied for coach.", "description" => $userDetails->full_name . " applied for coach.", "link_id" => $userDetails['id']];
                    Helper2::sendPushNotification($profileData, $notification_data);
                }
                $this->msg = "Your profile will be reviewed, you will get a notification/email once your profile is approved.";
                $this->status = 200;
            } catch (\Throwable $e) {
                $this->msg = $e->getMessage();
                $this->status = 201;
            }
       

        return response()->json([
            'msg'       => $this->msg,
            'status'    => $this->status,
            'data'      => $this->data
        ]);
    }

     public function createreligibility(Request $request)
    {
        $this->data = [];
        $this->msg = '';
        $this->status = 400;

        $userId = JWTAuth::user()->id;

       $userInfo = User::where('users.id', $userId)->select('users.id','address', 'photo_verified','diet_status','ethnicity_status','user_language','latitude','longitude','work_location_country','work_location_city','home_town_country','home_town_city','gender','user_occupation','user_study','user_education', 'points', 'full_name', 'about_me', 'dob', 'first_name', 'last_name', 'nick_name', 'relationship_status', 'children_status', 'email',  'country', 'height_type', 'height', 'interested_in', 'body_types', 'religions', 'partner',  'drinking', 'looking_for', 'users.interests_id', 'users.country',  'lifestyle_choices', 'nationality_with_interest', 'is_verified', 'subscription_plan', 'subscription_plan_name', 'subscription_plan_desc', 'expire_date', 'referral_code')
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")->with('coach')
                ->first();

            $virutal_date_count = DB::table('invitations')
                    ->where(function($query) use ($userId) {
                        $query->where('user_id_1', $userId);
                    })
                    ->orWhere(function($query) use ($userId) {
                        $query->where('user_id_2', $userId);
                    })->where('status', '=', '2')
                    ->count();

            $mutual_count = DB::table('mutual')
                    ->where(function($query) use ($userId) {
                        $query->where('user_id_1', $userId);
                    })
                    ->orWhere(function($query) use ($userId) {
                        $query->where('user_id_2', $userId);
                    })
                    ->count();
        $settings = Setting::whereIn('name', ['minimum_match_required', 'minimum_virtual_date_required'])
            ->pluck('value', 'name');
            $this->data['settings'] = $settings;
            
            $min_virtual_date = (int) ($settings['minimum_virtual_date_required'] ?? 0);
            $min_mutual       = (int) ($settings['minimum_match_required'] ?? 0);
            if ($virutal_date_count >= $min_virtual_date && $mutual_count >= $min_mutual) {
                $isapply = 1; 
            } else {
                $isapply = 0;
            }
        
        if (!empty($userInfo)) {
            $this->data['virtual_date_count'] = $virutal_date_count;
            $this->data['mutual_count'] = $mutual_count;
            $this->data['is_applicable_apply'] = $isapply;
            $this->data['age'] = $userInfo->age;
            $this->data['dating_coach_status'] = $userInfo->coach['status'] ?? 0; // Default to 0 if coach is not set
            $this->data['coach_profile_completed'] = $userInfo->coach['profile_completed'] ?? 0; // Default to 0 if coach is not set
            $this->data['settings'] = $settings; 
            $this->msg = __('messages.success');
            $this->status = 200;
        } else {
            // Handle case where user is not found
            $this->msg = __('messages.user_not_found');
            $this->status = 404; // Not found status
        }

        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }

    public function transactionHistory(Request $request)
            {
        
                $msg = '';
                $status = 200;
                $data = [];
                 $userId = JWTAuth::user()->id;
             
                         $transactions = DB::table('coach_subscriptions as cs')
                        ->join('users as u', 'u.id', '=', 'cs.coach_id')
                        ->select(
                            'cs.*',
                            'cs.user_id',
                            'cs.coach_id',
                            'cs.admin_fee',
                            'cs.amount',
                            'cs.payment_status',
                            'cs.plan_expire_date',
                            'cs.created_at',
                            'u.full_name as user_name',
                            'u.email as user_email'
                        )
                        ->where('cs.user_id', $userId)
                        ->orderBy('cs.created_at', 'desc')
                        ->get();

                    // attach user images
                    foreach ($transactions as $transaction) {
                        $user_photos = DB::table('user_photos')
                            ->where('user_id', $transaction->coach_id)
                            ->select('id', 'photo_type', 'image', 'thumb', 'is_primary')
                            ->get();

                        $public_photos = [];
                        $private_photos = [];

                        foreach ($user_photos as $photo) {
                            $photo->image = url('/uploads/users/' . $transaction->coach_id . "/" . $photo->image);
                            $photo->thumb = url('/uploads/users/' . $transaction->coach_id . "/" . $photo->thumb);

                            if ($photo->photo_type == 1) {
                                $private_photos[] = $photo;
                            } else {
                                $public_photos[] = $photo;
                            }
                        }

                        // attach to transaction
                        $transaction->public_photos = $public_photos;
                        $transaction->private_photos = $private_photos;
                    }

                    $data = $transactions;
                    $msg = __('messages.success');
                    $status = 200;
                

                return response()->json([
                    'msg'    => $msg,
                    'status' => $status,
                    'data'   => $data
                ]);
            }


           public function coachTransactionHistory(Request $request)
            {
                $msg = '';
                $status = 200;
                $data = [];
                 $coachId = $request->coach_id ?? JWTAuth::user()->id;
                         $transactions = DB::table('coach_subscriptions as cs')
                        ->join('users as u', 'u.id', '=', 'cs.user_id')
                        ->select(
                            'cs.*',
                            'cs.user_id',
                            'cs.coach_id',
                            'cs.admin_fee',
                            'cs.amount',
                            'cs.payment_status',
                            'cs.plan_expire_date',
                            'cs.created_at',
                            'u.full_name as user_name',
                            'u.email as user_email'
                        )
                        ->where('cs.coach_id', $coachId)
                        ->orderBy('cs.created_at', 'desc')
                        ->get();

                    // attach user images
                    foreach ($transactions as $transaction) {
                        $user_photos = DB::table('user_photos')
                            ->where('user_id', $transaction->user_id)
                            ->select('id', 'photo_type', 'image', 'thumb', 'is_primary')
                            ->get();

                        $public_photos = [];
                        $private_photos = [];

                        foreach ($user_photos as $photo) {
                            $photo->image = url('/uploads/users/' . $transaction->user_id . "/" . $photo->image);
                            $photo->thumb = url('/uploads/users/' . $transaction->user_id . "/" . $photo->thumb);

                            if ($photo->photo_type == 1) {
                                $private_photos[] = $photo;
                            } else {
                                $public_photos[] = $photo;
                            }
                        }

                        // attach to transaction
                        $transaction->public_photos = $public_photos;
                        $transaction->private_photos = $private_photos;
                    }

                    $data = $transactions;
                    $msg = __('messages.success');
                    $status = 200;
                

                return response()->json([
                    'msg'    => $msg,
                    'status' => $status,
                    'data'   => $data
                ]);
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
    public function userInit(Request $request)
    {



        $countryList =   array();
        $data = $public_photos = $private_photos = $dataBodyType = $dataDrinking = $dataLifestyleChoices = $dataLookingFor = $dataReligions = $dataWorkouts = $standOuts = $partners = $some3 =  array();


        $validator = Validator::make($request->all(), [
            'user_id'       => 'required',
           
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
            $userData = User::where('users.id', $request->user_id)->select('users.id','address','facebook_id','google_id','apple_id', 'photo_verified','diet_status','ethnicity_status','user_language','latitude','longitude','work_location_country','work_location_city','home_town_country','home_town_city','gender','user_occupation','user_study','user_education', 'points', 'full_name', 'about_me', 'dob', 'first_name', 'last_name', 'nick_name', 'relationship_status', 'children_status', 'email',  'country', 'height_type', 'height', 'interested_in', 'body_types', 'religions', 'partner',  'drinking', 'looking_for', 'users.interests_id', 'users.country',  'lifestyle_choices', 'nationality_with_interest', 'is_verified', 'subscription_plan', 'subscription_plan_name', 'subscription_plan_desc', 'expire_date', 'referral_code')
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")->with('coach')
                ->first();
        $settings = DB::table('settings')->where('name', 'invitationTiming')->first();
            $tempData['is_social_login'] = (
                !empty($userData->facebook_id) ||
                !empty($userData->google_id) ||
                !empty($userData->apple_id)
            );
            $tempData['id']                = $userData->id;
            $tempData['email']             = $userData->email;
            $tempData['full_name']         = $userData->full_name;
            $tempData['first_name']         = $userData->first_name;
            $tempData['dating_coach_status'] = $userData->coach['status'] ?? 0;
            $tempData['coach_profile_completed'] = $userData->coach['profile_completed'] ?? 0;
            $tempData['last_name']         = $userData->last_name;
            $tempData['nick_name']         = $userData->nick_name;
            $tempData['latitude']         = $userData->latitude;
            $tempData['longitude']         = $userData->longitude;
            $tempData['points']            = $userData->points;
            $tempData['address']            = $userData->address;
            $tempData['dob']               = $userData->dob;
            $tempData['user_education']            = $userData->user_education;
            $tempData['user_study']            = $userData->user_study;
            $tempData['user_occupation']            = $userData->user_occupation;
            $tempData['height_type']       = $userData->height_type;
            $tempData['height']            = $userData->height;
            $tempData['about_me']          = $userData->about_me;
            $tempData['is_verified']       = $userData->is_verified;
           // $tempData['subscription_plan'] = $userData->subscription_plan;
            $tempData['country']           = $userData->country;
            $tempData['home_town']           = $userData->home_town;
            $tempData['work_location_country']           = $userData->work_location_country;
            $tempData['work_location_city']           = $userData->work_location_city;
            $tempData['home_town_country']           = $userData->home_town_country;
            $tempData['home_town_city']           = $userData->home_town_city;
            $tempData['referral_code']           = $userData->referral_code;
            $tempData['invitationTimeDuration'] = (int)$settings->value;;

            // $tempData['subscription_plan_name']           = $userData->subscription_plan_name;
            // $tempData['subscription_plan_desc']           = $userData->subscription_plan_desc;
            $tempData['expire_date']           = $userData->expire_date;
            $tempData['photo_verified']         = $userData->photo_verified;
            $this->data->userInfo          = $tempData;
            $drinking = DB::table('drinking')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($drinking)) {
                foreach ($drinking as $dVal) {
                    $dVal->is_selected = ($userData->drinking == $dVal->id) ? 1 : 0;
                    $dataDrinking[] = $dVal;
                }
            }
            $this->data->drinking = $dataDrinking;

            $genders = DB::table('genders')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
            if (count($genders)) {
                foreach ($genders as $gVal) {
                    $gVal->is_selected = ($userData->gender == $gVal->id) ? 1 : 0;
                    $datagender[] = $gVal;
                }
            }
            $this->data->gender = $datagender;


            $relationships = DB::table('relationships')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
            if (count($relationships)) {
                foreach ($relationships as $relVal) {
                    $relVal->is_selected = ($userData->relationship_status == $relVal->id) ? 1 : 0;
                    $relationship_data[] = $relVal;
                }
            }
            $this->data->relationship_status = $relationship_data;

           


            $childrens = DB::table('children_data')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($childrens)) {
                foreach ($childrens as $celVal) {
                    $celVal->is_selected = ($userData->children_status == $celVal->id) ? 1 : 0;
                    $children_data[] = $celVal;
                }
            }
            $this->data->children_status = $children_data;

            $heightOptions = Config::get('constants.height_units');
            $this->data->height_unit = $heightOptions;
         

            


            $interests_in = DB::table('genders')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
            $interests_in_data = explode(",", $userData->interested_in);
            if (count($interests_in)) {
                foreach ($interests_in as $val) {
                    $val->is_selected = (in_array($val->id, $interests_in_data) == 1) ? 1 : 0;
                    $data[] = $val;
                }
            }
            $this->data->interested_in = $data;


            $ethnicitys = DB::table('ethnicitys')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $ethnicitys_data = explode(",", $userData->ethnicity_status);
            if (count($ethnicitys)) {
                foreach ($ethnicitys as $val) {
                    $val->is_selected = (in_array($val->id, $ethnicitys_data) == 1) ? 1 : 0;
                    $eth_data[] = $val;
                }
            }
            $this->data->ethnicity = $eth_data;

             $dietrydata = DB::table('dietarys')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
                    $ethnicitys_datas = explode(",", $userData->diet_status);
                    if (count($dietrydata)) {
                        foreach ($dietrydata as $val) {
                            $val->is_selected = (in_array($val->id, $ethnicitys_datas) == 1) ? 1 : 0;
                            $diet_data[] = $val;
                        }
                    }
            $this->data->dietary = $diet_data;


            $userlanguage = DB::table('languages')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $lang_data = explode(",", $userData->user_language);
            if (count($userlanguage)) {
                foreach ($userlanguage as $val) {
                    $val->is_selected = (in_array($val->id, $lang_data) == 1) ? 1 : 0;
                    $lan_data[] = $val;
                }
            }
            $this->data->user_language = $lan_data;

           

            $lifestyleChoices = DB::table('lifestyle_choices')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($lifestyleChoices)) {
                foreach ($lifestyleChoices as $lCVal) {
                    $lCVal->is_selected = ($userData->lifestyle_choices == $lCVal->id) ? 1 : 0;
                    $dataLifestyleChoices[] = $lCVal;
                }
            }
            $this->data->lifestyleChoices = $dataLifestyleChoices;



            $religions = DB::table('religions')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $lang_data = explode(",", $userData->religions);
            if (count($religions)) {
                foreach ($religions as $rVal) {
                    $rVal->is_selected = (in_array($rVal->id, $lang_data) == 1) ? 1 : 0;
                    $dataReligions[] = $rVal;
                }
            }
            $this->data->religions = $dataReligions;




            $interests = DB::table('interests')->where('status', 1)->select('id', 'name', 'image', 'thumb')->orderBy('name', 'asc')->get()->toArray();
            $addedInterests = explode(",", $userData->interests_id);

           
            if (count($interests)) {
                foreach ($interests as $val) {
                    $val->thumb     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . 'thumb-' . $val->image))) ? url("/images/no-image.png") : url("/uploads/interests/thumb-" . $val->image);
                    $val->image     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . $val->image))) ? url("/images/no-image.png") : url("/uploads/interests/" . $val->image);


                    $val->is_selected = (in_array($val->id, $addedInterests) == 1) ? 1 : 0;
                    $datainterest[] = $val;
                }
            }
        $this->data->interests = $datainterest;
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
          

            if ($request->user_id) {
                $user_photos = DB::table('user_photos')->where('user_id', $request->user_id)->select('id', 'photo_type', 'image', 'thumb', 'is_primary')->get()->toArray();
             
                if (count($user_photos)) {
                    foreach ($user_photos as $val) {
                        $val->image = url('/uploads/users/' . $request->user_id . "/" . $val->image);
                        $val->thumb = url('/uploads/users/' . $request->user_id . "/" . $val->thumb);;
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


         $plans = DB::table('subscription_plans')
            ->select('*')
            ->where('status', 1)
            ->get();
    
        $currentPlanId = $userData->subscription_plan;
  
        foreach ($plans as $plan) {
            $plan->is_selected = ($plan->id == $currentPlanId) ? 1 : 0;
            $plan->filters = $plan->id == 1
            ? 'Ethnicity, Relationship, Age Range'
            : 'Ethnicity, Relationship, Age Range, Religious Beliefs, Children, Height, Language Spoken, Smoking, Drinking, Dietary Preference';
            $plan->features = [
                [
                    'title' => 'Match Profiles',
                    'value' => $plan->match_profile == '999999999'
                        ? 'Match Unlimited profiles'
                        : "Match up to {$plan->match_profile} profile(s)"
                ],
                [
                    'title' => 'Unmatch Profiles',
                    'value' => $plan->unmatch_profile == '999999999'
                        ? 'Unmatch Unlimited profiles'
                        : "Unmatch up to {$plan->unmatch_profile} profile(s)"
                ],
                [
                    'title' => 'Remove Profiles',
                    'value' => $plan->remove_profile == '999999999'
                        ? 'Remove Unlimited profiles'
                        : "Remove up to {$plan->remove_profile} profile(s)"
                ],
                [
                    'title' => 'Dates Arranged at a Time',
                    'value' => "Arrange up to {$plan->date_arrange_at_a_time} date(s) at a time"
                ],
                [
                    'title' => 'Reschedule Dates',
                    'value' => $plan->reschedule_date > 0
                        ? "Reschedule up to {$plan->reschedule_date} date(s)"
                        : "Rescheduling not allowed"
                ],
                [
                    'title' => 'Question Cards',
                    'value' => match ($plan->question_card) {
                        '0' => 'Predefined questions only',
                        '1' => '1 Personalised question + Predefined questions',
                        default => '2 Personalised questions + Predefined questions'
                    }
                ],
                [
                    'title' => 'Change Location',
                    'value' => $plan->change_location === 'Yes'
                        ? 'Manual location override allowed'
                        : 'Location cannot be changed manually'
                ],
                [
                    'title' => 'Filters',
                    'value' => $plan->id == 1
                        ? 'You can filters only Ethnicity, Relationship, Age Range'
                        : 'You can filters only  Ethnicity, Relationship, Age Range,Location, Religious Beliefs, Children, Height, Language Spoken, Smoking, Drinking, Dietary Preference'
                ]
            ];
        }

           
            $this->data->subscription_plan =$plans;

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
        

            $userId     =     JWTAuth::user()->id;

            DB::table('users')->where(['id' => $userId])->update(['auth_token' => NULL, 'device_token' => '']);

            JWTAuth::user()->auth_token = NULL;
            JWTAuth::user()->save();
            JWTAuth::invalidate($request->token);
            $this->msg = __("messages.singOut");
            $this->status = 200;
        
        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => $this->data
        ]);
    }

    


 public function coachRating(Request $request)
    {
            $validator = Validator::make($request->all(), [
            'coach_id'  => 'required|exists:users,id',
            'rating'    => 'required|integer|between:1,5',
            'comment'   => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'msg' => $validator->errors()->first(),
                'status' => 201,
                'data' => null
            ]);
        }

        try {
            $rating = CoachRating::updateOrCreate(
                [
                    'user_id' => JWTAuth::user()->id,
                    'coach_id' => $request->coach_id,
                ],
                [
                    'rating' => $request->rating,
                    'comment' => $request->comment,
                ]
            );

            return response()->json([
                'msg' => 'Rating submitted successfully.',
                'status' => 200,
                'data' => $rating
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'msg' => 'Server error: ' . $e->getMessage(),
                'status' => 500,
                'data' => null
            ]);
        }
    }

   public function checkPaymentStatus(Request $request)
{
    $validator = Validator::make($request->all(), [
        'coach_id'   => 'required|exists:users,id',
        'payment_id' => 'required',
        'amount'     => 'required|numeric',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'msg'    => $validator->errors()->first(),
            'status' => 201,
            'data'   => null
        ]);
    }

    try {
        $coach = User::find($request->coach_id);
        $user  = auth()->user();

        if (!$coach) {
            return response()->json([
                'msg'    => 'Coach not found.',
                'status' => 404,
                'data'   => null
            ]);
        }

        if (!$user) {
            return response()->json([
                'msg'    => 'User not authenticated.',
                'status' => 401,
                'data'   => null
            ]);
        }

        // Retrieve Stripe payment intent
        $paymentIntent = \Stripe\PaymentIntent::retrieve($request->payment_id);

        if ($paymentIntent->status !== 'succeeded') {
            return response()->json([
                'msg'    => 'Payment not successful.',
                'status' => 400,
                'data'   => null
            ]);
        }

        // Check existing subscription
        $existingSubscription = DB::table('coach_subscriptions')
            ->where('coach_id', $coach->id)
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if ($existingSubscription && Carbon::parse($existingSubscription->plan_expire_date)->isFuture()) {
            return response()->json([
                'msg'    => 'You are already subscribed to this coach.',
                'status' => 200,
                'data'   => null
            ]);
        }

        // Subscription valid for 30 days
        $expire_date = Carbon::now()->addDays(30);

        // Create new subscription
        DB::table('coach_subscriptions')->insert([
            'coach_id'         => $coach->id,
            'user_id'          => $user->id,
            'amount'           => $request->amount,
            'admin_fee'        => $request->amount * 0.10,
            'payment_status'   => '1',
            'stripe_charge_id' => $request->payment_id,
            'plan_expire_date' => $expire_date,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        // Handle invitations
        $existingInvitation = DB::table('coach_invitations')
            ->where(function ($query) use ($user, $coach) {
                $query->where('user_id_1', $user->id)->where('user_id_2', $coach->id);
            })
            ->orWhere(function ($query) use ($user, $coach) {
                $query->where('user_id_1', $coach->id)->where('user_id_2', $user->id);
            })
            ->first();

        if ($existingInvitation) {
            DB::table('coach_invitations')
                ->where('id', $existingInvitation->id)
                ->update([
                    'from_id'          => $user->id,
                    'to_id'            => $coach->id,
                    'last_message_from'=> $user->id,
                    'last_message_to'  => $coach->id,
                    'last_message'     => 'Start your first conversation now',
                    'status'           => '2',
                    'updated_at'       => now(),
                ]);

            $invitationId = $existingInvitation->id;
        } else {
            $invitationId = DB::table('coach_invitations')->insertGetId([
                'user_id_1'        => $user->id,
                'user_id_2'        => $coach->id,
                'from_id'          => $user->id,
                'to_id'            => $coach->id,
                'last_message_from'=> $user->id,
                'last_message_to'  => $coach->id,
                'last_message'     => "Start your first conversation now",
                'status'           => '2',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            DB::table('coach_messages')->insert([
                'invitation_id' => $invitationId,
                'user_id'       => $user->id,
                'other_user_id' => $coach->id,
                'message'       => "Start your first conversation now",
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }

        return response()->json([
            'status'           => 200,
            'transaction_id'   => $request->payment_id,
            'plan_expire_date' => $expire_date,
            'msg'              => 'Payment successful.',
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'msg'    => 'Server error: ' . $e->getMessage(),
            'status' => 500,
            'data'   => null
        ]);
    }
}




    public function verifyPhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'image'   => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'msg' => $validator->errors()->first(),
                'status' => 201,
                'data' => null
            ]);
        }
    
        try {
            $user = User::find($request->user_id);
            $uploadedImage = $request->file('image');
    
            // Get photos only of the current user
            $userPhotos = DB::table('user_photos')->where('user_id', $user->id)->get();
    
            foreach ($userPhotos as $photo) {
                $existingImagePath = public_path("uploads/users/{$photo->user_id}/{$photo->image}");
    
                if (file_exists($existingImagePath) && $this->isImageMatched($uploadedImage->getRealPath(), $existingImagePath)) {
                    $user->photo_verified = 1;
    
                    // Check if user has at least 4 regular photos
                    $photoCount = DB::table('user_photos')
                        ->where('user_id', $user->id)
                        ->where('photo_type', 0)
                        ->count();
    
                    if ($photoCount >= 4) {
                        $user->is_profile_completed = 6;
                    }
    
                    $user->save();
    
                    return response()->json([
                        'msg' => 'Photo matched and verified successfully.',
                        'status' => 200,
                        'data' => $user
                    ]);
                }
            }
    
            return response()->json([
                'msg' => 'Photo does not match with any existing photos.',
                'status' => 201,
                'data' => null
            ]);
    
        } catch (\Throwable $e) {
            return response()->json([
                'msg' => 'Server error: ' . $e->getMessage(),
                'status' => 201,
                'data' => null
            ]);
        }
    }
    
    private function isImageMatched($uploadedImagePath, $existingImagePath)
    {
        $apiKey = 'FtjDmiYCWiPDBOCGGJE6Hsezw0XtVLfg';
        $apiSecret = 'D0yVgyFsT_9VDzuDZFZPeoGX_f4k4CKC';
        $url = 'https://api-us.faceplusplus.com/facepp/v3/compare';
    
        $postFields = [
            'api_key'    => $apiKey,
            'api_secret' => $apiSecret,
            'image_file1' => new \CURLFile($uploadedImagePath),
            'image_file2' => new \CURLFile($existingImagePath),
        ];
    
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
        ]);
    
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
    
        if ($error) {
            \Log::error("Face++ API Error: " . $error);
            return false;
        }
    
        $result = json_decode($response, true);
    
        if (isset($result['confidence']) && $result['confidence'] >= 80) {
            return true;
        }
    
        return false;
    }
    



    public function verifyPhotoold(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
            'user_id'        => 'required',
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
            $count = DB::table('user_photos')->where('user_id', JWTAuth::user()->id)->where('photo_type', 0)->count();
            $Udata = User::where('id', $request->user_id)->first();
            if ($count >= 4) {
            $Udata['is_profile_completed']       = 6;

            }
            
            $Udata['photo_verified']       = 1;
            if ($Udata->save()) {
                }
                $this->msg = "Photo verified successfully.";
                $this->status = 200;
                $this->data=$Udata;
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
                $today = date("Y-m-d");
                $user = JWTAuth::user();
                $like_action=$request->action;
                if ($request->action != 'dislike') {

                    
                     $like_action=$request->action;
                    

                       $subscription = DB::table('user_subscriptions')
                                ->where('user_id', $user_id)
                                ->orderBy('id', 'desc')
                                ->first();
                        $subscriptionPlan = DB::table('subscription_plans')
                                ->where('id', $subscription->plan_id)
                                ->first();

                    $startDate = $subscription ? ($subscription->expiry < $today ? $subscription->expiry : $today) : $today;

                        // Like count from start date
                        $likeCount = DB::table('likes')
                            ->where(['user_id' => $user_id, 'action' => 'like'])
                            ->whereRaw('DATE_FORMAT(`updated_at`, "%Y-%m-%d") >= ?', [$startDate])
                            ->count();

                    if (
                        $likeCount  &&
                        $likeCount >= $subscriptionPlan->match_profile &&
                        $like_action == 'like'
                    ) {
                        return response()->json([
                            'msg'    => "In the free subscription, you can like up to {$subscriptionPlan->match_profile} profiles. Subscribe to the Premium Plan now for unlimited access.",
                            'status' => 201,
                            'data'   => []
                        ]);
                    }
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
                }

              
                if ($request->action == 'like') {
                    // sendNotification
                    $notification_data = ["user_id" => $profileData->id, "type" => "ProfileLiked", "title" => "Your profile have a new like.", "description" => $userDetails->full_name . " liked your profile.", "link_id" => $userDetails['id']];
                    Helper2::sendPushNotification($profileData, $notification_data);
                } 

        if($request->action == 'dislike'){

             $subscription = DB::table('user_subscriptions')
                ->where('user_id', $user_id)
                ->orderBy('expiry', 'desc')
                ->first();

            $subscriptionPlan = DB::table('subscription_plans')
                ->where('id', $subscription->plan_id)
                ->first();

            $startDate = $subscription ? ($subscription->expiry < $today ? $subscription->expiry : $today) : $today;

            // Like count from start date
            $likeCount = DB::table('likes')
                ->where(['user_id' => $user_id, 'action' => 'dislike'])
                ->whereRaw('DATE_FORMAT(`updated_at`, "%Y-%m-%d") >= ?', [$startDate])
                ->count();
           
        
                if ($likeCount && $likeCount >= $subscriptionPlan->unmatch_profile && $like_action=='dislike') {            
                    return response()->json([
                        "msg" =>"In this subscription you can dislike like up to {$subscriptionPlan->unmatch_profile} profiles. Subscribe to Premium Plan just now for unlimited access.",
                        'status' => 201,
                        'data' => []
                    ]); 
                }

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


            }

            // Get invitations that match the criteria
                        $invitations = DB::table('invitations')
                            ->where(function ($query) use ($user_id, $request) {
                                $query->where(function ($q) use ($user_id, $request) {
                                    $q->where('from_id', $user_id)
                                    ->where('to_id', $request->react_user_id);
                                })->orWhere(function ($q) use ($user_id, $request) {
                                    $q->where('from_id', $request->react_user_id)
                                    ->where('to_id', $user_id);
                                });
                            })
                            ->whereNull('last_message_from')
                            ->get();

                        if ($invitations->isNotEmpty()) {
                            // Delete the matching invitations
                            DB::table('invitations')
                                ->where(function ($query) use ($user_id, $request) {
                                    $query->where(function ($q) use ($user_id, $request) {
                                        $q->where('from_id', $user_id)
                                        ->where('to_id', $request->react_user_id);
                                    })->orWhere(function ($q) use ($user_id, $request) {
                                        $q->where('from_id', $request->react_user_id)
                                        ->where('to_id', $user_id);
                                    });
                                })
                                ->whereNull('last_message_from')
                                ->delete();

                            }
                                //end code invitation remove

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
                    $count = DB::table('invitations')
                    ->where(function($query) use ($user_id_1, $user_id_2) {
                        $query->where('user_id_1', $user_id_1)
                              ->where('user_id_2', $user_id_2);
                    })
                    ->orWhere(function($query) use ($user_id_1, $user_id_2) {
                        $query->where('user_id_1', $user_id_2)
                              ->where('user_id_2', $user_id_1);
                    })
                    ->count();
                    if ($count == 0) {
                        DB::table('mutual')->insert(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2]);
                        $count = DB::table('invitations')->where(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2])->count();
                        if ($count == 0) {
                            DB::table('invitations')->insert(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2, 'from_id' => $user_id, 'to_id' => $request->react_user_id]);
                        }

                         // sendNotification
                        $notification_data = ["user_id" => $profileData->id, "type" => "MutualMatch", "title" => "You have a new mutual match.", "description" => "You are mutual matched with " . $userDetails->full_name . ".", "link_id" => $userDetails['id']];
                        Helper2::sendPushNotification($profileData, $notification_data);

                        $notification_data = ["user_id" => $userDetails->id, "type" => "MutualMatch", "title" => "You have a new mutual match.", "description" => "You are mutual matched with " . $profileData->full_name . ".", "link_id" => $profileData['id']];
                        Helper2::sendPushNotification($userDetails, $notification_data);
                    }
                } else {
                    DB::table('mutual')->where(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2])->delete();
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

    
    public function sendMobileRequest(Request $request)
    {

        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'invitation_id' => 'required'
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
                       $exists = DB::table('userMobile_requests')
                        ->where('from_id', $user_id)
                        ->where('to_id', $request->user_id)
                        ->where('invitation_id', $request->invitation_id)
                        ->exists();

                    if (!$exists) {
                        DB::table('userMobile_requests')->insert([
                            'from_id' => $user_id,
                            'to_id' => $request->user_id,
                            'feedback_provided' => 1,
                            'invitation_id' => $request->invitation_id,
                        ]);
                    }
                    $profileData = User::where('id', $request->user_id)->first();
                    $userDetail = User::where('id', $user_id)->first();
                    $notification_data = ["user_id" => $profileData->id, "type" => "sendMobileRequest", "title" => "Mobile number requested by " . $userDetail->full_name . ".", "description" => "Mobile number requested by " . $userDetail->full_name . ".", "link_id" => $user_id];
                    Helper2::sendPushNotification($profileData, $notification_data);
                    $this->msg = __("Mobile request send successfully.");
                    $this->status = 200;
                } catch (\Throwable $e) {
                    $this->msg = $e->getMessage();
                    $this->status = 201;
                }
                return response()->json([
                    'msg' => $this->msg,
                    'status' => $this->status,
                    'data' => []
                ]);
        }

    }

    public function shareMobileRequest(Request $request)
    {

        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'is_accepted' => 'required',
            'id' => 'required',
            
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
                  
                    
                    $profileData = User::where('id', $user_id)->first();
                    $userDetail = User::where('id', $request->user_id)->first();
                    DB::table('user_notifications')
                    ->where('id', $request->id)->update(['is_accepted' => $request->is_accepted]);
                    if($request->is_accepted==2){
                    
                        $notification_data = ["user_id" => $userDetail->id, "type" => "shareMobileRequest", "title" => "Hey, ". $profileData->full_name." has shared their mobile number with you.", "description" => "Mobile number: +".$profileData->phone_number, "link_id" => $profileData['id']];
                            Helper2::sendPushNotification($userDetail, $notification_data);

                            
                    $this->msg = __("Mobile number share request successfully.");
                    $this->data->mobile_number=$profileData->phone_number;
                    }else{
                        $notification_data = ["user_id" => $userDetail->id, "type" => "shareMobileRequestReject", "title" => "Hey, ". $profileData->full_name." has rejected mobile number request.", "description" => "Hey, ". $profileData->full_name." has rejected mobile number request", "link_id" => $profileData['id']];
                        Helper2::sendPushNotification($userDetail, $notification_data);
                        $this->msg = __("Mobile number request rejected successfully.");
                        $this->data->mobile_number='';
                    }
                    $this->status = 200;
                } catch (\Throwable $e) {
                    $this->msg = $e->getMessage();
                    $this->status = 201;
                }
                return response()->json([
                    'msg' => $this->msg,
                    'status' => $this->status,
                    'data' => $this->data
                ]);
        }

    }

    public function shareFeedback(Request $request)
    {

        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'rating' => 'required',
            'invitation_id' => 'required',
            'description' => 'required',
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

                    $exists = DB::table('user_feedbacks')
                        ->where('from_id', $user_id)
                        ->where('to_id', $request->user_id)
                        ->where('invitation_id', $request->invitation_id)
                        ->exists();

                    if (!$exists) {
                        DB::table('user_feedbacks')->insert([
                            'from_id' => $user_id,
                            'to_id' => $request->user_id,
                            'rating' => $request->rating,
                            'feedback_provided' => 1,
                            'invitation_id' => $request->invitation_id,
                            'description' => $request->description
                        ]);
                    }
                    $profileData = User::where('id', $request->user_id)->first();
                    $userDetail = User::where('id', $user_id)->first();
                     $notification_data = ["user_id" => $profileData->id, "type" => "shareFeedback", "title" => "Feedback shared by the " . $userDetail->full_name . ".", "description" => "Feedback:".$request->description."\nRating:".$request->rating , "link_id" => $profileData['id']];
                    Helper2::sendPushNotification($profileData, $notification_data);
                    $this->msg = __("Feedback shared successfully.");
                    $this->status = 200;
                } catch (\Throwable $e) {
                    $this->msg = $e->getMessage();
                    $this->status = 201;
                }
                return response()->json([
                    'msg' => $this->msg,
                    'status' => $this->status,
                    'data' => []
                ]);
        }

    }

   public function personalQuestion(Request $request)
{
    $user_id = JWTAuth::user()->id;
    $validator = Validator::make($request->all(), [
        'personal_question' => 'required|array|min:1',
        'personal_question.*' => 'required|string',
    ]);

    if ($validator->fails()) {
        $messages = $validator->messages();
        $firstMessage = $messages->first();

        return response()->json([
            'msg' => $firstMessage,
            'status' => 201,
            'data' => []
        ]);
    }

    try {
   $questions = $request->personal_question;
$other_user_id = $request->other_user_id;
$user_id = auth()->id(); 

// Delete all previous questions for this user-other_user pair
DB::table('user_questions')
    ->where('user_id', $user_id)
    ->where('other_user_id', $other_user_id)
    ->delete();

// Insert all new questions
$now = now();
$data = [];

foreach ($questions as $question) {
    $data[] = [
        'user_id' => $user_id,
        'other_user_id' => $other_user_id,
        'personal_question' => $question,
        'created_at' => $now,
        'updated_at' => $now,
    ];
}

// Bulk insert for better performance
DB::table('user_questions')->insert($data);


return response()->json([
    'msg' => __("Personalised questions added successfully."),
    'status' => 200,
    'data' => []
]);
    } catch (\Throwable $e) {
        return response()->json([
            'msg' => $e->getMessage(),
            'status' => 201,
            'data' => []
        ]);
    }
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

                $row['gift_image']   = ($row['gift_image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "giftmanager" . DIRECTORY_SEPARATOR . "thumb-" . $row['gift_image']))) ? url("/images/no-image.png") : url("/uploads/giftmanager/thumb-" . $row['gift_image']);

                //$row['countryFlag']		   = 	($row->countryFlag == '' or !File::exists(public_path("uploads".DIRECTORY_SEPARATOR."flag".DIRECTORY_SEPARATOR.'thumb-'.$row->countryFlag)))? url("/images/no-image.png"):url("/uploads/flag/thumb-".$row->countryFlag);

                $row['countryFlag']                = $this->countryFlagUrl . $row->countryFlag;
                $row['countryEmoji']                = $row->emoji;

                $mile                      =     $row->km * 0.621371;
              //  $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
              $distance                  =  round($mile).' Miles';
                $row['distance']           =     $distance;
                if (isset($allPhotosReArrange[$row->senderId])) {
                    $row->senderThumb =  ($allPhotosReArrange[$row->senderId] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $row->senderId . DIRECTORY_SEPARATOR . $allPhotosReArrange[$row->senderId]))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $row->senderId . "/" . $allPhotosReArrange[$row->senderId]);
                } else {
                    $row->senderThumb =  url("/images/user-dummy.png");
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
                    $row->gift_image = ($row['gift_image'] == '') ? url("/images/no-image.png") : url("/uploads/giftmanager/thumb-" . $row['gift_image']);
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

    public function questionListing(Request $request)
{
    $user_id = JWTAuth::user()->id;
    $other_user_id=$request->other_user_id;

    // No validation rules, so skipping unnecessary check
    try {
        // Fetch predefined questions
        $predefineQuestions = Question::where('status', 1)
            ->orderBy('name', 'asc')
             ->get();
             
        $personalQuestions = DB::table('user_questions')
            ->where('user_id', $user_id)
            ->where('other_user_id', $other_user_id)
            ->select('id', 'personal_question')
            ->orderBy('id', 'asc')
            ->get();

        $this->msg = __("Action executed successfully.");
        $this->status = 200;

        return response()->json([
            'msg' => $this->msg,
            'status' => $this->status,
            'data' => [
                'predefineQuestions' => $predefineQuestions,
                'personalQuestions' => $personalQuestions
            ]
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'msg' => $e->getMessage(),
            'status' => 500,
            'data' => []
        ]);
    }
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
                    'relationship_status'   => 'required',
                    'children_status'   => 'required',
                    'drinking'      => 'required',
                    'lifestyle_choices'       => 'required',
                  
                ]);
                break;
            case '3':
                $validator = Validator::make($request->all(), [
                    'user_id'       => 'required',
                    'ethnicity'     => 'required',
                    'user_language'     => 'required',
                    
                ]);
                break;
            case '4':
                $validator = Validator::make($request->all(), [
                    'user_id'       => 'required',
                    'address'       => 'required',
                     'diet_status'       => 'required',
                  
                  
                ]);
                break;
            case '5':
                $validator = Validator::make($request->all(), [
                    'interests' => 'required',
                  
                ]);
                break;

            default:

                $validator = Validator::make($request->all(), [
                    'user_id'       => 'required',
                    'first_name'     => 'required',
                    'dob'           => 'required',
                    'gender'        => 'required',
                    'interested_in' => 'required',
                    'height_type'   => 'required',
                    'height'        => 'required',
                    'image'         => 'nullable|image|mimes:jpeg,jpg,png,gif|max:1024',
                    'email' => [

                'nullable',

                'email',

                'min:2',

                'max:100',

                Rule::unique('users', 'email')->ignore($request->user_id),

            ],

                
         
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
                        $convertedHeight = $this->convertToFeetInches($request->height);
                        $Udata['full_name']     = $request->first_name.' '.$request->last_name;
                        $Udata['first_name']     = $request->first_name;
                        $Udata['last_name']     = $request->last_name;
                        $Udata['nick_name']     = $request->nick_name;
                        $Udata['dob']           = $request->dob;
                        $Udata['gender']        = $request->gender;
                        $Udata['interested_in'] = $request->interested_in;
                        $Udata['height_type']   = $request->height_type;
                        $Udata['height']        = $request->height;
                        $Udata['converted_height']     = $convertedHeight;
                        $Udata['email']         = $request->email;
                     

                        if (isset($request->image)) {
                            $Udata['image']         = fileUpload($request->image, '', "/uploads/users/");
                        }
                        break;

                    case '2':
                       // $Udata['religions']         = $request->religions;
                       // $Udata['looking_for']       = $request->looking_for;
                        $Udata['relationship_status'] = $request->relationship_status;
                        $Udata['children_status'] = $request->children_status;
                        $Udata['drinking']         = $request->drinking;
                        $Udata['lifestyle_choices']         = $request->lifestyle_choices;
                        $Udata['about_me']      = (isset($request->about_me) ? $request->about_me : "");
                     
                       
                     //   $Udata['workouts_id']       = $request->workout;
                        break;

                    case '3':
                        
                        $Udata['ethnicity_status']       = $request->ethnicity;
                        $Udata['user_language']       = $request->user_language;
                        $Udata['user_education']       = $request->education;
                        $Udata['user_study']       = $request->study;
                        $Udata['user_occupation']       = $request->user_occupation;
                        break;

                    case '4':
                        $Udata['work_location_country']       = $request->work_location_country;
                        $Udata['work_location_city']       = $request->work_location_city;
                        $Udata['home_town_country']       = $request->home_town_country;
                        $Udata['home_town_city']       = $request->home_town_city;
                        $Udata['religions']         = $request->religions;
                        $Udata['latitude']         = $request->latitude;
                        $Udata['longitude']         = $request->longitude;
                        $Udata['diet_status']         = $request->diet_status;
                        $Udata['address']         = $request->address;
                        break;

                    case '5':

                        $Udata['interests_id'] = $request->interests;
                        break;
                }
                if ($Udata['is_profile_completed'] != 6) {
                    $Udata['is_profile_completed'] = (isset($request->step) == 1) ? $request->step : 1;
                }
                if ($request->step == 5) {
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
            'image.*'       => 'required|image|mimes:jpeg,jpg,png,gif|max:1024',
            'photo_type'    => 'required|in:0,1'
        ]);

        if ($validator->fails()) {
            $messages = $validator->messages();
            if ($messages->count() > 0) {
                foreach ($messages->all() as $message) {
                    $this->msg = $message;
                    $this->status = 201;
                    break;
                }
            }
        } else {
            try {
                $uploadedFiles = $request->file('image');
                $userId = JWTAuth::user()->id;
                $uploadPath = "/uploads/users/" . $userId . "/";

                $uploadedImages = [];

                foreach ($uploadedFiles as $file) {

                    // Upload original image
                    $fileName = fileUpload($file, '', $uploadPath);

                    // Create thumbnail
                    resize_image(
                        $uploadPath . $fileName,
                        150,
                        150,
                        false,
                        [
                            'folder' => public_path() . $uploadPath,
                            'file' => 'thumb-' . $fileName,
                            'type' => ''
                        ]
                    );

                    // Prepare data for DB insert
                    $data = [
                        'user_id'    => $userId,
                        'image'      => $fileName,
                        'thumb'      => 'thumb-' . $fileName,
                        'photo_type' => $request->photo_type,
                        'is_primary' => 0,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];

                    // If no primary photo exists, make first uploaded photo primary
                    $hasPrimary = DB::table('user_photos')
                        ->where('user_id', $userId)
                        ->where('is_primary', 1)
                        ->exists();

                    if (!$hasPrimary) {
                        $data['is_primary'] = 1;
                    }

                    $photoId = DB::table('user_photos')->insertGetId($data);

                    $uploadedImages[] = [
                        'id'         => $photoId,
                        'is_primary' => $data['is_primary'],
                        'image'      => url($uploadPath . $data['image']),
                        'thumb'      => url($uploadPath . $data['thumb']),
                        'photo_type' => $data['photo_type'],
                    ];
                }

                // Update profile completion if needed
                $count = DB::table('user_photos')
                    ->where('user_id', $userId)
                    ->where('photo_type', 0)
                    ->count();

                $user = User::find($userId);
                if ($user->is_profile_completed < 6 && $count >= 4) {
                    if ($user->photo_verified == 1) {
                        $user->is_profile_completed = 6;
                        $user->save();

                        if (!empty($user->parent_id)) {
                            $parentDetails = User::find($user->parent_id);
                            if ($parentDetails) {
                                $notification_data = [
                                    "user_id" => $parentDetails->id,
                                    "type" => "ReferralJoined",
                                    "title" => "One of user joined with your referral code.",
                                    "description" => "One of user joined with your referral code.",
                                    "link_id" => $user->id
                                ];
                                Helper2::sendPushNotification($parentDetails, $notification_data);
                            }
                        }
                    }
                }

                $this->data = $uploadedImages;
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
            'data' => $this->data ?? []
        ]);
    }



    public function uploadPhoto_singleImage(Request $request)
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
                    if ($count >= 4) {

                        if($user->photo_verified==1){
                            $user->is_profile_completed = 6;
                            $user->save();
                                if (!empty($user->parent_id)) {
                                    $parentDetails         =     User::where('id', $user->parent_id)->first();
                                    $notification_data     = [
                                        "user_id" => $parentDetails->id, "type" => "ReferralJoined",
                                        "title" => "One of user joined with your referral code.",
                                        "description" => "One of user joined with your referral code.", "link_id" => $user->id
                                    ];
                                    Helper2::sendPushNotification($parentDetails, $notification_data);
                                }
                        

                         }

                    }

                $this->data->id = $temp;
                $this->data->is_primary = $data['is_primary'];
                $this->data->image = url('/uploads/users/' . JWTAuth::user()->id . "/" . $data['image']);
                $this->data->thumb = url('/uploads/users/' . JWTAuth::user()->id . "/" . $data['thumb']);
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

    public function uploadAudio(Request $request)
    {
        $validator = Validator::make($request->all(), [
           'audio_file' => 'required|mimes:mp3,wav,m4a,aac,ogg|max:2048',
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
                $file      = fileUpload($request->audio_file, '', "/uploads/audio/" . JWTAuth::user()->id);
                $data['audio_file'] = $file;
                $data['user_id']    = JWTAuth::user()->id;
                $temp = DB::table('user_audio')->insertGetId($data);
                $this->data->audio_file = url('/uploads/audio/' . JWTAuth::user()->id . "/" . $data['audio_file']);
                $this->msg = __("Audio file uploaded");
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
                $imagePath = public_path('uploads/users/' . JWTAuth::user()->id . '/' . $data->image);
                $thumbPath = public_path('uploads/users/' . JWTAuth::user()->id . '/' . $data->thumb);

                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }

                if (file_exists($thumbPath)) {
                    unlink($thumbPath);
                }
                // unlink('/uploads/users/' . JWTAuth::user()->id . "/" . $data->image);
                // unlink('/uploads/users/' . JWTAuth::user()->id . "/" . $data->thumb);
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
                'photo_verified',
                'users.id',
                'gender',
                'points',
                'full_name',
                'about_me',
                'dob',
                'email',
                'country',
                'height_type',
                'height',
                'interested_in',
                'body_types',
                'partner',
                'drinking',
                'looking_for',
                'users.interests_id',
                'users.country',
                'lifestyle_choices',
                'drinking',
                'address',
                'user_education',
                'user_study',
                'user_occupation',
                'country',
                'work_location_country',
                'subscription_plan',
                'work_location_city',
                'home_town_country',
                'home_town_city',
                'relationship_status',
                'children_status',
                'ethnicity_status',
                'user_language',
            )
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
                ->selectRaw("{$haversine} AS km")
                ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'users.country')
                ->leftJoin('partner', 'partner.id', '=', 'users.partner');
               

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
                    $genders = DB::table('genders')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
                    if (count($genders)) {
                        foreach ($genders as $gVal) {
                            $gVal->is_selected = ($value->gender == $gVal->id) ? 1 : 0;
                            $datagender[] = $gVal;
                        }
                    }
    
    
                    $interests_in = DB::table('genders')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
                    $interests_in_data = explode(",", $value->interested_in);
                    if (count($interests_in)) {
                        foreach ($interests_in as $val) {
                            $val->is_selected = (in_array($val->id, $interests_in_data) == 1) ? 1 : 0;
                            $interdata[] = $val;
                        }
                    }
    
                      
                    $religions = DB::table('religions')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
                    $lang_data = explode(",", $value->religions);
                    if (count($religions)) {
                        foreach ($religions as $rVal) {
                            $rVal->is_selected = (in_array($rVal->id, $lang_data) == 1) ? 1 : 0;
                            $dataReligions[] = $rVal;
                        }
                    }
                    $interests = DB::table('interests')->where('status', 1)->select('id', 'name', 'image', 'thumb')->orderBy('name', 'asc')->get()->toArray();
                    $addedInterests = explode(",", $value->interests_id);
        
                   
                    if (count($interests)) {
                        foreach ($interests as $val) {
                            $val->thumb     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . 'thumb-' . $val->image))) ? url("/images/no-image.png") : url("/uploads/interests/thumb-" . $val->image);
                            $val->image     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . $val->image))) ? url("/images/no-image.png") : url("/uploads/interests/" . $val->image);
        
        
                            $val->is_selected = (in_array($val->id, $addedInterests) == 1) ? 1 : 0;
                            $datainterest[] = $val;
                        }
                    }
                    $arr['totalJoined']        =     $value->totalJoined;
                    $arr['roomId']               =     $value->roomId;
                    $arr['user_id']            =     $value->id;
                    $arr['address']            =     $value->address;
                    $arr['full_name']          =     $value->full_name;
                    $arr['gender']       =     $datagender;
                    $arr['interested_in']       =     $interdata;
                    $arr['interests']       =     $datainterest;
                    $arr['about_me']           =     (isset($request->about_me) ? $request->about_me : "");
                    $arr['religions']       =     $dataReligions;
                    $arr['verified']              =     $value->is_verified;
                    $arr['phone_number']       =     $value->phone_number;
                    $arr['age']                  =     $value->age;
                    $arr['height_type']        =     $value->height_type;
                    $arr['height']             =     $value->height;
                    $arr['plan_id']             =     $value->subscription_plan;
                   
                    if (!empty($value->photos)) {
                        for ($i = 0; $i < count($value->photos); $i++) {
                            $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '') ? url("/images/user-dummy.png") : url("/uploads/users/" . $value->id . "/" . $value->photos[$i]['image']);
                            $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '') ? url("/images/user-dummy.png") : url("/uploads/users/" . $value->id . "/" . $value->photos[$i]['thumb']);
                        }
                    } else {
                        $value->photos         = [];
                    }
                    $arr['allPhotos']            =      $value->photos;

                    $mile                      =     $value->km * 0.621371;
                  //  $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                  $distance                  =  round($mile).' Miles';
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
    public function getMeold(Request $request)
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
                    $arr['standoutFlag']     =      ($value->standoutFlag == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "standout" . DIRECTORY_SEPARATOR . 'thumb-' . $value->standoutFlag))) ? url("/images/no-image.png") : url("/uploads/standout/thumb-" . $value->standoutFlag);
                    $arr['standoutName']     =      $value->standoutName;
                    //$arr['countryFlag']			= 	($value->countryFlag == '' or !File::exists(public_path("uploads".DIRECTORY_SEPARATOR."flag".DIRECTORY_SEPARATOR.'thumb-'.$value->countryFlag)))? url("/images/no-image.png"):url("/uploads/flag/thumb-".$value->countryFlag);

                    $arr['countryFlag']                = $this->countryFlagUrl . $value->countryFlag;
                    $arr['countryEmoji']                = $value->emoji;

                    $arr['nationality_id']        =     $value->nationality;
                    $arr['nationalityName']        =     $value->nationalityName;
                    $arr['nationality_with_interest_id']        =     $value->nationality_with_interest;
                    $arr['nationalityWithInterest']        =     $value->nationalityWithInterest;
                    if (!empty($value->photos)) {
                        for ($i = 0; $i < count($value->photos); $i++) {
                            $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '') ? url("/images/user-dummy.png") : url("/uploads/users/" . $value->id . "/" . $value->photos[$i]['image']);
                            $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '') ? url("/images/user-dummy.png") : url("/uploads/users/" . $value->id . "/" . $value->photos[$i]['thumb']);
                        }
                    } else {
                        $value->photos         = [];
                    }
                    $arr['allPhotos']            =      $value->photos;

                    $mile                      =     $value->km * 0.621371;
                   // $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                   $distance                  =  round($mile).' Miles';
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
            $userId = JWTAuth::user()->id;
            $subscription = DB::table('user_subscriptions')
                                ->where('user_id', $userId)
                                ->orderBy('id', 'desc')
                                ->first();
            Helper2::startStreak(JWTAuth::user()->id);
            $DB =  new User();

            $latitude = $request->search_latitude ?? JWTAuth::user()->latitude;
            $longitude = $request->search_longitude ?? JWTAuth::user()->longitude;
             if ($request->searchLatitude != '') {
            $latitude = $request->searchLatitude ?? JWTAuth::user()->latitude;

             }

             if ($request->searchLongitude != '') {
            $longitude = $request->searchLongitude ?? JWTAuth::user()->longitude;

             }
            
            $haversine = "(6371 * acos(
                cos(radians($latitude)) 
                * cos(radians(latitude)) 
                * cos(radians(longitude) - radians($longitude)) 
                + sin(radians($latitude)) 
                * sin(radians(latitude))
            ))";
            $DB = $DB->newQuery();


            $users = DB::table('user_blocks')->where('user_id', $userId)->selectRaw('GROUP_CONCAT(block_user_id) as user_ids')->value('user_ids');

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


             if ($request->subscription_id != '') {
                $subscription_id=$request->subscription_id;
                $subscriptionId = explode(',', $subscription_id);
                $DB->whereIn('users.subscription_plan', $subscriptionId);
            }else{
                $DB->where('users.subscription_plan', $subscription->plan_id); 
            }


           
            if ($request->lifestyle_choices != '') {
                $DB->where('lifestyle_choices', $request->lifestyle_choices);
            }

            if ($request->lifestyleChoices != '') {
                $DB->where('lifestyle_choices', $request->lifestyleChoices);
            }

            if ($request->children_status != '') {
                $DB->where('children_status', $request->children_status);
            }

            if ($request->childrenStatus != '') {
                $DB->where('children_status', $request->childrenStatus);
            }

            if ($request->relationship_status != '') {
                $DB->where('relationship_status', $request->relationship_status);
            }

             if ($request->relationshipStatus != '') {
                $DB->where('relationship_status', $request->relationshipStatus);
            }


            if ($request->drinking != '') {
                $DB->where('drinking', $request->drinking);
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
            if (!empty($request->interested_in)) {
                $interestedInArray = explode(',', $request->interested_in);
                $DB->whereIn('users.gender', $interestedInArray);
                // $DB->where(function ($query) use ($interestedInArray) {
                //     foreach ($interestedInArray as $value) {
                //         $query->orWhereRaw("FIND_IN_SET(?, gender)", [$value]);
                //     }
                // });
            }

              if (!empty($request->interestedIn)) {
                $interestedInArray = explode(',', $request->interestedIn);
                $DB->whereIn('users.gender', $interestedInArray);
            
                // $DB->where(function ($query) use ($interestedInArray) {
                //     foreach ($interestedInArray as $value) {
                //         $query->orWhereRaw("FIND_IN_SET(?, gender)", [$value]);
                //     }
                // });
            }

             if (!empty($request->diet_status)) {
                $diet_statusInArray = explode(',', $request->diet_status);
            
                $DB->where(function ($query) use ($diet_statusInArray) {
                    foreach ($diet_statusInArray as $value) {
                        $query->orWhereRaw("FIND_IN_SET(?, diet_status)", [$value]);
                    }
                });
            }


            if (!empty($request->user_language )) {
                $userLangInArray = explode(',', $request->user_language);
            
                $DB->where(function ($query) use ($userLangInArray) {
                    foreach ($userLangInArray as $langvalue) {
                        $query->orWhereRaw("FIND_IN_SET(?, user_language)", [$langvalue]);
                    }
                });
            }

            if (!empty($request->ethnicity  )) {
                $ethnicityInArray = explode(',', $request->ethnicity );
            
                $DB->where(function ($query) use ($ethnicityInArray) {
                    foreach ($ethnicityInArray as $ethvalue) {
                        $query->orWhereRaw("FIND_IN_SET(?, ethnicity_status)", [$ethvalue]);
                    }
                });
            }

            if ($request->height != '') {
                $convertedHeight = $this->convertToFeetInches($request->height);
           // die($convertedHeight);die;
                if ($convertedHeight) {
                    $DB->where('converted_height', $convertedHeight); 
                }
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
                    'subscription_plan',
                    'address'
                   
                )
                ->selectRaw("{$haversine} AS km")
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")

                ->paginate($this->paginate);


            //$queries = \DB::getQueryLog();
            //pr($queries);die;
            if ($userData->count() > 0) {


                $likes = DB::table('likes')->select('action', 'profile_id')->where('user_id', '=', $userId)->pluck('action', 'profile_id')->toArray();
                
                $this->data->current_page = $userData->currentPage();
                $this->data->last_page = $userData->lastPage();
                $this->data->next_page = ($userData->lastPage() >= ($userData->currentPage() + 1)) ? $userData->currentPage() + 1 : 0;
                $this->data->total = $userData->total();

                foreach ($userData as $key => $value) {
                    $arr['likeStatus']           =     '';
                    if (isset($likes[$value->id])) {
                        $arr['likeStatus']           =     $likes[$value->id];
                    }
                    $arr['verified']           =     $value->is_verified;
                    $arr['user_id']            =     $value->id;
                    $arr['id']            =     $value->id;
                    $arr['full_name']          =     $value->full_name;
                    $arr['dob']                =     $value->dob;
                    $arr['age']                =     $value->age;
                    $arr['address']             =     $value->address;
                    $arr['plan_id']             =     $value->subscription_plan;


                    // step 06 data

                    if (!empty($value->photos)) {
                        for ($i = 0; $i < count($value->photos); $i++) {
                            $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $value->id . DIRECTORY_SEPARATOR . $value->photos[$i]['image']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $value->id . "/" . $value->photos[$i]['image']);
                            $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $value->id . DIRECTORY_SEPARATOR . $value->photos[$i]['thumb']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $value->id . "/" . $value->photos[$i]['thumb']);
                        }
                    }

                    $arr['allPhotos']            =      $value->photos;
                    // Other
                    $mile                      = $value->km * 0.621371;

                    //$distance                  = ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                    $distance                  =  round($mile).' Miles';
                    $arr['distance']           = $distance;
                    $arr['distance_km']        = $value->km;
                    $data[]                    = $arr;
                }
            }
            $this->data->userInfo = $data;
            $this->data->unreadNotificationCount = DB::table('user_notifications')->where(['status' => 0, 'user_id' => $userId])->count();
            $this->msg    = __("messages.success");
            $this->status = 200;
        
        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data
        ]);
    }


    function convertToFeetInches($height)
{
    $height = strtolower(trim($height));

    // Check for meters
    if (str_contains($height, 'm')) {
        $height = str_replace('m', '', $height);
        $meters = floatval($height);
        $totalInches = $meters * 39.3701;
    }
    // Check for cm
    elseif (str_contains($height, 'cm')) {
        $height = str_replace('cm', '', $height);
        $cm = floatval($height);
        $totalInches = $cm * 0.393701;
    }
    // Check for feet_inches format like 5'8
    elseif (preg_match("/^(\d+)'(\d+)$/", $height, $matches)) {
        return $matches[1] . "'" . $matches[2]; // already in correct format
    } else {
        return null; // invalid format
    }

    // Convert total inches to feet + inches
    $feet = floor($totalInches / 12);
    $inches = round($totalInches % 12);

    return "{$feet}'{$inches}";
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

      public function getInvitationId(Request $request)
    {
        $user_id        =    JWTAuth::user()->id;

        $validator = Validator::make($request->all(), [
            'other_user_id' => ['required', 'exists:users,id', new ActiveUser]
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

        $invitations = DB::table('invitations')
            ->where(function ($query) use ($user_id, $request) {
                $query->where(function ($q) use ($user_id, $request) {
                    $q->where('from_id', $user_id)
                    ->where('to_id', $request->other_user_id);
                })->orWhere(function ($q) use ($user_id, $request) {
                    $q->where('from_id', $request->other_user_id)
                    ->where('to_id', $user_id);
                });
            })
            ->where('status', 2)
            ->whereNotNull('last_message_from')
            ->get();

                if ($invitations->isNotEmpty()) {
            $this->msg = __("Invitation List.");
            $this->status = 200;
            $this->data = $invitations;

                }else{
            $this->msg = __("Invitation List.");
            $this->status = 201;
            $this->data = [];
                }


                return response()->json([
                'msg' => $this->msg,
                'status' => $this->status,
                'data' => $this->data
            ]);


        }




    }
 public function availableForCall(Request $request)
    {
         $userId     =         JWTAuth::user()->id;

        DB::table('coaches')
            ->where('user_id', $userId)->update(['available_for_call' => $request->flag]);
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => []
        ]);
    }

            public function isAvailableForCall(Request $request)
            {
                // Validate required user_id
                     $validator = Validator::make($request->all(), [
                        'user_id'  => 'required|exists:coaches,user_id',
                    ]);

                    if ($validator->fails()) {
                        return response()->json([
                            'msg' => $validator->errors()->first(),
                            'status' => 201,
                            'data' => null
                        ]);
                    }

                $userId = $request->user_id;

                $coach = DB::table('coaches')
                    ->select('available_for_call')
                    ->where('user_id', $userId)
                    ->first();
                return response()->json([
                    'msg'    => __('messages.success'),
                    'status' => 200,
                    'data'   => [
                        'available_for_call' => $coach ? (bool)$coach->available_for_call : false,
                    ]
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
                    DB::table('likes')->where(['user_id' => $user_id, 'profile_id' => $request->block_user_id])->delete();
                    
                    if ($user_id < $request->block_user_id) {
                        $user_id_1        =    $user_id;
                        $user_id_2        =    $request->block_user_id;
                    } else {
                        $user_id_1        =    $request->block_user_id;
                        $user_id_2        =    $user_id;
                    }
                    DB::table('messages')
                    ->where(function ($query) use ($user_id_1, $user_id_2) {
                        $query->where('user_id', $user_id_1)
                            ->where('other_user_id', $user_id_2);
                    })
                    ->orWhere(function ($query) use ($user_id_1, $user_id_2) {
                        $query->where('user_id', $user_id_2)
                            ->where('other_user_id', $user_id_1);
                    })
                    ->delete();

                    DB::table('mutual')->where(['user_id_1' => $user_id_1, 'user_id_2' => $user_id_2])->delete();
                   
                $userDetails = User::where('id', $user_id)->first();
                $profileData = User::where('id', $request->block_user_id)->first();

                
                // Get invitations that match the criteria
                        $invitations = DB::table('invitations')
                            ->where(function ($query) use ($user_id, $request) {
                                $query->where(function ($q) use ($user_id, $request) {
                                    $q->where('from_id', $user_id)
                                    ->where('to_id', $request->block_user_id);
                                })->orWhere(function ($q) use ($user_id, $request) {
                                    $q->where('from_id', $request->block_user_id)
                                    ->where('to_id', $user_id);
                                });
                            })
                            ->where('status', 2)
                            ->whereNull('last_message_from')
                            ->get();
                                DB::table('invitations')
                                ->where(function ($query) use ($user_id, $request) {
                                    $query->where(function ($q) use ($user_id, $request) {
                                        $q->where('from_id', $user_id)
                                        ->where('to_id', $request->block_user_id);
                                    })->orWhere(function ($q) use ($user_id, $request) {
                                        $q->where('from_id', $request->block_user_id)
                                        ->where('to_id', $user_id);
                                    });
                                })
                                ->delete();
                        if ($invitations->isNotEmpty()) {
                            // Delete the matching invitations
                            // Send notification
                            $notification_data = [
                                "user_id" => $profileData->id,
                                "type" => "userBlocked",
                                "title" => "Your invitaion has been cancelled.",
                                "description" => "Your invitaion has been cancelled.",
                                "link_id" => $userDetails['id']
                            ];

                            Helper2::sendPushNotification($profileData, $notification_data);
                        }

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

    public function getSubscribedCoachList(Request $request)
    {
        \DB::connection()->enableQueryLog();

        if (empty(JWTAuth::user()->latitude)) {
            JWTAuth::user()->latitude = 0;
        }
        if (empty(JWTAuth::user()->longitude)) {
            JWTAuth::user()->longitude = 0;
        }

        $userId = JWTAuth::user()->id;

        // Get coach IDs you have subscribed to
       $subscribedCoachIds = DB::table('coach_subscriptions')
                    ->where('user_id', $userId)
                    ->where('payment_status', 1)
                    ->where('plan_expire_date', '>', now())
                    ->pluck('coach_id')
                    ->toArray();

        $haversine = "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
                    * cos(radians(latitude))
                    * cos(radians(longitude) - radians(" . JWTAuth::user()->longitude . "))
                    + sin(radians(" . JWTAuth::user()->latitude . "))
                    * sin(radians(latitude))))";

        $coachesQuery = User::whereIn('users.id', $subscribedCoachIds)
            ->where('coaches.status', 2)
            ->where('users.onboard_complete', 1)
            ->join('coaches', 'coaches.user_id', '=', 'users.id')
            ->leftJoin('looking_for', 'looking_for.id', '=', 'users.looking_for')
            ->select(
                'users.id',
                'users.full_name',
                'users.email',
                'users.phone_number',
                'users.about_me',
                'users.dob',
                'users.gender',
                'users.height',
                'users.height_type',
                'users.address',
                'users.user_education',
                'users.user_study',
                 'users.is_online',
                'users.interested_in',
                'users.points',
                'users.onboard_complete',
                'users.status as user_status',
                'users.referral_code',
                'users.is_verified',
                'coaches.status as coachStatus',
                'coaches.specialization',
                'coaches.bio',
                'coaches.amount',
                'coaches.available_for_call',
                'coaches.profile_completed as coach_profile_completed'
            )
            ->selectRaw("TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age")
            ->selectRaw("{$haversine} AS km")
            ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'like') as `likes_count`")
            ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'dislike') as `dislike_count`")
            ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'superlike') as `superlike_count`");

        // --- Search by full_name or specialization ---
        if ($request->has('search') && trim($request->search) != '') {
            $search = trim($request->search);
            $coachesQuery->where(function ($query) use ($search) {
                $query->where('users.full_name', 'like', "%{$search}%")
                    ->orWhere(function ($q) use ($search) {
                        $specializationIds = DB::table('specializations')
                            ->where('name', 'like', "%{$search}%")
                            ->pluck('id')
                            ->toArray();
                        if (!empty($specializationIds)) {
                            foreach ($specializationIds as $id) {
                                $q->orWhereRaw("FIND_IN_SET(?, coaches.specialization)", [$id]);
                            }
                        }
                    });
            });
        }
        // --- End search ---

        $coaches = $coachesQuery->paginate($this->paginate);

        $coachList = [];
        if ($coaches->count() > 0) {
            $this->data->current_page = $coaches->currentPage();
            $this->data->last_page = $coaches->lastPage();
            $this->data->next_page = ($coaches->lastPage() >= ($coaches->currentPage() + 1)) ? $coaches->currentPage() + 1 : 0;
            $this->data->total = $coaches->total();
            foreach ($coaches as $coach) {
                $mile = $coach->km * 0.621371;
                $distance = round($mile) . ' Miles';

                $subscribers_count = DB::table('coach_subscriptions')->where('coach_id', $coach->id)->count();

                $dataSpecialization = [];
                $specializations = DB::table('specializations')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
                $specializations_datas = explode(",", $coach->specialization);
                if (count($specializations_datas)) {
                    foreach ($specializations as $val) {
                        $val->is_selected = (in_array($val->id, $specializations_datas) == 1) ? 1 : 0;
                        $dataSpecialization[] = $val;
                    }
                }

                $likeStatus = DB::table('likes')->where(['user_id' => $userId, 'profile_id' => $coach->id])->value('action');
                if (!empty($coach->photos)) {
                    for ($i = 0; $i < count($coach->photos); $i++) {
                        $coach->photos[$i]['image'] =  ($coach->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['image']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['image']);
                        $coach->photos[$i]['thumb'] =  ($coach->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['thumb']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['thumb']);
                    }
                }
                $ratings = CoachRating::with('user:id,full_name')
                        ->where('coach_id', $coach->id)
                        ->latest()
                        ->get();

                $user_rating = CoachRating::where('coach_id', $coach->id)
                    ->where('user_id', $userId)
                    ->value('rating');

                $average = CoachRating::where('coach_id', $coach->id)->avg('rating');
                $expire_date=    DB::table('coach_subscriptions')
                    ->where('user_id', $userId)
                    ->where('coach_id', $coach->id)
                    ->where('payment_status', 1)
                    ->orderBy('id', 'desc')
                    ->value('plan_expire_date');
                $already_subscribed = 0;
                if ($expire_date && strtotime($expire_date) > time()) {
                    $already_subscribed = 1;
                }
        $coachdata = User::findOrFail($coach->id);
        $user = auth()->user();
        $existingInvitation = DB::table('coach_invitations')
                    ->where(function ($query) use ($user, $coachdata) {
                        $query->where('user_id_1', $user->id)->where('user_id_2', $coachdata->id);
                    })
                    ->orWhere(function ($query) use ($user, $coachdata) {
                        $query->where('user_id_1', $coachdata->id)->where('user_id_2', $user->id);
                    })
                    ->first();

                             $invitationId=0;
                            $inviteStatus=0;
                            $from_id=0;
                            $to_id=0;
                          if ($existingInvitation) {
                            $invitationId=$existingInvitation->id;
                            $from_id=$existingInvitation->from_id;
                            $to_id=$existingInvitation->to_id;
                            $inviteStatus=$existingInvitation->status;
                          }

                $coachList[] = [
                    'user_id'                 => $coach->id,
                    'full_name'              => $coach->full_name,
                    'email'                  => $coach->email,
                    'phone_number'           => $coach->phone_number,
                    'about_me'               => $coach->about_me,
                    'user_rating'            => $user_rating ?? null,
                    'dob'                    => $coach->dob,
                    'is_online'              => $coach->is_online,
                    'invitationId'           => $invitationId,
                    'from_id'                => $from_id,
                    'to_id'                  => $to_id,
                    'inviteStatus'           => $inviteStatus,
                    'age'                    => $coach->age,
                    'gender'                 => $coach->gender,
                    'height'                 => $coach->height,
                    'height_type'            => $coach->height_type,
                    'address'                => $coach->address,
                    'user_education'         => $coach->user_education,
                    'user_study'             => $coach->user_study,
                    'points'                 => $coach->points,
                    'referral_code'          => $coach->referral_code,
                    'verified'               => $coach->is_verified,
                    'user_status'            => $coach->user_status,
                    'coach_status'           => $coach->coachStatus ?? 0,
                    'coach_profile_completed'=> $coach->coach_profile_completed ?? 0,
                    'available_for_call'     => $coach->available_for_call,
                    'subscribers_count'      => $subscribers_count,
                    'coach_bio'              => $coach->bio,
                    'coach_fees'             => $coach->amount,
                    'likes_count'            => $coach->likes_count,
                    'dislike_count'          => $coach->dislike_count,
                    'subscription_expiry_date' => $expire_date,
                    'already_subscribed'     => $already_subscribed,
                    'average_rating'         => round($average, 2),
                    'total_ratings'          => $ratings->count(),
                    'distance'               => $distance,
                    'specialization'         => $dataSpecialization,
                    'likeStatus'             => $likeStatus ?? '',
                    'allPhotos'              => $coach->photos,
                ];
            }
        }

        $this->data->coachList = $coachList;
        $this->msg    = __("messages.success");
        $this->status = 200;

        return response()->json([
            'msg'    => $this->msg,
            'status' => $this->status,
            'data'   => $this->data,
        ]);
    }

    public function getCoachList(Request $request)
{
    \DB::connection()->enableQueryLog();

    if (empty(JWTAuth::user()->latitude)) {
        JWTAuth::user()->latitude = 0;
    }
    if (empty(JWTAuth::user()->longitude)) {
        JWTAuth::user()->longitude = 0;
    }

    $haversine = "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
                 * cos(radians(latitude))
                 * cos(radians(longitude) - radians(" . JWTAuth::user()->longitude . "))
                 + sin(radians(" . JWTAuth::user()->latitude . "))
                 * sin(radians(latitude))))";

    $userId = JWTAuth::user()->id;

    $coachesQuery = User::where('coaches.status', 2)
        ->where('users.onboard_complete', 1)
        ->join('coaches', 'coaches.user_id', '=', 'users.id')
        ->leftJoin('looking_for', 'looking_for.id', '=', 'users.looking_for')
        ->select(
            'users.id',
            'users.full_name',
            'users.email',
            'users.phone_number',
            'users.about_me',
            'users.dob',
            'users.is_online',
            'users.gender',
            'users.height',
            'users.height_type',
            'users.address',
            'users.user_education',
            'users.user_study',
            'users.interested_in',
            'users.points',
            'users.onboard_complete',
            'users.status as user_status',
            'users.referral_code',
            'users.is_verified',
            'coaches.status as coachStatus',
            'coaches.specialization',
            'coaches.bio',
            'coaches.amount',
            'coaches.available_for_call',
            'coaches.profile_completed as coach_profile_completed'
        )
        ->selectRaw("TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age")
        ->selectRaw("{$haversine} AS km")
        ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'like') as `likes_count`")
        ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'dislike') as `dislike_count`")
        ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'superlike') as `superlike_count`");

    // --- Search by full_name or specialization ---
    if ($request->has('search') && trim($request->search) != '') {
      
        $search = trim($request->search);
        $coachesQuery->where(function ($query) use ($search) {
            $query->where('users.full_name', 'like', "%{$search}%")
                ->orWhere(function ($q) use ($search) {
                    // Search in specialization names
                    $specializationIds = DB::table('specializations')
                        ->where('name', 'like', "%{$search}%")
                        ->pluck('id')
                        ->toArray();

                    if (!empty($specializationIds)) {
                        foreach ($specializationIds as $id) {
                            $q->orWhereRaw(
                                "FIND_IN_SET(?, REPLACE(coaches.specialization, ' ', ''))",
                                [$id]
                            );
                        }
                    }
                });
        });
    }

    $coaches = $coachesQuery->paginate($this->paginate);

    $coachList = [];
    if ($coaches->count() > 0) {
        $this->data->current_page = $coaches->currentPage();
        $this->data->last_page = $coaches->lastPage();
        $this->data->next_page = ($coaches->lastPage() >= ($coaches->currentPage() + 1)) ? $coaches->currentPage() + 1 : 0;
        $this->data->total = $coaches->total();
        foreach ($coaches as $coach) {
            $mile = $coach->km * 0.621371;
            $distance = round($mile) . ' Miles';

            $subscribers_count = DB::table('coach_subscriptions')->where('coach_id', $coach->id)->count();

            $dataSpecialization = [];
            $specializations = DB::table('specializations')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $specializations_datas = explode(",", $coach->specialization);
            if (count($specializations_datas)) {
                foreach ($specializations as $val) {
                    $val->is_selected = (in_array($val->id, $specializations_datas) == 1) ? 1 : 0;
                    $dataSpecialization[] = $val;
                }
            }

            $likeStatus = DB::table('likes')->where(['user_id' => $userId, 'profile_id' => $coach->id])->value('action');
            // if (!empty($coach->photos)) {
            //     for ($i = 0; $i < count($coach->photos); $i++) {
            //         $coach->photos[$i]['image'] =  ($coach->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['image']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['image']);
            //         $coach->photos[$i]['thumb'] =  ($coach->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['thumb']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['thumb']);
            //     }
            // }
               if (!empty($coach->photos)) {
                    
                    for ($i = 0; $i < count($coach->photos); $i++) {

                        $coach->photos[$i]['image'] =  ($coach->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['image']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['image']);

                        $coach->photos[$i]['thumb'] =  ($coach->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['thumb']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['thumb']);
                    }
                }
                
            $ratings = CoachRating::with('user:id,full_name')
                    ->where('coach_id', $coach->id)
                    ->latest()
                    ->get();

    $user_rating = CoachRating::where('coach_id', $coach->id)
    ->where('user_id', $userId)
    ->value('rating');

            $average = CoachRating::where('coach_id', $coach->id)->avg('rating');
            $expire_date=    DB::table('coach_subscriptions')
                ->where('user_id', JWTAuth::user()->id)
                ->where('coach_id', $coach->id)
                ->where('payment_status', 1)
                ->orderBy('id', 'desc')
                ->value('plan_expire_date');
            $already_subscribed = 0;
            if ($expire_date && strtotime($expire_date) > time()) {
                $already_subscribed = 1;
            }

            $coachdata = User::findOrFail($coach->id);
        $user = auth()->user();

        $existingInvitation = DB::table('coach_invitations')
                    ->where(function ($query) use ($user, $coachdata) {
                        $query->where('user_id_1', $user->id)->where('user_id_2', $coachdata->id);
                    })
                    ->orWhere(function ($query) use ($user, $coachdata) {
                        $query->where('user_id_1', $coachdata->id)->where('user_id_2', $user->id);
                    })
                    ->first();
                            $invitationId=0;
                            $inviteStatus=0;
                            $from_id=0;
                            $to_id=0;
                          if ($existingInvitation) {
                            $invitationId=$existingInvitation->id;
                            $from_id=$existingInvitation->from_id;
                            $to_id=$existingInvitation->to_id;
                            $inviteStatus=$existingInvitation->status;
                          }

            $coachList[] = [
                'user_id'                 => $coach->id,
                'full_name'              => $coach->full_name,
                'email'                  => $coach->email,
                'phone_number'           => $coach->phone_number,
                'about_me'               => $coach->about_me,
                'user_rating'            => $user_rating ?? null,
                'dob'                    => $coach->dob,
                'is_online'              => $coach->is_online,
                'invitationId'           => $invitationId,
                'from_id'                => $from_id,
                'to_id'                  => $to_id,
                'inviteStatus'           => $inviteStatus,
                'age'                    => $coach->age,
                'gender'                 => $coach->gender,
                'height'                 => $coach->height,
                'height_type'            => $coach->height_type,
                'address'                => $coach->address,
                'user_education'         => $coach->user_education,
                'user_study'             => $coach->user_study,
                'points'                 => $coach->points,
                'referral_code'          => $coach->referral_code,
                'verified'               => $coach->is_verified,
                'user_status'            => $coach->user_status,
                'coach_status'           => $coach->coachStatus ?? 0,
                'coach_profile_completed'=> $coach->coach_profile_completed ?? 0,
                'available_for_call'     => $coach->available_for_call,
                'subscribers_count'      => $subscribers_count,
                'coach_bio'              => $coach->bio,
                'coach_fees'             => $coach->amount,
                'likes_count'            => $coach->likes_count,
                'dislike_count'          => $coach->dislike_count,
                'subscription_expiry_date'                 => $expire_date,
                'already_subscribed'                 => $already_subscribed,
                'average_rating' => round($average, 2),
                'total_ratings' => $ratings->count(),
                'distance'               => $distance,
                'specialization'         => $dataSpecialization,
                'likeStatus'             => $likeStatus ?? '',
                'allPhotos'              => $coach->photos,
            ];
        }
    }

    $this->data->coachList = $coachList;
    $this->msg    = __("messages.success");
    $this->status = 200;

    return response()->json([
        'msg'    => $this->msg,
        'status' => $this->status,
        'data'   => $this->data,
    ]);
}

   public function getCoachListold(Request $request)
{
    \DB::connection()->enableQueryLog();

    if (empty(JWTAuth::user()->latitude)) {
        JWTAuth::user()->latitude = 0;
    }
    if (empty(JWTAuth::user()->longitude)) {
        JWTAuth::user()->longitude = 0;
    }

    $haversine = "(6371 * acos(cos(radians(" . JWTAuth::user()->latitude . "))
                 * cos(radians(latitude))
                 * cos(radians(longitude) - radians(" . JWTAuth::user()->longitude . "))
                 + sin(radians(" . JWTAuth::user()->latitude . "))
                 * sin(radians(latitude))))";

    $userId = JWTAuth::user()->id;

    $coaches = User::where('coaches.status', 2)->where('users.onboard_complete', 1)
        ->join('coaches', 'coaches.user_id', '=', 'users.id')
        ->leftJoin('looking_for', 'looking_for.id', '=', 'users.looking_for')
        ->select(
            'users.id',
            'users.full_name',
            'users.email',
            'users.phone_number',
            'users.about_me',
            'users.dob',
            'users.gender',
            'users.height',
            'users.height_type',
            'users.address',
            'users.user_education',
            'users.user_study',
            'users.interested_in',
            'users.points',
            'users.onboard_complete',
            'users.status as user_status',
            'users.referral_code',
            'users.is_verified',
            'coaches.status as coachStatus',
            'coaches.specialization',
            'coaches.bio',
            'coaches.amount',
            'coaches.available_for_call',
            'coaches.profile_completed as coach_profile_completed'
        )
        ->selectRaw("TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age")
        ->selectRaw("{$haversine} AS km")
        ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'like') as `likes_count`")
        ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'dislike') as `dislike_count`")
        ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'superlike') as `superlike_count`")
        ->paginate($this->paginate);

    $coachList = [];
 if ($coaches->count() > 0) {
    
    $this->data->current_page = $coaches->currentPage();
    $this->data->last_page = $coaches->lastPage();
    $this->data->next_page = ($coaches->lastPage() >= ($coaches->currentPage() + 1)) ? $coaches->currentPage() + 1 : 0;
    $this->data->total = $coaches->total();
    foreach ($coaches as $coach) {
        $mile = $coach->km * 0.621371;
        $distance = round($mile) . ' Miles';

        $subscribers_count = DB::table('coach_subscriptions')->where('coach_id', $coach->id)->count();

            $dataSpecialization = [];
            $specializations = DB::table('specializations')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
                    $specializations_datas = explode(",", $coach->specialization);
                    if (count($specializations_datas)) {
                        foreach ($specializations as $val) {
                            $val->is_selected = (in_array($val->id, $specializations_datas) == 1) ? 1 : 0;
                            $dataSpecialization[] = $val;
                        }
                    }

        $likeStatus = DB::table('likes')->where(['user_id' => $userId, 'profile_id' => $coach->id])->value('action');
        if (!empty($coach->photos)) {
                    for ($i = 0; $i < count($coach->photos); $i++) {

                        $coach->photos[$i]['image'] =  ($coach->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['image']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['image']);

                        $coach->photos[$i]['thumb'] =  ($coach->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $coach->id . DIRECTORY_SEPARATOR . $coach->photos[$i]['thumb']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $coach->id . "/" . $coach->photos[$i]['thumb']);
                    }
                }
                $ratings = CoachRating::with('user:id,full_name')
                        ->where('coach_id', $coach->id)
                        ->latest()
                        ->get();

            $average = CoachRating::where('coach_id', $coach->id)->avg('rating');
                  $expire_date=    DB::table('coach_subscriptions')
                    ->where('user_id', JWTAuth::user()->id)
                    ->where('payment_status', 1)
                    ->where('coach_id', $coach->id)
                    ->orderBy('id', 'desc')
                    ->value('plan_expire_date');
                    $already_subscribed = 0;
                    if ($expire_date && strtotime($expire_date) > time()) {
                        $already_subscribed = 1;
                    }
               
                    pr($coach);die;
        $coachList[] = [
            'user_id'                 => $coach->id,
            'full_name'              => $coach->full_name,
            'email'                  => $coach->email,
            'phone_number'           => $coach->phone_number,
            'about_me'               => $coach->about_me,
            'dob'                    => $coach->dob,
            'age'                    => $coach->age,
            'gender'                 => $coach->gender,
            'height'                 => $coach->height,
            'height_type'            => $coach->height_type,
            'address'                => $coach->address,
            'user_education'         => $coach->user_education,
            'user_study'             => $coach->user_study,
            'points'                 => $coach->points,
            'referral_code'          => $coach->referral_code,
            'verified'               => $coach->is_verified,
            'user_status'            => $coach->user_status,
            'coach_status'           => $coach->coachStatus ?? 0,
            'coach_profile_completed'=> $coach->coach_profile_completed ?? 0,
            'available_for_call'     => $coach->available_for_call,
            'subscribers_count'      => $subscribers_count,
            'coach_bio'              => $coach->bio,
            'coach_fees'             => $coach->amount,
            'likes_count'            => $coach->likes_count,
            'dislike_count'          => $coach->dislike_count,
            'subscription_expiry_date'                 => $expire_date,
            'already_subscribed'                 => $already_subscribed,
            'average_rating' => round($average, 2),
            'total_ratings' => $ratings->count(),
            'ratings' => $ratings,
            
            'distance'               => $distance,
            'specialization'         => $dataSpecialization,
            'likeStatus'             => $likeStatus ?? '',
            'allPhotos'              => $coach->photos, // Add if required
        ];
       
    }

    }
      

    $this->data->coachList = $coachList;
    $this->msg    = __("messages.success");
    $this->status = 200;

    return response()->json([
        'msg'    => $this->msg,
        'status' => $this->status,
        'data'   => $this->data,
    ]);
}


    public function viewCoachProfile(Request $request)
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
                    'height_type',
                    'height',
                    'interested_in',
                    'religions',
                    'drinking',
                   'looking_for',
                    'looking_for.name as lookingForName',
                    'lifestyle_choices',
                    'users.interests_id',
                    'users.status as user_status',
                    'referral_code',
                    'address',
                    'user_education',
                    'user_study',
                    'user_occupation',
                    'is_online',
                     'users.stripe_account_id',
                    'country',
                    'diet_status',
                    'work_location_country',
                    'work_location_city',
                    'home_town_country',
                    'home_town_city',
                    'relationship_status',
                    'children_status',
                    'ethnicity_status',
                    'user_language',
                    'users.onboard_complete',
                    'subscription_plan',
                    'coaches.status as coachStatus',
                    'coaches.specialization',
                    'coaches.bio',
                    'coaches.amount',
                    'coaches.available_for_call',
                    'coaches.profile_completed as coach_profile_completed',

                )
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
                ->selectRaw("{$haversine} AS km")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'like') as `likes_count`")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'dislike') as `dislike_count`")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'superlike') as `superlike_count`")
                ->leftJoin('looking_for', 'looking_for.id', '=', 'users.looking_for')
                ->leftJoin('coaches', 'coaches.user_id', '=', 'users.id')
                ->first();

                

            if ($value) {

                $genders = DB::table('genders')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
                if (count($genders)) {
                    foreach ($genders as $gVal) {
                        $gVal->is_selected = ($value->gender == $gVal->id) ? 1 : 0;
                        $datagender[] = $gVal;
                    }
                }

               if (!empty($value->stripe_account_id)) {
                 $user = auth()->user();
                $account = Account::retrieve($value->stripe_account_id);

                $isComplete = (
                    $account->details_submitted &&
                    isset($account->capabilities['transfers']) &&
                    $account->capabilities['transfers'] === 'active'
                );

                $user->onboard_complete = $isComplete ? 1 : 0;
                $user->save();
            }

            $subscribers_count = DB::table('coach_subscriptions')->where('coach_id', $request->user_id)->count();

        $dataSpecialization = [];
            $specializations = DB::table('specializations')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
                    $specializations_datas = explode(",", $value->specialization);
                    if (count($specializations_datas)) {
                        foreach ($specializations as $val) {
                            $val->is_selected = (in_array($val->id, $specializations_datas) == 1) ? 1 : 0;
                            $dataSpecialization[] = $val;
                        }
                    }
        $ratings = CoachRating::with('user:id,full_name')
                    ->where('coach_id', $request->user_id)
                    ->latest()
                    ->get();
    $user_rating = CoachRating::where('coach_id', $request->user_id)
    ->where('user_id',JWTAuth::user()->id)
    ->value('rating');


        $average = CoachRating::where('coach_id', $request->user_id)->avg('rating');
        $expire_date=    DB::table('coach_subscriptions')
                    ->where('user_id', JWTAuth::user()->id)
                    ->where('payment_status', 1)
                    ->where('coach_id',$request->user_id)
                    ->orderBy('id', 'desc')
                    ->value('plan_expire_date');
                    $already_subscribed = 0;
                    if ($expire_date && strtotime($expire_date) > time()) {
                        $already_subscribed = 1;
                    }
                $coach = User::findOrFail($request->user_id);
                 $user = auth()->user();

             $existingInvitation = DB::table('coach_invitations')
                    ->where(function ($query) use ($user, $coach) {
                        $query->where('user_id_1', $user->id)->where('user_id_2', $coach->id);
                    })
                    ->orWhere(function ($query) use ($user, $coach) {
                        $query->where('user_id_1', $coach->id)->where('user_id_2', $user->id);
                    })
                    ->first();

                             $invitationId=0;
                            $inviteStatus=0;
                            $from_id=0;
                            $to_id=0;
                          if ($existingInvitation) {
                            $invitationId=$existingInvitation->id;
                            $from_id=$existingInvitation->from_id;
                            $to_id=$existingInvitation->to_id;
                            $inviteStatus=$existingInvitation->status;
                          }
                    
                $arr['invitationId']            =     $invitationId;
                $arr['from_id']            =     $from_id;
                $arr['to_id']            =     $to_id;
                $arr['inviteStatus']            =     $inviteStatus;
                $arr['countryName']            =     $value->countryName;
                $arr['countryFlag']                = $this->countryFlagUrl . $value->countryFlag;
                $arr['countryEmoji']                = $value->emoji;
                $arr['notification_status']       =     $value->notification_status;
                $arr['user_id']            =     $value->id;
                $arr['full_name']          =     $value->full_name;
                $arr['dating_coach_status']          =     $value->coachStatus ?? 0;
                $arr['coach_profile_completed']          =     $value->coach_profile_completed ?? 0;
                $arr['available_for_call']          =     $value->available_for_call;
                $arr['subscribers_count']            =     $subscribers_count;
                $arr['subscription_expiry_date']            = $expire_date;
                $arr['already_subscribed']  = $already_subscribed;

                $arr['coach_bio']          =     $value->bio;
                $arr['is_online']          =     $value->is_online;
                $arr['onboard_complete']          =     $value->onboard_complete;
                $arr['coach_fees']          =     $value->amount;
                $arr['email']                =     $value->email;
                $arr['phone_number']       =     $value->phone_number;
                $arr['address']            = $value->address;
                $arr['dob']               = $value->dob;
                $arr['user_education']            = $value->user_education;
                $arr['user_study']            = $value->user_study;
                $arr['age']                =     $value->age;
                $arr['verified']           =     $value->is_verified;
                $arr['height_type']        =     $value->height_type;
                $arr['height']             =     $value->height;
                $arr['about_me']           =     $value->about_me;
                $arr['points']                =     $value->points;
                $arr['referral_code']                =     $value->referral_code;
                $arr['user_status']                =     $value->user_status;
                $arr['specialization']            =     $dataSpecialization;
                $arr['average_rating']            = round($average, 2);
                $arr['total_ratings']             = $ratings->count();
                $arr['user_rating']             = $user_rating ?? null;
                      
                if (!empty($value->photos)) {
                    
                    for ($i = 0; $i < count($value->photos); $i++) {

                        $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $request->user_id . DIRECTORY_SEPARATOR . $value->photos[$i]['image']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $request->user_id . "/" . $value->photos[$i]['image']);

                        $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $request->user_id . DIRECTORY_SEPARATOR . $value->photos[$i]['thumb']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $request->user_id . "/" . $value->photos[$i]['thumb']);
                    }
                }
                $arr['allPhotos']            =      $value->photos;
                $mile                      =     $value->km * 0.621371;
                $distance                  =  round($mile).' Miles';
                $arr['likes_count']        =     $value->likes_count;
                $arr['dislike_count']      =     $value->dislike_count;
                $arr['superlike_count']        =     $value->superlike_count;

                $arr['distance']           =     $distance;

                $likeStatus                   =     DB::table('likes')->where(['user_id' => $userId, 'profile_id' => $request->user_id])->first();
                $arr['likeStatus']         =    '';
                if (!empty($likeStatus)) {
                    $arr['likeStatus']     =     $likeStatus->action;
                }

             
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
                    'height_type',
                    'height',
                    'interested_in',
                    'religions',
                    'drinking',
                   'looking_for',
                    'looking_for.name as lookingForName',
                    'lifestyle_choices',
                    'users.interests_id',
                    'users.status as user_status',
                    'referral_code',
                    'address',
                    'user_education',
                    'user_study',
                    'user_occupation',
                    'country',
                    'diet_status',
                    'work_location_country',
                    'work_location_city',
                    'home_town_country',
                    'home_town_city',
                    'relationship_status',
                    'children_status',
                    'ethnicity_status',
                    'user_language',
                    'subscription_plan',
                    'connect_countrys.name as countryName',
                    'connect_countrys.image as countryFlag',
                    'connect_countrys.emoji',
                    'coaches.status as coachStatus',
                    'coaches.profile_completed as coach_profile_completed',

                )
                ->selectRaw("TIMESTAMPDIFF(YEAR,dob,CURDATE()) AS age")
                ->selectRaw("{$haversine} AS km")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'like') as `likes_count`")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'dislike') as `dislike_count`")
                ->selectRaw("(select count(*) from `likes` where `users`.`id` = `likes`.`profile_id` and `action` = 'superlike') as `superlike_count`")
                ->leftJoin('looking_for', 'looking_for.id', '=', 'users.looking_for')
                ->leftJoin('connect_countrys', 'connect_countrys.id', '=', 'users.country')
                ->leftJoin('coaches', 'coaches.user_id', '=', 'users.id')
                ->first();

            if ($value) {

                //DB::table('likes')->select('action', 'profile_id')->where('user_id','=',$userId)->where('profile_id','=',$request->user_id)->pluck('action', 'profile_id')->toArray();
              
                $interests = DB::table('interests')->select('id', 'name', 'image')->get()->toArray();
               
              
                if (!empty($interests)) {
                    foreach ($interests as $row) {
                        $interestsx[$row->id] = $row;
                    }
                }
             

                $muttualCount             =     DB::table('mutual')
                    ->where(function ($q) use ($userId, $request) {
                        $q->whereRaw("user_id_1 = '{$userId}'")->orWhereRaw("user_id_2 = '{$userId}'");
                    })->count();
                $drinking = DB::table('drinking')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
                if (count($drinking)) {
                    foreach ($drinking as $dVal) {
                        $dVal->is_selected = ($value->drinking == $dVal->id) ? 1 : 0;
                        $dataDrinking[] = $dVal;
                    }
                }

                $genders = DB::table('genders')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
                if (count($genders)) {
                    foreach ($genders as $gVal) {
                        $gVal->is_selected = ($value->gender == $gVal->id) ? 1 : 0;
                        $datagender[] = $gVal;
                    }
                }
                $relationships = DB::table('relationships')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
                if (count($relationships)) {
                    foreach ($relationships as $relVal) {
                        $relVal->is_selected = ($value->relationship_status == $relVal->id) ? 1 : 0;
                        $relationship_data[] = $relVal;
                    }
                }
                $childrens = DB::table('children_data')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
                if (count($childrens)) {
                    foreach ($childrens as $celVal) {
                        $celVal->is_selected = ($value->children_status == $celVal->id) ? 1 : 0;
                        $children_data[] = $celVal;
                    }
                }

                $interests_in = DB::table('genders')->where('status', 1)->select('id', 'name')->orderBy('id', 'asc')->get()->toArray();
            $interests_in_data = explode(",", $value->interested_in);
            if (count($interests_in)) {
                foreach ($interests_in as $val) {
                    $val->is_selected = (in_array($val->id, $interests_in_data) == 1) ? 1 : 0;
                    $interdata[] = $val;
                }
            }
            $ethnicitys = DB::table('ethnicitys')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $ethnicitys_data = explode(",", $value->ethnicity_status);
            if (count($ethnicitys)) {
                foreach ($ethnicitys as $val) {
                    $val->is_selected = (in_array($val->id, $ethnicitys_data) == 1) ? 1 : 0;
                    $eth_data[] = $val;
                }
            }

            $userlanguage = DB::table('languages')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $lang_data = explode(",", $value->user_language);
            if (count($userlanguage)) {
                foreach ($userlanguage as $val) {
                    $val->is_selected = (in_array($val->id, $lang_data) == 1) ? 1 : 0;
                    $lan_data[] = $val;
                }
            }
            $lifestyleChoices = DB::table('lifestyle_choices')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            if (count($lifestyleChoices)) {
                foreach ($lifestyleChoices as $lCVal) {
                    $lCVal->is_selected = ($value->lifestyle_choices == $lCVal->id) ? 1 : 0;
                    $dataLifestyleChoices[] = $lCVal;
                }
            }

            
            $religions = DB::table('religions')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $lang_data = explode(",", $value->religions);
            if (count($religions)) {
                foreach ($religions as $rVal) {
                    $rVal->is_selected = (in_array($rVal->id, $lang_data) == 1) ? 1 : 0;
                    $dataReligions[] = $rVal;
                }
            }


            $interests = DB::table('interests')->where('status', 1)->select('id', 'name', 'image', 'thumb')->orderBy('name', 'asc')->get()->toArray();
            $addedInterests = explode(",", $value->interests_id);

           
            if (count($interests)) {
                foreach ($interests as $val) {
                    $val->thumb     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . 'thumb-' . $val->image))) ? url("/images/no-image.png") : url("/uploads/interests/thumb-" . $val->image);
                    $val->image     =      ($val->image == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "interests" . DIRECTORY_SEPARATOR . $val->image))) ? url("/images/no-image.png") : url("/uploads/interests/" . $val->image);


                    $val->is_selected = (in_array($val->id, $addedInterests) == 1) ? 1 : 0;
                    $datainterest[] = $val;
                }
            }

            $dietrydata = DB::table('dietarys')->where('status', 1)->select('id', 'name')->orderBy('name', 'asc')->get()->toArray();
            $ethnicitys_datas = explode(",", $value->diet_status);
            if (count($dietrydata)) {
                foreach ($dietrydata as $val) {
                    $val->is_selected = (in_array($val->id, $ethnicitys_datas) == 1) ? 1 : 0;
                    $diet_data[] = $val;
                }
            }
            $subscribedCoachIds = DB::table('coach_subscriptions')
                    ->where('user_id', $userId)
                    ->where('payment_status', 1)
                    ->where('plan_expire_date', '>', now())
                    ->pluck('coach_id')
                    ->toArray();

                $arr['countryName']            =     $value->countryName;
                $arr['countryFlag']                = $this->countryFlagUrl . $value->countryFlag;
                $arr['countryEmoji']                = $value->emoji;
                $arr['mutualCount']       =     $muttualCount;
                $arr['notification_status']       =     $value->notification_status;
                $arr['user_id']            =     $value->id;
                $arr['full_name']          =     $value->full_name;
                $arr['dating_coach_status']          =    $value->coachStatus ?? 0;
                $arr['coach_profile_completed']          =     $value->coach_profile_completed ?? 0;
                $arr['email']                =     $value->email;
                $arr['phone_number']       =     $value->phone_number;
                $arr['address']            = $value->address;
                $arr['dob']               = $value->dob;
                $arr['user_education']            = $value->user_education;
                $arr['user_study']            = $value->user_study;
                $arr['user_occupation']            = $value->user_occupation;
                $arr['country']           = $value->country;
                $arr['work_location_country']           = $value->work_location_country;
                $arr['work_location_city']           = $value->work_location_city;
                $arr['home_town_country']           = $value->home_town_country;
                $arr['home_town_city']           = $value->home_town_city;
                $arr['age']                =     $value->age;
                $arr['interests']       =     $datainterest;
                $arr['dietary']       =     $diet_data;
                $arr['religions']       =     $dataReligions;
                $arr['lifestyleChoices']       =     $dataLifestyleChoices;
                $arr['user_language']       =     $lan_data;
                $arr['ethnicity']       =     $eth_data;
                $arr['interested_in']       =     $interdata;
                $arr['children_status']       =     $children_data;
                $arr['relationship_status']       =     $relationship_data;
                $arr['gender']       =     $datagender;
                $arr['drinking']       =     $dataDrinking;
                $arr['verified']           =     $value->is_verified;
                $arr['height_type']        =     $value->height_type;
                $arr['height']             =     $value->height;
                $arr['about_me']           =     $value->about_me;
                $arr['points']                =     $value->points;
                $arr['your_coach_count']                =     count($subscribedCoachIds);
                
                $arr['referral_code']                =     $value->referral_code;
                $arr['user_status']                =     $value->user_status;

                if (!empty($value->photos)) {
                    for ($i = 0; $i < count($value->photos); $i++) {

                        $value->photos[$i]['image'] =  ($value->photos[$i]['image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $request->user_id . DIRECTORY_SEPARATOR . $value->photos[$i]['image']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $request->user_id . "/" . $value->photos[$i]['image']);

                        $value->photos[$i]['thumb'] =  ($value->photos[$i]['thumb'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $request->user_id . DIRECTORY_SEPARATOR . $value->photos[$i]['thumb']))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $request->user_id . "/" . $value->photos[$i]['thumb']);
                    }
                }
                $arr['allPhotos']            =      $value->photos;

                $plans = DB::table('subscription_plans')
                ->select('*')
                ->where('status', 1)
                ->get();
        
            $currentPlanId = $value->subscription_plan;
        
            foreach ($plans as $plan) {
                $plan->is_selected = ($plan->id == $currentPlanId) ? 1 : 0;
                $plan->filters = $plan->id == 1
                ? 'Ethnicity, Relationship, Age Range'
                : 'Ethnicity, Relationship, Age Range, Religious Beliefs, Children, Height, Language Spoken, Smoking, Drinking, Dietary Preference';
                $plan->features = [
                    [
                        'title' => 'Match Profiles',
                        'value' => $plan->match_profile == '999999999'
                            ? 'Match Unlimited profiles'
                            : "Match up to {$plan->match_profile} profile(s)"
                    ],
                    [
                        'title' => 'Unmatch Profiles',
                        'value' => $plan->unmatch_profile == '999999999'
                            ? 'Unmatch Unlimited profiles'
                            : "Unmatch up to {$plan->unmatch_profile} profile(s)"
                    ],
                    [
                        'title' => 'Remove Profiles',
                        'value' => $plan->remove_profile == '999999999'
                            ? 'Remove Unlimited profiles'
                            : "Remove up to {$plan->remove_profile} profile(s)"
                    ],
                    [
                        'title' => 'Dates Arranged at a Time',
                        'value' => "Arrange up to {$plan->date_arrange_at_a_time} date(s) at a time"
                    ],
                    [
                        'title' => 'Reschedule Dates',
                        'value' => $plan->reschedule_date > 0
                            ? "Reschedule up to {$plan->reschedule_date} date(s)"
                            : "Rescheduling not allowed"
                    ],
                    [
                        'title' => 'Question Cards',
                        'value' => match ($plan->question_card) {
                            '0' => 'Predefined questions only',
                            '1' => '1 Personalised question + Predefined questions',
                            default => '2 Personalised questions + Predefined questions'
                        }
                    ],
                    [
                        'title' => 'Change Location',
                        'value' => $plan->change_location === 'Yes'
                            ? 'Manual location override allowed'
                            : 'Location cannot be changed manually'
                    ],
                    [
                        'title' => 'Filters',
                        'value' => $plan->id == 1
                            ? 'You can filters only Ethnicity, Relationship, Age Range'
                            : 'You can filters only  Ethnicity, Relationship, Age Range,Location, Religious Beliefs, Children, Height, Language Spoken, Smoking, Drinking, Dietary Preference'
                    ]
                ];
            }

            $arr['subscription_plan']           =     $plans;

                // Other

                $mile                      =     $value->km * 0.621371;
               // $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
               $distance                  =  round($mile).' Miles';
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
                        //$row->gift_image = ($row['gift_image'] == '')? url("/images/no-image.png"):url("/uploads/giftmanager/thumb-".$row['gift_image']);

                        $row['gift_image']   = ($row['gift_image'] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "giftmanager" . DIRECTORY_SEPARATOR . "thumb-" . $row['gift_image']))) ? url("/images/no-image.png") : url("/uploads/giftmanager/thumb-" . $row['gift_image']);

                       
                        $mile                      =     $row->km * 0.621371;
                      //  $distance                  =     ($mile > 1) ? oneDecimal($mile) . ' Miles' : oneDecimal($mile) . ' Miles';
                      $distance                  =  round($mile).' Miles';
                        $row['distance']           =     $distance;
                        if (isset($allPhotosReArrange[$row->senderId])) {
                            $row->senderThumb =  ($allPhotosReArrange[$row->senderId] == '' or !File::exists(public_path("uploads" . DIRECTORY_SEPARATOR . "users" . DIRECTORY_SEPARATOR . $row->senderId . DIRECTORY_SEPARATOR . $allPhotosReArrange[$row->senderId]))) ? url("/images/user-dummy.png") : url("/uploads/users/" . $row->senderId . "/" . $allPhotosReArrange[$row->senderId]);
                        } else {
                            $row->senderThumb =  url("/images/user-dummy.png");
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
            $this->msg    = __('Plan purchased successfully');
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
                        DB::table('user_subscriptions')->insert(['user_id' => $userId, 'plan_id' => $planDetails->id,'plan_name' => $planDetails->plan_name, 'price' => $planDetails->price, 'validity' => $planDetails->validity, 'transaction_id' => $request->transaction_id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'), 'expiry' => $expire_date]);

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
            ->where('user_id', $userId)->delete();
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => []
        ]);
    }
    public function subscription()
    {
        $plans = DB::table('subscription_plans')
            ->select('*')
            ->where('status', 1)
            ->get();
    
        $currentPlanId = JWTAuth::user()->subscription_plan;
  
        foreach ($plans as $plan) {
            $plan->is_selected = ($plan->id == $currentPlanId) ? 1 : 0;
            $plan->filters = $plan->id == 1
            ? 'Ethnicity, Relationship, Age Range'
            : 'Ethnicity, Relationship, Age Range, Religious Beliefs, Children, Height, Language Spoken, Smoking, Drinking, Dietary Preference';
            $plan->features = [
                [
                    'title' => 'Match Profiles',
                    'value' => $plan->match_profile == '999999999'
                        ? 'Match Unlimited profiles'
                        : "Match up to {$plan->match_profile} profile(s)"
                ],
                [
                    'title' => 'Unmatch Profiles',
                    'value' => $plan->unmatch_profile == '999999999'
                        ? 'Unmatch Unlimited profiles'
                        : "Unmatch up to {$plan->unmatch_profile} profile(s)"
                ],
                [
                    'title' => 'Remove Profiles',
                    'value' => $plan->remove_profile == '999999999'
                        ? 'Remove Unlimited profiles'
                        : "Remove up to {$plan->remove_profile} profile(s)"
                ],
                [
                    'title' => 'Dates Arranged at a Time',
                    'value' => "Arrange up to {$plan->date_arrange_at_a_time} date(s) at a time"
                ],
                [
                    'title' => 'Reschedule Dates',
                    'value' => $plan->reschedule_date > 0
                        ? "Reschedule up to {$plan->reschedule_date} date(s)"
                        : "Rescheduling not allowed"
                ],
                [
                    'title' => 'Question Cards',
                    'value' => match ($plan->question_card) {
                        '0' => 'Predefined questions only',
                        '1' => '1 Personalised question + Predefined questions',
                        default => '2 Personalised questions + Predefined questions'
                    }
                ],
                [
                    'title' => 'Change Location',
                    'value' => $plan->change_location === 'Yes'
                        ? 'Manual location override allowed'
                        : 'Location cannot be changed manually'
                ],
                [
                    'title' => 'Filters',
                    'value' => $plan->id == 1
                        ? 'You can filters only Ethnicity, Relationship, Age Range'
                        : 'You can filters only  Ethnicity, Relationship, Age Range,Location, Religious Beliefs, Children, Height, Language Spoken, Smoking, Drinking, Dietary Preference'
                ]
            ];
        }
    
        return response()->json([
            'msg'    => __('messages.success'),
            'status' => 200,
            'data'   => $plans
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

                DB::table('users')->where('id', $userId)->update(['facebook_id'=>"00_" . JWTAuth::user()->facebook_id,'google_id'=>"00_" . JWTAuth::user()->google_id,'apple_id'=>"00_" . JWTAuth::user()->apple_id,'auth_token' => NULL, 'device_token' => '', 'status' => 3, 'is_deleted' => 1, 'email' => "00_" . JWTAuth::user()->email, 'phone_number' => "00_" . JWTAuth::user()->phone_number]);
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
            
            $data = array(
                'first_name'     => $userDetails->first_name,
                'last_name'        => "",
                'mobile'        => $userDetails->phone_number,
                'email'            => $userDetails->email,
                'description'    => $request->description
            );

            try {
                /* catch exception */
                DB::table('supports')->insert(['user_id' => $user_id, 'decription' => $request->description]);
                $notification_data = ["user_id" => 1, "type" => "AdminNotification", "title" => "New Support Request.", "description" => $userDetails->full_name . " submitted new support Request."];

                $adminDetails         =     User::where('id', 1)->first();
                Helper2::sendPushNotification($adminDetails, $notification_data);
               // Mail::to($userDetails['email'])->send(new ContactUs($data));
               //commented by kumar

                $this->msg    = "Thank you for reaching us, we will reply as soon as possible.";
                $this->status = 200;
                // return Response()->json(array('status' => 1, "message"=>"Thank you for reaching us, we will reply as soon as posible."));
            } catch (\Throwable $e) {

            //    / $this->msg    = "An error occured, please try again later.";
                $this->msg =  'Message: ' .$e->getMessage();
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
    public function getDatingCoaches(Request $request)
    {
        try {
            $coaches = Coach::where('status', 1)
                ->with(['user' => function($q) {
                    $q->select('id', 'full_name', 'image');
                }, 'specializationData' => function($q) {
                    $q->select('id', 'name');
                }])
                ->get();

            $data = [];
            foreach ($coaches as $coach) {
                $data[] = [
                    'coach_id' => $coach->id,
                    'full_name' => $coach->user->full_name ?? '',
                    'profile_pic' => isset($coach->user->profile_pic) ? url('/uploads/users/' . $coach->user->id . '/' . $coach->user->profile_pic) : url('/images/no-image.png'),
                    'specialization' => $coach->specializationData->name ?? '',
                    'amount' => $coach->amount,
                ];
            }

            return response()->json([
                'status' => 200,
                'msg' => 'Dating coaches retrieved successfully.',
                'data' => $data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 500,
                'msg' => $e->getMessage(),
                'data' => []
            ]);
        }
    }   

            public function createStripeCustomer(Request $request)
            {
                
                  $validator = Validator::make($request->all(), [
                    'amount' => 'required',
                    'coach_id' => 'required',
                
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'msg' => $validator->errors()->first(),
                        'status' => 201,
                        'data' => null
                    ]);
                }
                $user = auth()->user();

                if ($user->stripe_customer_id) {
                    $customer = Customer::retrieve($user->stripe_customer_id);
                    $user->stripe_customer_id = $user->stripe_customer_id;
                }else{
                Stripe::setApiKey(config('services.stripe.secret'));
                $customer = Customer::create([
                    'email' => $user->email,
                    'name' => $user->name,
                ]);

                $user->stripe_customer_id = $customer->id;
                $user->save();
              }
                 $key = EphemeralKey::create(
                ['customer' => $user->stripe_customer_id],
                ['stripe_version' => '2023-10-16']
                    );

                 $coach = User::findOrFail($request->coach_id);

                if (!$user->stripe_customer_id || !$coach->stripe_account_id) {
                    return response()->json([
                        'status' => 422,
                        'msg' => 'Stripe customer or account missing.',
                    ]);
                }

                // Check if coach account is ready for transfer
                $account = Account::retrieve($coach->stripe_account_id);
                if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {
                    return response()->json([
                        'status' => 403,
                        'msg' => 'Coach has not completed onboarding.',
                    ]);
                }

                $amount = $request->amount * 100; // e.g., $15.00
                $applicationFee = (int) ($amount * 0.10); // 10% fee

                $intent = PaymentIntent::create([
                    'amount' => $amount,
                    'currency' => 'usd',
                    'customer' => $user->stripe_customer_id,
                    'automatic_payment_methods' => ['enabled' => true],
                    'transfer_data' => [
                        'destination' => $coach->stripe_account_id,
                    ],
                    'application_fee_amount' => $applicationFee,
                ]);

                $user->stripe_customer_id = $customer->id;
                $user->save();

            return response()->json([
                'status' => 200,
                'transaction_id' => $intent->id,
                'customer_id' => $customer->id,
                'ephemeral_key' => $key->secret,
                'client_secret' => $intent->client_secret,
                'msg' => 'Customer created successfully.',
            ]);

                
            }

        public function createPaymentIntent(Request $request)
            {
                $request->validate([
                    'coach_id' => 'required|exists:users,id',
                ]);

                Stripe::setApiKey(config('services.stripe.secret'));

                $user = auth()->user();
                $coach = User::findOrFail($request->coach_id);

                if (!$user->stripe_customer_id || !$coach->stripe_account_id) {
                    return response()->json([
                        'status' => 422,
                        'msg' => 'Stripe customer or account missing.',
                    ]);
                }

                // Check if coach account is ready for transfer
                $account = Account::retrieve($coach->stripe_account_id);
                if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {
                    return response()->json([
                        'status' => 403,
                        'msg' => 'Coach has not completed onboarding.',
                    ]);
                }

                $amount = 1500 * 100; // e.g., $15.00
                $applicationFee = (int) ($amount * 0.10); // 10% fee

                $intent = PaymentIntent::create([
                    'amount' => $amount,
                    'currency' => 'usd',
                    'customer' => $user->stripe_customer_id,
                    'automatic_payment_methods' => ['enabled' => true],
                    'transfer_data' => [
                        'destination' => $coach->stripe_account_id,
                    ],
                    'application_fee_amount' => $applicationFee,
                ]);

                return response()->json([
                    'status' => 200,
                    'client_secret' => $intent->client_secret,
                    'msg' => 'Payment Intent created.',
                ]);
            }
    
        public function createPaymentIntent1_july(Request $request)
            {
                $request->validate([
                    'coach_id' => 'required|exists:users,id',
                ]);

                Stripe::setApiKey(config('services.stripe.secret'));

                $user = auth()->user();
                $coach = User::findOrFail($request->coach_id);

                if (!$user->stripe_customer_id || !$coach->stripe_account_id) {
                    return response()->json([
                        'status' => 422,
                        'msg' => 'Stripe customer or account not set up.',
                    ], 422);
                }

                $account = \Stripe\Account::retrieve($coach->stripe_account_id);
                if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {
                    return response()->json([
                        'status' => 403,
                        'msg' => 'Coach has not completed onboarding.',
                    ], 403);
                }

                $amount = 1500 * 100;
                $applicationFee = (int) ($amount * 0.10);

                $intent = \Stripe\PaymentIntent::create([
                    'amount' => $amount,
                    'currency' => 'usd',
                    'customer' => $user->stripe_customer_id,
                    'automatic_payment_methods' => ['enabled' => true],
                    'transfer_data' => [
                        'destination' => $coach->stripe_account_id,
                    ],
                    'application_fee_amount' => $applicationFee,
                ]);

                return response()->json([
                    'status' => 200,
                    'client_secret' => $intent->client_secret,
                    'msg' => 'Payment intent created successfully.',
                ]);
            }

        


            public function onboardCoach(Request $request)
                {
                  
                    Stripe::setApiKey(config('services.stripe.secret'));
                    $coach =auth()->user();

                    if (!$coach->stripe_account_id) {
                        $account = \Stripe\Account::create([
                            'type' => 'express',
                            'country' => 'US',
                            'email' => $coach->email,
                            'capabilities' => [
                                'card_payments' => ['requested' => true],
                                'transfers' => ['requested' => true],
                            ],
                        ]);

                        $coach->stripe_account_id = $account->id;
                        $coach->save();
                    }

                    $account = \Stripe\Account::retrieve($coach->stripe_account_id);

                    if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {

                        $accountLink = \Stripe\AccountLink::create([
                            'account' => $coach->stripe_account_id,
                            'refresh_url' => url('/onboardingComplete?coach_id=' . $coach->id),
                            'return_url' => url('/onboardingComplete?coach_id=' . $coach->id),
                            'type' => 'account_onboarding',
                        ]);

                        return response()->json([
                            'status' => '200',
                            'onboarding_url' => $accountLink->url,
                            'msg' => 'Coach needs to complete onboarding.',
                        ]);
                    }

                    return response()->json([
                        'status' => '200',
                        'msg' => 'Coach onboarding is already complete.',
                    ]);
                }

            public function getCoachBalance(Request $request)
            {
                $coach = User::findOrFail($request->coach_id);

                    if (!$coach->stripe_account_id) {
                        return response()->json(['error' => 'Coach is not connected to Stripe.'], 400);
                    }

                    Stripe::setApiKey(config('services.stripe.secret')); // Use your platform key

                    try {
                        // ✅ This gets the coach's (connected account's) balance
                        $balance = Balance::retrieve([], [
                            'stripe_account' => $coach->stripe_account_id,
                        ]);

                        return response()->json([
                            'available' => collect($balance->available)->map(function ($item) {
                                return [
                                    'amount' => number_format($item->amount / 100, 2),
                                    'currency' => strtoupper($item->currency),
                                    'source_types' => $item->source_types,
                                ];
                            }),
                            'pending' => collect($balance->pending)->map(function ($item) {
                                return [
                                    'amount' => number_format($item->amount / 100, 2),
                                    'currency' => strtoupper($item->currency),
                                    'source_types' => $item->source_types,
                                ];
                            }),
                        ]);
                    } catch (\Exception $e) {
                        return response()->json([
                            'error' => $e->getMessage()
                        ], 500);
                    }
                }


            public function reauth(Request $request)
        {
            Stripe::setApiKey(config('services.stripe.secret'));
            $coach = User::findOrFail($request->coach_id);
            $accountId = $request->query('account') ?? $coach->stripe_account_id;

            $account = Account::retrieve($accountId);

            if (
                $account->details_submitted &&
                $account->capabilities->transfers === 'active'
            ) {
                die('hhgh');
            }
die;
            // Not complete, redirect to onboarding again
            $accountLink = \Stripe\AccountLink::create([
                'account' => $accountId,
                'refresh_url' => url('reauth?coach_id=' . $coach->id),
                'return_url' => url('reauth?coach_id=' . $coach->id),
                'type' => 'account_onboarding',
            ]);

            return redirect($accountLink->url);
        }

        public function onboardingComplete(Request $request)
            {
            Stripe::setApiKey(config('services.stripe.secret'));

            // Get the currently authenticated user (assumes coach is logged in)
            $coach = User::findOrFail($request->coach_id);

            if (!$coach || !$coach->stripe_account_id) {
                
                return redirect()->to('/onboarding-failed')
                    ->with('error', 'Stripe account not found.');
            }

            try {
                $account = Account::retrieve($coach->stripe_account_id);

                if ($account->charges_enabled && $account->details_submitted) {
                    return redirect()->to('/onboarding-success')
                        ->with('success', 'Onboarding complete. You can now receive payments.');
                } else {
                    return redirect()->to('/api/retryOnboarding?coach_id=' . $coach->id)
                        ->with('warning', 'Onboarding not fully completed. Please try again.');
                }
            } catch (\Exception $e) {
                 die('Onboarding not fully completed. Please try again. efefe');
                return redirect()->to('/onboarding-error')
                    ->with('error', 'Error verifying onboarding status: ' . $e->getMessage());
            }


        }

        public function retryOnboarding(Request $request)
            {
                $coach = User::findOrFail($request->coach_id);

                if (!$coach || !$coach->stripe_account_id) {
                    return redirect('/')->with('error', 'Stripe account not found.');
                }

                \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

                $accountLink = \Stripe\AccountLink::create([
                    'account' => $coach->stripe_account_id,
                    'refresh_url' => url('/api/retryOnboarding?coach_id=' . $coach->id),
                    'return_url' => url('/api/onboardingComplete?coach_id=' . $coach->id),
                    'type' => 'account_onboarding',
                ]);

                return redirect()->away($accountLink->url);
            }

}
