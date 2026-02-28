<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class ReferralController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Referral::with(['referrer', 'referredUser'])->orderBy('created_at', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('referrer', function ($row) {
                    return ($row->referrer->first_name ?? '-') . ' ' . ($row->referrer->last_name ?? '');
                })
                ->addColumn('referral_code', function ($row) {
                    return ($row->referrer->referral_code ?? '-');
                })
                ->addColumn('referred', function ($row) {
                    return ($row->referredUser->first_name ?? '-') . ' ' . ($row->referredUser->last_name ?? '');
                })
                ->editColumn('reward_amount', function ($row) {
                    return number_format($row->reward_amount, 2);
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '';
                })
                ->editColumn('status', function ($row) {
                    return function_exists('get_badge_html') ? get_badge_html($row->status) : $row->status;
                })
                ->rawColumns(['status'])
                ->make(true);
        }

        return view('admin.referrals.index', [
            'title' => 'Referrals',
            'breadcrumbs' => [
                'Referrals' => route('admin.referrals.index'),
            ]
        ]);
    }
}
