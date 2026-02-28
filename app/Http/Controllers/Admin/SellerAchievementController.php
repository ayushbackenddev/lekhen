<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AchievementService;
use App\Models\User;

class SellerAchievementController extends Controller
{
    public function index(Request $request, AchievementService $service)
    {
        $year = $request->get('year', now()->year);
        $month = now()->month;
        $currentQuarter = intdiv($month - 1, 3) + 1;
        $quarter = $request->get('quarter', $currentQuarter);

        $achievements = $service->getLeaderboard($year, $quarter);

        $sellerIds = $achievements->pluck('seller_id')->unique()->toArray();
        if (!empty($sellerIds)) {
            $sellers = User::whereIn('id', $sellerIds)
                ->get()
                ->mapWithKeys(function ($u) {
                    $display = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                    if (empty($display)) {
                        $display = $u->nickname ?? $u->email ?? 'N/A';
                    }
                    return [$u->id => $display];
                })->toArray();
        } else {
            $sellers = [];
        }

        return view('admin.seller_achievements.index', compact('achievements', 'sellers', 'year', 'quarter'));
    }
}
