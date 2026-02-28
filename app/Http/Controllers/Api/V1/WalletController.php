<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Services\ValidationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class WalletController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    public function addAmountToWallet(Request $request)
    {
        // Validate amount
        $request->validate([
            'amount' => 'required',
        ]);

        $user = $request->user();

        $previousBalance = Wallet::where('user_id',$user->id)->latest()->pluck('total_amount')->first();

        if(is_null($previousBalance))
        {
            $wallet = new Wallet();
            $wallet->user_id = $user->id;
            $wallet->amount = $request->amount;
            $wallet->total_amount = $request->amount;
            $wallet->type = 1; // credit
            $wallet->save();
        }
        else
        {
            $wallet = new Wallet();
            $wallet->user_id = $user->id;
            $wallet->amount = $request->amount;
            $wallet->total_amount = $previousBalance + $request->amount;
            $wallet->type = 1; // credit
            $wallet->save();
        }

        $user->wallet = $user->wallet + $request->amount;
        $user->save();

        $wallet->amount = number_format($wallet->amount, 2, '.', '');
        $wallet->total_amount = number_format($wallet->total_amount, 2, '.', '');

        return ResponseHelper::send(200, __('api.success_balance_credit_successfully'), $wallet);
    }

    public function withdrawRequest(Request $request)
    {
        // Validate amount
        $request->validate([
            'amount' => 'required',
        ]);

        $user = $request->user();

        $walletBalance = getWalletBalance($user->id);

        // Record the debit transaction
        $wallet = new Wallet();
        $wallet->user_id = $user->id;
        $wallet->amount = $request->amount;
        $wallet->total_amount = $walletBalance - $request->amount;
        $wallet->type = 0; // debit
        $wallet->status = 2; // completed
        $wallet->bank_number = $request->bank_number;
        $wallet->bank_name = $request->bank_name;
        $wallet->isfc_code = $request->isfc_code;
        $wallet->account_name = $request->account_name;
        $wallet->admin_status = "in_review";
        $wallet->is_withdraw = "yes";

        $wallet->save();

        $user->wallet = $user->wallet - $request->amount;
        $user->save();

        return ResponseHelper::send(200, __('api.success_withdraw_successfully'), $wallet);
    }

    public function walletHistory(Request $request)
    {
        $user = $request->user();

        $history = Wallet::where('user_id', $user->id)
            ->latest()
            ->get();

        // Get latest balance from the most recent wallet entry
        $latestEntry = $history->first();
        $latestBalance = getWalletBalance($user->id) ?? "0.00";
        // $latestBalance = $user->wallet ?? "0.00";

        // Map transactions to formatted structure
        $transactions = $history->map(function ($item) {
            $title = __('wallet.deposit_completed');
            if($item->is_withdraw == "no"){
                $title = $item->type == 0
                    ? __('wallet.paid_to', ['ref' => ($item ? $item->order_id : '')])
                    : __('wallet.deposit_completed');
            }
            return [
                'title' => $title,
                'date_time' => $item->created_at, //Carbon::parse($item->created_at)->format('d M Y h:i A'),
                'amount' => ($item->type===1 ? '+F' : '-F') . number_format($item->amount, 2),
                'type' => $item->type == 0 ? 'Debit' : 'Credit', // 'credit' or 'debit'
            ];
        });

        // Final structured response
        $data = [
            'total_balance' => number_format($latestBalance, 2),
            'transactions' => $transactions,
        ];

        return ResponseHelper::send(200, __('api.success_wallet_history'), $data);
    }
}
