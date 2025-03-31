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

        $userStreak = UserStreak::where('user_id',$userId)->first();
        /** if streak is not created then create it */
        if(!$userStreak){
            $userStreak                     =   new  UserStreak();
            $userStreak->user_id            =   $userId;
            $userStreak->last_updated_at    =   date("Y-m-d");
            $userStreak->started_at         =   date("Y-m-d");
            $userStreak->save();
        }else{
            $currentDate        =   date_create(date("Y-m-d"));
            $previousDate       =   date_create($userStreak->last_updated_at);
            $daysDifference     =   date_diff($currentDate,$previousDate);
            $daysDifference     =   (int)$daysDifference->format("%a");
            /* if current date and previous date has more than 1
             day difference then reset streak */
            if($userStreak->status == 1 && ( $daysDifference > 1 && $daysDifference < 8 )  ){
                $userStreak->day01 = $userStreak->day02 = $userStreak->day03
                = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
                $userStreak->status    =   0;
                $userStreak->last_updated_at    =    null;
                $userStreak->started_at         =   null;
                $userStreak->notification         =   0;
                $userStreak->save();
            }elseif($userStreak->status == 0  && $startFlag){
                $userStreak->day01 = $userStreak->day02 = $userStreak->day03
                = $userStreak->day04 = $userStreak->day05 = $userStreak->day06 = $userStreak->day07 = 0;
                $userStreak->status    =   1;
                $userStreak->last_updated_at    =   date("Y-m-d");
                $userStreak->started_at         =   date("Y-m-d");
                $userStreak->notification         =   0;
                $userStreak->save();
            }elseif($userStreak->status == 1 && $daysDifference > 7 && $userStreak->notification == 0){
                $userStreak->notification = 1;
                $userStreak->save();
                $receiverDetails		 = 	User::where('id',$userId)->first();
                $notification_data = ['user_id'=> $receiverDetails->id,'title'=> 'Streak completed successfully.',
                'description'=>"You have completed streak successfully. Please collect your rewards.",
                'type'=>'StreakReward','link_id'=>0];
                Helper2::sendPushNotification($receiverDetails,$notification_data);
            }elseif($userStreak->status == 1 && $daysDifference < 8){
                $userStreak->last_updated_at    =   date("Y-m-d");
                $userStreak->save();
            }
        }
    }

}

