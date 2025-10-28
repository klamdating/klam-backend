<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use DB;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
class sendPushNotificationQu implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
	
	protected $userData,$notificationData;
    /**
     * Create a new job instance.
     */
    public function __construct($userData,$notificationData=array())
    {
         $this->userData 		 	= 	$userData;
		 $this->notificationData 	= 	$notificationData;		 
		 
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

	    if(!empty($this->notificationData)) { 
            DB::table('user_notifications')->insert($this->notificationData);
        }
		if($this->userData->notification_status == 0){
			return;
		}
		//pr($this->notificationData);die;
		
		
	
        if ($this->userData->device_token) {            
            if ($this->userData['device_token']) {
				//$this->userData['device_token'] = 'c6FVIwHsSNexzCQot_HnSP:APA91bGcn1RefUaYKQLgNV_I5Tz90Ylyd0R_9IHZ9sXYvubCtvd3NEEhYHjXWlkr2-AogS_a98SF6PAdMUjjROB-yGlGfomjCgiLSUGY8lXw08s7io00pv3s8CwHJiLUK7CWvk01Uhdj';
                $serviceAccountKey = json_decode(file_get_contents(base_path().DIRECTORY_SEPARATOR."fcm.json"), true);

                $url = "https://fcm.googleapis.com/v1/projects/{$serviceAccountKey['project_id']}/messages:send";

                $nowSeconds = time();
                $expiresSeconds = $nowSeconds + (60 * 60); // Token valid for 1 hour

                $payload = array(
                    "iss" => $serviceAccountKey['client_email'],
                    "sub" => $serviceAccountKey['client_email'],
                    "aud" => "https://fcm.googleapis.com/",
                    "iat" => $nowSeconds,
                    "exp" => $expiresSeconds,
                    "scope" => "https://www.googleapis.com/auth/firebase.messaging"
                );

                $jwt = JWT::encode($payload, $serviceAccountKey['private_key'], 'RS256');
				$notification = [];
                $notification = [
                    'message' => [
                        'token' => $this->userData['device_token'],
                        'notification' => [
                            'title' => ucfirst(strtolower($this->notificationData['title'])),
                            'body' => ucfirst(strtolower($this->notificationData['description'])),

                        ],
                        'data' => [
                         'type'        => $this->notificationData['type'] ?? 'CHAT',
                            'data' => json_encode($this->notificationData)
                        ]
                    ]
                ];
                $headers = [
                    'Authorization: Bearer ' . $jwt,
                    'Content-Type: application/json'
                ];

                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($notification));
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                $response = curl_exec($ch);
				//pr($response);die;
                curl_error($ch);
                curl_close($ch);
            }    
        } else {        
            //return 'User not found.';
        }
	   
	   
    }
}
