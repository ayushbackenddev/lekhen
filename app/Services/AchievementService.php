<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\SellerAchievement;

class AchievementService
{
    public function getQuarterDateRange($year, $quarter)
    {
        $quarters = [
            1 => ['01-01', '03-31'],
            2 => ['04-01', '06-30'],
            3 => ['07-01', '09-30'],
            4 => ['10-01', '12-31'],
        ];

        return [
            Carbon::parse($year . '-' . $quarters[$quarter][0])->startOfDay(),
            Carbon::parse($year . '-' . $quarters[$quarter][1])->endOfDay()
        ];
    }

    public function generateQuarterlyAchievements($year, $quarter)
    {
        [$start, $end] = $this->getQuarterDateRange($year, $quarter);

        $leaders = DB::table('users as sellers')
            ->whereNull('sellers.deleted_at')
            ->leftJoin('reviews as r', function ($join) use ($start, $end) {
                $join->on('r.review_to', '=', 'sellers.id')
                    ->whereBetween('r.created_at', [$start, $end]);
            })
            ->leftJoin('auction_wons as aw', function ($join) use ($start, $end) {
                $join->on('aw.seller_id', '=', 'sellers.id')
                    ->where('aw.status', 'completed')
                    ->whereBetween('aw.created_at', [$start, $end]);
            })
            ->select(
                'sellers.id',
                DB::raw('(COUNT(DISTINCT r.id) + COUNT(DISTINCT aw.id)) as total_score')
            )
            ->groupBy('sellers.id')
            ->orderByDesc('total_score')
            ->limit(3)
            ->get();

        $badges = ['Gold', 'Silver', 'Bronze'];

        foreach ($leaders as $index => $leader) {

            SellerAchievement::updateOrCreate(
                [
                    'seller_id' => $leader->id,
                    'year' => $year,
                    'quarter' => $quarter,
                ],
                [
                    'badge' => $badges[$index],
                    'total_score' => $leader->total_score,
                ]
            );
        }

        return $leaders;
    }

    public function getLeaderboard($year, $quarter)
    {
        return SellerAchievement::where('year', $year)
            ->where('quarter', $quarter)
            ->orderByRaw("FIELD(badge, 'Gold', 'Silver', 'Bronze')")
            ->get();
    }

    public function getUserHistory($sellerId)
    {
        return SellerAchievement::where('seller_id', $sellerId)
            ->orderByDesc('year')
            ->orderByDesc('quarter')
            ->get();
    }
}
