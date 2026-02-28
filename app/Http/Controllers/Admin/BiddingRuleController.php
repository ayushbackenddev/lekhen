<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuctionWithdrawCharge;
use App\Models\Content;
use App\Models\PenaltyUnpaidInvoice;
use Illuminate\Http\Request;

class BiddingRuleController extends Controller
{
    public function termsConditions(Request $request) {
        $termsCondition = Content::where('type','bidding')->first();

        return view('admin.bidding-rule.edit', [
            'title' => __('admin.terms_condition_bidding'),
            'user' => $request->user(),
            'termsCondition' => $termsCondition,
            'breadcrumbs' => [
                __('admin.terms_condition_bidding') => route('admin.bidding-terms-conditions'),
            ]
        ]);
    }

    public function updateTermsConditions(Request $request, Content $content)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'required',
        ]);

        $content->title = $request->title;
        $content->content = $request->details;
        $content->save();
        flash_session('success', 'Terms & Condition updated successfully.');
        return redirect()->route('admin.contents.index');
    }

    public function showPenaltyUnpaidInvoiceForm(Request $request) {
        $requiredAmount = PenaltyUnpaidInvoice::where('is_active',1)->first();

        return view('admin.penaltyUnpaidInvoice.penalty-unpaid-invoice', [
            'title' => __('admin.penalty_unpaid_invoice'),
            'user' => $request->user(),
            'requiredAmount' => $requiredAmount,
            'breadcrumbs' => [
                __('admin.penalty_unpaid_invoice') => route('admin.penalty-unpaid-invoice'),
            ]
        ]);
    }

    public function updatePenaltyUnpaidInvoice(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'penalty_unpaid_invoice' => ['required'],
        ]);

        $percent = $request->penalty_unpaid_invoice;
        $requiredAmount = PenaltyUnpaidInvoice::where('is_active',1)->first();

        if(empty($requiredAmount))
        {
            $penaltyunpaidinvoice = new PenaltyUnpaidInvoice();
            $penaltyunpaidinvoice->percent = $percent;
            $penaltyunpaidinvoice->save();
        } else {
            $penaltyunpaidinvoice = PenaltyUnpaidInvoice::find($requiredAmount->id);
            $penaltyunpaidinvoice->percent = $percent;
            $penaltyunpaidinvoice->save();
        }

        return redirect()->back();
    }

    public function showAuctionProductWithdrawForm(Request $request) {
        $requiredAmount = AuctionWithdrawCharge::where('is_active',1)->first();

        return view('admin.productWithdrawCharge.auction_product_withdraw_charge', [
            'title' => __('admin.auction_withdraw_charge'),
            'user' => $request->user(),
            'requiredAmount' => $requiredAmount,
            'breadcrumbs' => [
                __('admin.auction_withdraw_charge') => route('admin.auction-product-withdraw-charge'),
            ]
        ]);
    }

    public function updateAuctionProductWithdraw(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'auction_withdraw_charge' => ['required'],
        ]);

        $percent = $request->auction_withdraw_charge;
        $requiredAmount = AuctionWithdrawCharge::where('is_active',1)->first();

        if(empty($requiredAmount))
        {
            $penaltyunpaidinvoice = new AuctionWithdrawCharge();
            $penaltyunpaidinvoice->percent = $percent;
            $penaltyunpaidinvoice->save();
        } else {
            $penaltyunpaidinvoice = AuctionWithdrawCharge::find($requiredAmount->id);
            $penaltyunpaidinvoice->percent = $percent;
            $penaltyunpaidinvoice->save();
        }

        return redirect()->back();
    }
}
