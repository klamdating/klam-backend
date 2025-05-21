<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Like;
use Exception;
use App\Mail\ContactUs;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Helper2\Helper2;

class HomeController extends Controller
{
    /**
     * Show the home page or redirect to login.
     */
    public function index()
    {
        return redirect()->route('login');
    }

    /**
     * Handle contact us form submission and send email.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function contactUs(Request $request)
    {
        $email = "sourabh.test2018@gmail.com";

        $data = [
            'first_name'  => $request->first_name,
            'last_name'   => $request->last_name,
            'mobile'      => $request->mobile,
            'email'       => $request->email,
            'description' => $request->description,
        ];

        try {
            Mail::to($email)->send(new ContactUs($data));
            return response()->json([
                'status'  => 1,
                'message' => 'Thank you for reaching us, we will reply as soon as possible.',
            ]);
        } catch (Exception $e) {
            // Log the exception message here if needed (recommended)
            // Log::error($e->getMessage());

            return response()->json([
                'status'  => 0,
                'message' => 'Some error occurred, please try again.',
            ], 500);
        }
    }

    /**
     * Send subscription expiry notifications for users whose expiry date is in 3 days.
     *
     * @return \Illuminate\Http\Response
     */
    public function subExpiryNotification()
    {
        $expireDate = date('Y-m-d', strtotime('+3 days')) . ' 00:00:00';

        $users = User::where('expiry_notification', 0)
            ->where('role_id', 1)
            ->where('expire_date', $expireDate)
            ->get();

        if ($users->isEmpty()) {
            return response('No users to notify.', 200);
        }

        foreach ($users as $user) {
            $notificationData = [
                'user_id'     => $user->id,
                'type'        => 'SubscriptionExpireNotification',
                'title'       => 'Subscription Expire Intimation.',
                'description' => 'Your subscription will expire in next 3 days',
                'link_id'     => $user->id,
            ];

            Helper2::sendPushNotification($user, $notificationData);

            // Update expiry_notification flag
            $user->update(['expiry_notification' => 1]);
        }

        return response('Notifications sent.', 200);
    }

    /**
     * Reset subscription status for users whose subscription expires today.
     *
     * @return \Illuminate\Http\Response
     */
    public function setSubscriptionExpire()
    {
        $today = date('Y-m-d');

        User::whereDate('expire_date', $today)
            ->update([
                'is_verified'          => 0,
                'subscription_plan'    => 0,
                'subscription_plan_name' => null,
                'subscription_plan_desc' => null,
                'expire_date'          => null,
            ]);

        return response('Subscription status reset.', 200);
    }

    /**
     * Remove dislike records updated yesterday.
     *
     * @return \Illuminate\Http\Response
     */
    public function removeDislike()
    {
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        Like::whereDate('updated_at', $yesterday)
            ->where('action', 'dislike')
            ->delete();

        return response('Dislikes removed.', 200);
    }
}
