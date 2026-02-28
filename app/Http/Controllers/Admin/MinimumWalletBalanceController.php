<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiddingWalletRule;
use Illuminate\Http\Request;

class MinimumWalletBalanceController extends Controller
{
    public function showMinimumWalletBalanceForm(Request $request) {
        $requiredAmount = BiddingWalletRule::where('is_active',1)->first();

        return view('admin.minimumWalletBalance.minimum-wallet-balance', [
            'title' => __('admin.minimum_wallet_balance'),
            'user' => $request->user(),
            'requiredAmount' => $requiredAmount,
            'breadcrumbs' => [
                __('admin.minimum_wallet_balance') => route('admin.minimum-wallet-balance'),
            ]
        ]);
    }

    public function updateMinimumWalletBalance(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'minimum_wallet_balance' => ['required'],
        ]);

        $minimumWalletBalance = $request->minimum_wallet_balance;
        $requiredAmount = BiddingWalletRule::where('is_active',1)->first();

        if(empty($requiredAmount))
        {
            $biddingwalletrule = new BiddingWalletRule();
            $biddingwalletrule->min_wallet_percent = $minimumWalletBalance;
            $biddingwalletrule->save();
        }
        else
        {
            $biddingwalletrule = BiddingWalletRule::find($requiredAmount->id);
            $biddingwalletrule->min_wallet_percent = $minimumWalletBalance;
            $biddingwalletrule->save();
        }

        return redirect()->back();
    }
}
