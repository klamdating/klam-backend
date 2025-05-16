<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use DB;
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
		
		if($_ENV['DB_HOST'] == '127.0.0.1'){
			$this->userData->device_token	= "fB0QgA2lQdOFtakTIB_2wh:APA91bEzZdwLlhC2spoESGFolYYM0bUnPKcZKjl1UbR_P7wTdiQdfqUKAJeHm-VfBGBs0BhFHywpWckFDULp0t2PKMXekc6XO7euHBXQ6F1H4gtKCB77eqyZp2ujT8rxIUn-NpnH1WSB"; //pankajBotmen	
		}
	
        if ($this->userData->device_token) {            
            $url = 'https://fcm.googleapis.com/fcm/send';
			$api_key = 'AAAABzgrjRg:APA91bEjgfizPqunx67fDaJLk8kuPigYtK7YhE-McUNAr4H1kkV-VYeU7Y-0OKFP_GCa2vF8q3E53AGWNDog7uQzNGd0lYKuAPHK9hd52dwZVe4w0Gfj8yB8eih7bo91MNwA7db3RIu8'; // agapi api key   
			if($_ENV['DB_HOST'] == '127.0.0.1'){
				 $api_key = 'AAAAzBAjVKA:APA91bGp1oOeLebeaLglfwpc4eld7P9TbVLQ-dU-Zf2kBrXwuhR-irPCPx3NMoNOx5Is3gpzWow6t8LOBqw8R_l0-CwebL4XGSMel0EngT7UkXkMvrtKBBO5igFuK3-8PFqXfd8RHU7_'; // pankajBotamen api key    
			}               
             
            $registrationIds = [$this->userData->device_token];
			
			if($this->userData->device_type == 'android' or $this->userData->device_type == 'Android'){
				$msg = [
					'body'         => $this->notificationData['description'],
					'title'        => $this->notificationData['title'],
					'color'        => '#1e489f',
					'sound'        => 'default',
					'click_action' => 'FCM_PLUGIN_ACTIVITY',
					'icon'         => 'appicon',
					'data'     => $this->notificationData
				];
				$fields = [
					'registration_ids' => $registrationIds,
					'data'    		   => $msg                
				];
			}else{
				$msg = [
					'body'         => $this->notificationData['description'],
					'title'        => $this->notificationData['title'],
					'color'        => '#1e489f',
					'sound'        => 'default',
					'click_action' => 'FCM_PLUGIN_ACTIVITY',
					'icon'         => 'appicon',
					'detailedData'     => $this->notificationData
				];
				$fields = [
					'registration_ids' => $registrationIds,
					'notification'     => $msg,
					'data'    		   => $msg                
				];
			}
            
			
			
            $headers = [
                'Content-Type: application/json',
                'Authorization: key=' . $api_key,
            ];
			
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

            $result = curl_exec($ch); 
			//print_r($result);die;
            curl_close($ch);
            if ($result === false) {            
                //return curl_error($ch);
            } else {            
                //return $result;
            }        
        } else {        
            //return 'User not found.';
        }
	   
	   
    }
}
