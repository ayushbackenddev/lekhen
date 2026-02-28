<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\Referral;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Str;

class ReferralService
{
    /**
     * Generate a unique referral code for a user
     */
    public function generateReferralCode(User $user): string
    {
        $firstTwoLetters = substr($user->first_name, 0, 2);
        do {
            $code = strtoupper($firstTwoLetters . Str::random(6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }

    /**
     * Get referral reward amount from settings
     */
    public function getReferralRewardAmount(): float
    {
        $setting = GeneralSetting::where('unique_name', 'referral_reward_amount')->first();
        return $setting ? (float) $setting->value : 0;
    }

    /**
     * Process referral when a new user signs up with a referral code
     */
    public function processReferral(User $newUser, string $referralCode): bool
    {
        $referrer = User::where('referral_code', $referralCode)->first();

        if (!$referrer || $referrer->id === $newUser->id) {
            return false;
        }

        // Check if referral already exists
        $existingReferral = Referral::where('referrer_id', $referrer->id)
            ->where('referred_user_id', $newUser->id)
            ->first();

        if ($existingReferral) {
            return false;
        }

        $rewardAmount = $this->getReferralRewardAmount();

        // Create referral record
        $referral = Referral::create([
            'referrer_id' => $referrer->id,
            'referred_user_id' => $newUser->id,
            'reward_amount' => $rewardAmount,
            'status' => 'pending',
        ]);

        // Update new user with referrer info
        $newUser->update([
            'referred_by' => $referrer->id,
        ]);

        // Credit the referrer's wallet using the wallet ledger
        if ($rewardAmount > 0) {
            $previousBalance = function_exists('getWalletBalance') ? getWalletBalance($referrer->id) : 0;
            $walletEntry = Wallet::create([
                'user_id' => $referrer->id,
                'amount' => $rewardAmount,
                'total_amount' => ($previousBalance ?? 0) + $rewardAmount,
                'type' => 1, // credit
                'status' => 2, // completed
            ]);

            // Update user's cached wallet field if present
            $referrer->wallet = number_format((function_exists('getWalletBalance') ? getWalletBalance($referrer->id) : ($previousBalance + $rewardAmount)), 2, '.', '');
            $referrer->save();

            // Mark referral as completed
            $referral->update([
                'status' => 'completed',
                'notes' => 'Reward of ' . $rewardAmount . ' credited to referrer wallet',
            ]);
        }

        return true;
    }

    /**
     * Get referral stats for a user
     */
    public function getReferralStats(User $user): array
    {
        $referrals = $user->referrals()->get();
        $completedReferrals = $referrals->where('status', 'completed')->count();
        $totalRewardEarned = $referrals->where('status', 'completed')->sum('reward_amount');

        return [
            'total_referrals' => $referrals->count(),
            'completed_referrals' => $completedReferrals,
            'total_reward_earned' => $totalRewardEarned,
            'referral_code' => $user->referral_code,
        ];
    }

    /**
     * Get list of users referred by a specific user
     */
    public function getReferredUsers(User $user, int $limit = 50, int $offset = 0): array
    {
        $referrals = Referral::where('referrer_id', $user->id)
            ->with('referredUser')
            ->latest()
            ->limit($limit)
            ->offset($offset)
            ->get();

        return $referrals->map(function ($referral) {
            return [
                'id' => $referral->referred_user_id,
                'name' => $referral->referredUser->first_name . ' ' . $referral->referredUser->last_name,
                'email' => $referral->referredUser->email,
                'mobile' => $referral->referredUser->mobile,
                'reward_amount' => $referral->reward_amount,
                'status' => $referral->status,
                'referred_date' => $referral->created_at,
            ];
        })->toArray();
    }
}
