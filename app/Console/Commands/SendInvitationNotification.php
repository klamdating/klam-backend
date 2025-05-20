<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Carbon\Carbon;
use DB;
use App\Helper2\Helper2;
use Illuminate\Support\Facades\Log;
use Exception;

class SendInvitationNotification extends Command
{
    protected $signature = 'notify:invitations';
    protected $description = 'Send push notifications 15 minutes before invitation time';

    public function handle()
    {
        try {
            $this->expireOldInvitations();
            $this->sendUpcomingInvitationNotifications();
            $this->info('Invitation notifications sent successfully.');
        } catch (Exception $e) {
            Log::error('Error in SendInvitationNotification: ' . $e->getMessage(), ['exception' => $e]);
            $this->error('An error occurred. Check logs for details.');
        }

        return Command::SUCCESS;
    }

    private function expireOldInvitations(): void
    {
        $cutoffTime = Carbon::now()->subHours(24);

        // Expire invitations older than 24 hours
        DB::table('invitations')
            ->where('status', 0)
            ->whereNotNull('invitation_time')
            ->where('created_at', '<=', $cutoffTime)
            ->update(['status' => 1]);

        // Expire invitations where time has passed and no messages were sent
        DB::table('invitations')
            ->where('status', 0)
            ->whereNull('last_message_from')
            ->where('invitation_time', '<=', Carbon::now())
            ->update(['status' => 1]);
    }

    private function sendUpcomingInvitationNotifications(): void
    {
        $targetTime = Carbon::now()->addMinutes(15);
        $logFile = storage_path('logs/cronlog_' . Carbon::now()->format('Y-m-d') . '.log');

        $invitations = DB::table('invitations')
            ->where('status', 2)
            ->whereBetween('invitation_time', [
                $targetTime->copy()->subSeconds(30),
                $targetTime->copy()->addSeconds(30)
            ])
            ->whereNull('last_message_from')
            ->get();

        if ($invitations->isEmpty()) {
            Log::info('No upcoming invitations found for notification.');
            return;
        }

        foreach ($invitations as $invitation) {
            DB::table('invitations')
                ->where('id', $invitation->id)
                ->update([
                    'last_message_from' => $invitation->from_id,
                    'last_message_to' => $invitation->to_id
                ]);

            $this->sendNotificationToUser($invitation->from_id, $invitation->id, 'FromUser', $logFile);
            $this->sendNotificationToUser($invitation->to_id, $invitation->id, 'ToUser', $logFile);

            $this->logMessage($logFile, 'Invitation notifications sent successfully at: ' . Carbon::now());
        }
    }

    private function sendNotificationToUser($userId, $invitationId, $userType, $logFile): void
    {
        $user = User::find($userId);

        if (!$user) {
            $this->logMessage($logFile, "User not found: {$userType} ID {$userId}");
            return;
        }

        $notificationData = [
            'user_id'     => $user->id,
            'type'        => 'InvitationReminder',
            'title'       => 'Upcoming Date Invitation',
            'description' => 'Your meeting will start in 15 minutes.',
            'link_id'     => $invitationId,
        ];

        Helper2::sendPushNotification($user, $notificationData);
        $this->logMessage($logFile, "Notification sent to {$userType}: {$user->id} for Invitation: {$invitationId}");
    }

    private function logMessage(string $logFile, string $message): void
    {
        file_put_contents($logFile, $message . PHP_EOL, FILE_APPEND);
    }
}
