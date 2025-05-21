<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use DB;
use Firebase\JWT\JWT;
use Exception;

class SendPushNotificationQueue implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userData;
     protected $notificationData;

    /**
     * Create a new job instance.
     */
    public function __construct($userData, $notificationData = [])
    {
        $this->userData = $userData;
        $this->notificationData = $notificationData;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (!empty($this->notificationData)) {
            DB::table('user_notifications')->insert($this->notificationData);
        }

        if ($this->userData->notification_status == 0 || empty($this->userData->device_token)) {
            return;
        }

        try {
            $serviceAccount = json_decode(file_get_contents(base_path('fcm.json')), true);

            $url = "https://fcm.googleapis.com/v1/projects/{$serviceAccount['project_id']}/messages:send";

            $now = time();
            $payload = [
                'iss' => $serviceAccount['client_email'],
                'sub' => $serviceAccount['client_email'],
                'aud' => 'https://fcm.googleapis.com/',
                'iat' => $now,
                'exp' => $now + 3600,
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            ];

            $jwt = JWT::encode($payload, $serviceAccount['private_key'], 'RS256');

            $notification = [
                'message' => [
                    'token' => $this->userData->device_token,
                    'notification' => [
                        'title' => $this->notificationData['title'] ?? '',
                        'body' => $this->notificationData['description'] ?? '',
                    ],
                    'data' => [
                        'data' => json_encode($this->notificationData)
                    ]
                ]
            ];

            $headers = [
                'Authorization: Bearer ' . $jwt,
                'Content-Type: application/json',
            ];

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POSTFIELDS => json_encode($notification),
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            curl_exec($ch);

            if (curl_errno($ch)) {
                \Log::error('FCM Push Error: ' . curl_error($ch));
            }

            curl_close($ch);
        } catch (Exception $e) {
            \Log::error('Push Notification Exception: ' . $e->getMessage());
        }
    }
}
