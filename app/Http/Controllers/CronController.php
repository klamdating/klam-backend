<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Group;

use Illuminate\Http\Request;

use Response,Hash,DB,App,Config,Validator,Session,Redirect,URL,Auth,File,stdClass;

class CronController extends Controller {

	public function __construct(Request $request)
    {
		$this->date = date('Y-m-d');
	}

	private function __sendPushNotification($fields) {
        // Set POST variables
        $url = 'https://fcm.googleapis.com/fcm/send';
        $firebase_api_key= Config::get('constants.firebase_api_key');
        $headers = array(
            'Authorization: key='.$firebase_api_key,
            'Content-Type: application/json'
            );
            // Open connection
        $ch = curl_init();

            // Set the url, number of POST vars, POST data
        curl_setopt($ch, CURLOPT_URL, $url);

        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            // Disabling SSL Certificate support temporarly
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

            // Execute post
        $result = curl_exec($ch);
        if ($result === FALSE) {
                die('Curl failed: ' . curl_error($ch));
        }
        //  echo "<pre>";
        // print_r($ch); 
            // Close connection
        curl_close($ch);
        return true;
            //return $result;
    }

    private function __sendPushNotificationIos($ReceiverDeviceTokens,$title='Agapi Mou',$message=''){ 
        if($ReceiverDeviceTokens==''){
            return true;
        }else{ 
            $sound = 'default';
            $ckpem=public_path().'/'.'pushcert.pem';//exit;
            $ctx = stream_context_create();
            stream_context_set_option($ctx, 'ssl', 'local_cert', $ckpem); 
            stream_context_set_option($ctx, 'ssl', 'passphrase', '');  
            
            // $fp = stream_socket_client('ssl://gateway.sandbox.push.apple.com:2195', $err, $errstr, 60, STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT, $ctx);

            $fp = stream_socket_client('ssl://gateway.sandbox.push.apple.com:2195', $err, $errstr, 60, STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT, $ctx);
              
            if (!$fp)
                throw new Exception("Failed to connect: $err $errstr" . PHP_EOL);
                $message       = '"'.$message.'"';
                $message       = json_decode($message);
                $data['title'] = $title;
                $data['body']  = $message;
                $alert         = $data;
                $body['aps']   = array(
                    'alert'             => $alert,
                    'message'           => $message,
                    'image'             => url('images/logo.png'),
                    'sound'             => $sound,
                    'badge'             => '1'
                );
                $payload = json_encode($body);
                $msg = chr(0) . pack('n', 32) . pack('H*', $ReceiverDeviceTokens) . pack('n', strlen($payload)) . $payload;
                
                $result = fwrite($fp, $msg, strlen($msg));  
                fclose($fp);
                if (!$result){
                    return false;
                }
                else{
                    return true;
                }
                // echo "<pre>";
                // print_r($result); 
        }          
    }

	public function __membershipExpiry(){
		$date = date('Y-m-d',strtotime('+ 2 days')); 
		echo $date."<br>";

		$data = User::where('subscription_plan','>',0)
		->whereDate('expire_date',$date)
		->select('id','full_name','device_type','device_token')
		->get()->toArray();

		if(count($data) > 0){
			$message = "Your subscription plan expire in 2 day. Please buy new subscription plan.";
			$array_chunk = array_chunk($data,50);

			foreach($array_chunk as $val){
				foreach($val as $temp){
					if($temp['device_token']){
						if($temp['device_token']=='iOS'){
							$this->__sendPushNotificationIos($temp['device_token'],'Membership Expiry',$message);
						}else{
							$fields = array('to' => $temp['device_token'],'notification' => ['body'=>$message,'title'=>'Membership Expiry','image'=>url('images/logo.png')]);
							$this->__sendPushNotification($fields);
						}
						
					}
					
				}
				
			}
		}	
	}

	public function everyDay(){
		try{
			$this->__membershipExpiry();
		}catch (Exception $exception) {
                echo $exception->getMessage();
        }
		
		//Subscription plan expire
		User::where('subscription_plan','>',0)->where('expire_date','<',$this->date)
			->update(['subscription_plan'=>0,'expire_date'=>Null]);

		die('Done');
	}

}