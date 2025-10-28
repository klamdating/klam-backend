<?php

namespace App\Http\Controllers\frontend;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Like;
use Exception;
use App\Mail\ContactUs;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use DB;
use Session;
use App\Helper2\Helper2;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Str;

use App\Models\Coach;
use Stripe\Stripe;
use Stripe\Account;
use Stripe\AccountLink;
use Stripe\PaymentIntent;


class HomeController extends Controller
{

    public function index(){
		$pageTitle = 'Klam Mou';
        return view('frontend.pages.home',compact('pageTitle'));
    }

	

public function generateCaptcha()
{
    $code = Str::random(6);
    $expiresAt = now()->addMinutes(2);

    Session::put('captcha', [
        'code' => $code,
        'expires_at' => $expiresAt,
        'attempts' => 0
    ]);

    return response()->json([
        'captcha' => $code,
        'expiration' => $expiresAt->toDateTimeString()
    ]);
}

public function succes11s(Request $request)
{
    // Just show success alert message
    return view('onboarding-success');
}

public function success(Request $request)
{
       Stripe::setApiKey(config('services.stripe.secret'));

        $users = User::whereNotNull('stripe_account_id')->get();

        foreach ($users as $user) {
            try {
                $account = Account::retrieve($user->stripe_account_id);

                $isComplete = (
                    $account->details_submitted &&
                    isset($account->capabilities['transfers']) &&
                    $account->capabilities['transfers'] === 'active'
                );

                $user->onboard_complete = $isComplete ? 1 : 0;
                $user->save();

               
            } catch (\Exception $e) {
            }
        }
    return view('onboarding-success', [
        'pageTitle' => 'Onboarding Success'
    ]);
}

    public function contactUs(request $request){
		$email= "sourabh.test2018@gmail.com";
		$data = array(
			'first_name' 	=>$request->first_name,
			'last_name'		=>$request->last_name,
			'mobile'		=>$request->mobile,
			'email'			=>$request->email,
			'description'	=>$request->description
		);
		/* catch exception */
		try {
			Mail::to($email)->send(new ContactUs($data));
			return Response()->json(array('status' => 1,
            "message"=>"Thank you for reaching us, we will reply as soon as posible."));
		}catch(Exception $e) {
			echo ('Message: ' .$e->getMessage());
		  	return Response()->json(array('status' => 0, "message"=>"Some error occurred, please try again."));
		}
    }

	public function subExpiryNotification(){
		$expire_date 		= 	date('Y-m-d',strtotime("+ 3days"))." 00:00:00";
        $data =  User::select('*')->where('expiry_notification', 0)
        ->where('role_id', 1)
        ->where('expire_date',$expire_date)->get();

		if(!empty($data)){
		   foreach($data as $row){
				$notification_data = ["user_id" => $row->id, "type" =>"SubscriptionExpireNotification",
                "title" => "Subscription Expire Intimation.",
                "description" => "Your subscription will expire in next 3 days",
                "link_id"=>$row['id']];
				$profileData = User::where('id', $row->id)->first();
				 Helper2::sendPushNotification($profileData, $notification_data);
				
				$affected = DB::table('users')->where(['id'=>$row->id])->update(['expiry_notification' => 1]);
		   }
		}
		echo 200;die;
    }

	public function setSubscriptionExpire(){
		$today		=	date('Y-m-d');
		User::WhereRaw('DATE_FORMAT(expire_date, "%Y-%m-%d") = "'.$today.'"' )->update(['is_verified'=>0,'subscription_plan'=>0,'subscription_plan_name'=>null,'subscription_plan_desc'=>null,'expire_date'=>null]);
		echo 200;die;
    }

    public function removeDislike(){
        $yesterday		=	date('Y-m-d', strtotime(' -1 day'));
		Like::WhereRaw('DATE_FORMAT(updated_at, "%Y-%m-%d") = "'.$yesterday.'"' )->where('action','dislike')->delete();
        echo 200;die;
    }


	 public function ensureStripeAccount(Coach $coach)
{

    Stripe::setApiKey(config('services.stripe.secret'));

    // 1. If coach already has a Stripe account, return
    if ($coach->stripe_account_id) {
        return null;
    }

    // 2. Create a Standard Connect account
    $account = Account::create([
        'type' => 'standard',
        'country' => 'IN',
        'email' => 'bhoopendra@gmail.com', // assuming Coach has related User model
    ]);

    // 3. Save Stripe account ID to coach
    $coach->update([
        'stripe_account_id' => $account->id,
    ]);

    // 4. Create onboarding link
    $accountLink = AccountLink::create([
        'account' => $account->id,
        'refresh_url' => route('stripe.refresh', $coach->id),
        'return_url' => route('stripe.payment.form', $coach->id),
        'type' => 'account_onboarding',
    ]);
    // 5. Redirect user to onboarding flow
    return redirect($accountLink->url);
}

    // 2. Payment Form View
    public function showPaymentForm(Request $request, $coachId)
    {
        return view('stripe.payment', [
            'coachId' => $coachId,
            'amount' => 1000, // INR
        ]);
    }



    // 3. Create Payment Intent with commission
    public function createPaymentIntentold(Request $request)
    {
		
		
		// Validate the request
		$request->validate([
			'coach_id' => 'required|exists:coaches,user_id',
        ]);

                    $coach = Coach::where('user_id', $request->coach_id)->first();
            $response = $this->ensureStripeAccount($coach);

            if ($response) {
                return $response;
            }
    Stripe::setApiKey(config('services.stripe.secret'));


        $total = 1000 * 100; // ₹1000 in paisa
        $adminFee = 0.10 * $total; // 10% fee = ₹100
        
        $paymentIntent = PaymentIntent::create([
            'amount' => $total,
            'currency' => 'USD',
            'payment_method_types' => ['card'],
            'description' => 'One-on-one coaching session with certified coach',
            'application_fee_amount' => intval($adminFee), // admin's commission
            'transfer_data' => [
                'destination' => $coach->stripe_account_id, // coach gets ₹900
            ],
            'shipping' => [
                'name' => 'Bhoopendra',
                'address' => 'Jaipur, Rajasthan, India',
            ],
            'receipt_email' => 'bhoopendra@example.com',
        ]);
        
        return response()->json([
            'clientSecret' => $paymentIntent->client_secret,
        ]);
    }

    // 4. Refresh Onboarding
    public function refreshOnboarding($coachId)
    {
        return redirect()->route('ensure.stripe.account', $coachId)
                         ->with('error', 'Please complete your onboarding.');
    }

    public function createOrGetAccount(Request $request)
    {
        $request->validate([
            'coach_id' => 'required|exists:users,id',
        ]);

        $coach = User::findOrFail($request->coach_id);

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
            'message' => 'Stripe onboarding complete',
        ]);
    }

    // (Optional) refresh handler if link expires
    public function handleRefresh()
    {
        return response()->json([
            'status' => false,
            'message' => 'Onboarding link expired. Please try again.',
        ]);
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
                    return redirect()->to('/retryOnboarding?coach_id=' . $coach->id)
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
                    'refresh_url' => url('/retryOnboarding?coach_id=' . $coach->id),
                    'return_url' => url('/onboardingComplete?coach_id=' . $coach->id),
                    'type' => 'account_onboarding',
                ]);

                return redirect()->away($accountLink->url);
            }

           public function showPaymentPage()
    {
        return view('stripe.payment');
    }

        public function paymentComplete(Request $request)
            {
                $clientSecret = $request->query('payment_intent_client_secret');

                if (!$clientSecret) {
                    return view('stripe.payment-complete', ['status' => 'missing']);
                }

                Stripe::setApiKey(config('services.stripe.secret'));

                try {
                    // ✅ Extract the PaymentIntent ID from the client secret
                    // Format: pi_XXXX_secret_YYYY — we want only the "pi_XXXX"
                    $intentId = explode('_secret_', $clientSecret)[0];

                    $intent = \Stripe\PaymentIntent::retrieve($intentId);

                    return view('stripe.payment-complete', [
                        'status' => $intent->status,
                        'paymentIntent' => $intent,
                    ]);
                } catch (\Exception $e) {
                    return view('stripe.payment-complete', [
                        'status' => 'error',
                        'error' => $e->getMessage(),
                    ]);
                }
            }


     public function createPaymentIntent(Request $request)
            {
                $request->validate([
                    'user_email' => 'required|email',
                    'user_name' => 'required|string',
                    'coach_id' => 'required|exists:users,id',
                ]);

                Stripe::setApiKey(config('services.stripe.secret'));

                $user = User::findOrFail('15'); // or use user from request
                $coach = User::findOrFail($request->coach_id);

                // Create customer if not exists
                if (!$user->stripe_customer_id) {
                    $customer = Customer::create([
                        'email' => $request->user_email,
                        'name' => $request->user_name,
                    ]);
                    $user->stripe_customer_id = $customer->id;
                    $user->save();
                }

                // Create account for coach if not exists
                if (!$coach->stripe_account_id) {
                    $account = Account::create([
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

                    $accountLink = AccountLink::create([
                        'account' => $account->id,
                        'refresh_url' => url('/reauth?coach_id=' . $coach->id),
                        'return_url' => url('/onboardingComplete?coach_id=' . $coach->id),
                        'type' => 'account_onboarding',
                    ]);

                    return response()->json([
                        'status' => 'onboarding_required',
                        'onboarding_url' => $accountLink->url,
                        'message' => 'Coach needs to complete onboarding.',
                    ]);
                }

                // Check if transfers are active
                $account = Account::retrieve($coach->stripe_account_id);
                if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {
                    $accountLink = AccountLink::create([
                        'account' => $coach->stripe_account_id,
                        'refresh_url' => url('/reauth?coach_id=' . $coach->id),
                        'return_url' => url('/onboardingComplete?coach_id=' . $coach->id),
                        'type' => 'account_onboarding',
                    ]);

                    return response()->json([
                        'status' => 'onboarding_required',
                        'onboarding_url' => $accountLink->url,
                        'message' => 'Coach must complete onboarding to receive payments.',
                    ]);
                }

                // Create PaymentIntent
                $amount = 100 * 100;
                $applicationFee = (int) ($amount * 0.10);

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
                    'status' => 'ready',
                    'client_secret' => $intent->client_secret,
                ]);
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
                // Onboarding complete
                return redirect('/dashboard')->with('success', 'Your Stripe account is ready!');
            }

            // Not complete, redirect to onboarding again
                if (!isset($account->capabilities['transfers']) || $account->capabilities['transfers'] !== 'active') {
                    $accountLink = AccountLink::create([
                        'account' => $coach->stripe_account_id,
                        'refresh_url' => url('/reauth?coach_id=' . $coach->id),
                        'return_url' => url('/onboardingComplete?coach_id=' . $coach->id),
                        'type' => 'account_onboarding',
                    ]);

                    return response()->json([
                        'status' => 'onboarding_required',
                        'onboarding_url' => $accountLink->url,
                        'message' => 'Coach must complete onboarding to receive payments.',
                    ]);
                }

            return redirect($accountLink->url);
        }

            


}
