<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Exception;

class CronController extends Controller
{
    protected $date;

    public function __construct(Request $request)
    {
        $this->date = date('Y-m-d');
    }

    private function sendPushNotification(array $fields): bool
    {
        $url = Config::get('constants.firebase_url', 'https://fcm.googleapis.com/fcm/send');
        $firebaseApiKey = Config::get('constants.firebase_api_key');

        $headers = [
            'Authorization: key=' . $firebaseApiKey,
            'Content-Type: application/json'
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_POSTFIELDS => json_encode($fields),
        ]);

        $result = curl_exec($ch);
        if ($result === false) {
            error_log('Curl failed: ' . curl_error($ch));
            curl_close($ch);
            return false;
        }

        curl_close($ch);
        return true;
    }

    private function sendPushNotificationIos(string $deviceToken, string $title = 'Agapi Mou', string $message = ''): bool
    {
        if (empty($deviceToken)) {
            return false;
        }

        $sound = 'default';
        $certificatePath = public_path('pushcert.pem');
        $passphrase = Config::get('constants.apns_passphrase', ''); // Secure this

        $ctx = stream_context_create();
        stream_context_set_option($ctx, 'ssl', 'local_cert', $certificatePath);
        stream_context_set_option($ctx, 'ssl', 'passphrase', $passphrase);

        $gateway = Config::get('constants.apns_gateway', 'ssl://gateway.sandbox.push.apple.com:2195');

        $fp = stream_socket_client($gateway, $err, $errstr, 60, STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT, $ctx);

        if (!$fp) {
            error_log("APNS connection failed: $err $errstr");
            return false;
        }

        $payload = json_encode([
            'aps' => [
                'alert' => ['title' => $title, 'body' => $message],
                'sound' => $sound,
                'badge' => 1,
                'image' => url('images/logo.png'),
            ]
        ]);

        $msg = chr(0) . pack('n', 32) . pack('H*', $deviceToken) . pack('n', strlen($payload)) . $payload;

        $result = fwrite($fp, $msg, strlen($msg));
        fclose($fp);

        return $result !== false;
    }

    private function membershipExpiry(): void
    {
        $targetDate = date('Y-m-d', strtotime('+2 days'));

        $users = User::where('subscription_plan', '>', 0)
            ->whereDate('expire_date', $targetDate)
            ->select('id', 'full_name', 'device_type', 'device_token')
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        $message = 'Your subscription plan expires in 2 days. Please renew your plan.';
        $chunks = $users->chunk(50);

        foreach ($chunks as $group) {
            foreach ($group as $user) {
                if (empty($user->device_token)) {
                    continue;
                }

                if (strtolower($user->device_type) === 'ios') {
                    $this->sendPushNotificationIos($user->device_token, 'Membership Expiry', $message);
                } else {
                    $fields = [
                        'to' => $user->device_token,
                        'notification' => [
                            'body' => $message,
                            'title' => 'Membership Expiry',
                            'image' => url('images/logo.png'),
                        ]
                    ];
                    $this->sendPushNotification($fields);
                }
            }
        }
    }

    public function everyDay(): void
    {
        try {
            $this->membershipExpiry();
        } catch (Exception $e) {
            error_log("Membership expiry error: " . $e->getMessage());
        }

        User::where('subscription_plan', '>', 0)
            ->where('expire_date', '<', $this->date)
            ->update(['subscription_plan' => 0, 'expire_date' => null]);

        echo 'Done';
    }
}
