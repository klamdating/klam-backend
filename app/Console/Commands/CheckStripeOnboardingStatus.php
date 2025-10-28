<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Stripe\Stripe;
use Stripe\Account;
use Illuminate\Support\Facades\Log;

class CheckStripeOnboardingStatus extends Command
{
    protected $signature = 'stripe:check-onboarding';
    protected $description = 'Check if Stripe onboarding is complete for each user and update onboard_complete flag';

    public function handle()
    {
        Log::info('Stripe Onboarding Check: Command started at ' . now());

        Stripe::setApiKey(config('services.stripe.secret'));

        $users = User::whereNotNull('stripe_account_id')->get();

        foreach ($users as $user) {
            try {
                $account = Account::retrieve($user->stripe_account_id);

                $isComplete = (
                    $account->details_submitted &&
                    isset($account->capabilities['transfers']) &&
                    $account->capabilities['transfers'] === 'active'
                );

                $user->onboard_complete = $isComplete ? 1 : 0;
                $user->save();

                $status = $isComplete ? 'COMPLETED' : 'PENDING';
                $message = "User ID {$user->id}: Onboarding {$status}";
                
                $this->info($message);
                Log::info("Stripe Onboarding Check: " . $message);

            } catch (\Exception $e) {
                $errorMessage = "Error checking user ID {$user->id}: " . $e->getMessage();
                $this->error($errorMessage);
                Log::error("Stripe Onboarding Check: " . $errorMessage);
            }
        }

        Log::info('Stripe Onboarding Check: Command finished at ' . now());
    }
}

