<?php

namespace App\Console\Commands;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoApproveProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:auto-approve';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto approve pending products after 24 hours';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $timeLimit = Carbon::now()->subHours(24);

        Log::info("Product approved command");

        Product::where('product_status', 'in_review')
            ->where('created_at', '<=', $timeLimit)
            ->update([
                'product_status' => 'active'
            ]);

        $this->info('Auto approval completed');
    }
}
