<?php
namespace App\Helper2;
use App\Jobs\sendPushNotificationQu;
use App\Models\UserStreak;
use JWTAuth;
use App\Models\User;
class Helper2
{
	public static function sendPushNotification($userData, $notificationData= array())
    {
		dispatch(new sendPushNotificationQu($userData, $notificationData));
    }
    public static function startStreak($userId= null,$startFlag = false){
		
		if(isset($_GET['LastUpdatedDate']) && !empty($_GET['LastUpdatedDate']) && $_GET['LastUpdatedDate'] != null){
				$dt  = $_GET['LastUpdatedDate']; // this is for testing mode only
		}else{
			$dt  = date("Y-m-d");
		}
        $userStreak = UserStreak::where('user_id',$userId)->first();
        /** if streak is not created then create it */
        if(!$userStreak){
            $userStreak                     =   new  UserStreak();
            $userStreak->user_id            =   $userId;
            $userStreak->last_updated_at    =   $dt;
            $userStreak->started_at         =   $dt;
			$userStreak->last_streak_ended         =  null;
            $userStreak->save();
        }else{
			
			
            $currentDate        =   date_create($dt);
            $previousDate       =   date_create($userStreak->last_updated_at);
            $daysDifference     =   date_diff($currentDate,$previousDate);
            $daysDifference     =   (int)$daysDifference->format("%a");
			
			
			$startDate       	 =   date_create($userStreak->started_at);
			$daysDifference22     =   date_diff($previousDate,$startDate);
            $daysDifference22     =   (int)$daysDifference22->format("%a");
			
								
			$startDate       	 =   date_create($userStreak->started_at);
			$daysDifference33     =   date_diff($currentDate,$startDate);
            $daysDifference33     =   (int)$daysDifference33->format("%a");
			
			
			//echo $daysDifference. " ".$daysDifference33; 
			 
            /* if current date and previous date has more than 1 day difference then reset streak */
            if($userStreak->status == 1   ){  
				if( $daysDifference > 1  && ( $daysDifference33 <= 7 ||  $userStreak->point_earned < 7 )  ) {
					$userStreak->day01 = $userStreak->day02 = $userStreak->day03 = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
					$userStreak->status    =   0;
					$userStreak->last_updated_at    =    null;
					$userStreak->started_at         =   null;
					$userStreak->notification         =   0;
					$userStreak->point_earned         =   0;
					$userStreak->last_streak_ended         =  null;
					$userStreak->save(); 
				}
            }elseif($userStreak->status == 0  && $startFlag){
                $userStreak->day01 = $userStreak->day02 = $userStreak->day03
                = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
                $userStreak->status    =   1;
                $userStreak->last_updated_at    =   $dt;
                $userStreak->started_at         =   $dt;
                $userStreak->notification         =   0;
				$userStreak->point_earned         =   1;
				$userStreak->last_streak_ended         =  null;
                $userStreak->save();
            }
			
			if($userStreak->status == 1){				
				if( $userStreak->point_earned <= 6 && $userStreak->last_updated_at != $dt){ 
					$userStreak->point_earned    =   $userStreak->point_earned + 1;
				}
				$userStreak->last_updated_at    =   $dt;
				$userStreak->save();	
			}
			if($userStreak->status == 1 &&  $userStreak->notification == 0 && $userStreak->point_earned == 7){
                $userStreak->notification = 1;
                $userStreak->save();
                $receiverDetails		 = 	User::where('id',$userId)->first();
                $notification_data = ['user_id'=> $receiverDetails->id,'title'=> 'Streak completed successfully.',
                'description'=>"You have completed streak successfully. Please collect your rewards.",
                'type'=>'StreakReward','link_id'=>0];
                Helper2::sendPushNotification($receiverDetails,$notification_data);
            }
			
        }
    }
   
   
   static function startStreak_old($userId = null, $startFlag = false)
{
    $userStreak = UserStreak::where('user_id', $userId)->first();
    /* if streak is not created then create it */
    if (!$userStreak) {
        $userStreak = new UserStreak();
        $userStreak->user_id = $userId;
        $userStreak->last_updated_at = date("Y-m-d");
        $userStreak->started_at = date("Y-m-d");
        $userStreak->save();
    } else {
        if (isset($_GET['LastUpdatedDate'])) {
            $dt = $_GET['LastUpdatedDate']; // this is for testing mode only
        } else {
            $dt = date("Y-m-d");
        }
        $currentDate = date_create($dt);
        $previousDate = date_create($userStreak->last_updated_at);
        $daysDifference = date_diff($currentDate, $previousDate);
        $daysDifference = (int)$daysDifference->format("%a");

        $startDate = date_create($userStreak->started_at);
        $daysDifference2 = date_diff($currentDate, $startDate);
        $daysDifference2 = (int)$daysDifference2->format("%a");

        /* if  user start the streak */
        if ($userStreak->status == 0 && $startFlag) {
            $userStreak->day01 = $userStreak->day02 = $userStreak->day03
                = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
            $userStreak->status = 1;
            $userStreak->last_updated_at = $dt;
            $userStreak->started_at = $dt;
            $userStreak->notification = 0;
            $userStreak->save();
        }

        /* if current date and previous date has more than 1
         day difference then reset streak */
        if ($userStreak->status == 1 && ($daysDifference > 1)) {
            $userStreak->day01 = $userStreak->day02 = $userStreak->day03
                = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
            $userStreak->status = 0;
            $userStreak->last_updated_at = null;
            $userStreak->started_at = null;
            $userStreak->notification = 0;
            $userStreak->save();
        }

        if ($userStreak->status == 1 && $daysDifference2 >= 6 && $userStreak->notification == 0) {
            $userStreak->notification = 1;
            $userStreak->save();
            $receiverDetails = User::where('id', $userId)->first();
            $notification_data = [
                'user_id' => $receiverDetails->id,
                'title' => 'Streak completed successfully.',
                'description' => "You have completed streak successfully. Please collect your rewards.",
                'type' => 'StreakReward',
                'link_id' => 0
            ];
            Helper2::sendPushNotification($receiverDetails, $notification_data);
        }

        // Reset streak and prepare for the next cycle
        if ($userStreak->status == 1 && $daysDifference2 >= 7) {
            $userStreak->day01 = $userStreak->day02 = $userStreak->day03
                = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
            $userStreak->status = 0;
            $userStreak->notification = 0;
            $userStreak->started_at = $dt;
            $userStreak->last_updated_at = $dt;
            $userStreak->save();
        }

        if ($userStreak->status == 1) {
            $userStreak->last_updated_at = $dt;
            $userStreak->save();
        }
    }
}
}

