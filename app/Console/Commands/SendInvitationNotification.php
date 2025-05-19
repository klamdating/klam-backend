<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Carbon\Carbon;
use DB;
use App\Helper2\Helper2;
use Illuminate\Support\Facades\Log;

class SendInvitationNotification extends Command
{
    protected $signature = 'notify:invitations';
    protected $description = 'Send push notifications 15 minutes before invitation time';

    public function handle()
    {

        // Remove Invitation 24 hours ago from the current time 

        $cutoffTime = Carbon::now()->subHours(24);

        DB::table('invitations')
            ->where('status', 0)
            ->whereNotNull('invitation_time')
            ->where('created_at', '<=', $cutoffTime)
            ->update(['status' => 1]);


        // Invitation 24 hours ago from the current time

       $now = Carbon::now();
        DB::table('invitations')
            ->where('status',0)
            ->whereNull('last_message_from')
            ->where('invitation_time', '<=', $now)
            ->update(['status' => 1]);

    //end expire time cde
            
        $logFile = storage_path('logs/cronlog_' . Carbon::now()->format('Y-m-d') . '.log');
        // Define the target time
        $targetTime = Carbon::now()->addMinutes(15);
        // echo $targetTime->copy()->subSeconds(30);
        // Get invitations within the target time range
        $invitations = DB::table('invitations')
            ->where('status', 2)
            ->whereBetween('invitation_time', [
                $targetTime->copy()->subSeconds(30),
                $targetTime->copy()->addSeconds(30)
            ])
            ->whereNull('last_message_from')
            ->get();
        // Create the custom log file path
       
        
     

        foreach ($invitations as $invitation) {

            $logMessage = "Start sending invitation notifications: " . Carbon::now() . PHP_EOL;
            file_put_contents($logFile, $logMessage, FILE_APPEND);

            $invitationTime = Carbon::parse($invitation->invitation_time)->format('h:i A');
            DB::table('invitations')->where(['id' => $invitation->id])->update(['last_message_from' => $invitation->from_id, 'last_message_to' => $invitation->to_id]);
            $fromUser = User::find($invitation->from_id);
            $toUser = User::find($invitation->to_id);

            if ($fromUser) {
                $notificationData = [
                    "user_id"     => $fromUser->id,
                    "type"        => "InvitationReminder",
                    "title"       => "Upcoming Date Invitation",
                    "description" => "Your meeting will start in 15 minutes.",
                    "link_id"     => $invitation->id,
                ];
                Helper2::sendPushNotification($fromUser, $notificationData);

                // Log the message for FromUser
                $logMessage = "Notification sent to FromUser: {$fromUser->id} for Invitation: {$invitation->id}" . PHP_EOL;
                file_put_contents($logFile, $logMessage, FILE_APPEND);
            }

            if ($toUser) {
                $notificationData = [
                    "user_id"     => $toUser->id,
                    "type"        => "InvitationReminder",
                    "title"       => "Upcoming Date Invitation",
                    "description" => "Your meeting will start in 15 minutes.",
                    "link_id"     => $invitation->id,
                ];
                Helper2::sendPushNotification($toUser, $notificationData);

                // Log the message for ToUser
                $logMessage = "Notification sent to ToUser: {$toUser->id} for Invitation: {$invitation->id}" . PHP_EOL;
                file_put_contents($logFile, $logMessage, FILE_APPEND);
            }
             // Log the successful completion message
                $logMessage = 'Invitation notifications sent successfully at: ' . Carbon::now() . PHP_EOL;
                file_put_contents($logFile, $logMessage, FILE_APPEND);
                
        }

       

        $this->info('Invitation notifications sent successfully.');
        return Command::SUCCESS;
    }
}
