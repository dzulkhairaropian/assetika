<?php

use App\Models\AssetPlacement;
use App\Models\Ticket;
use App\Services\AssetTicketService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Ticket::withoutEvents(function () {
            AssetPlacement::with(['asset.product.category', 'internalPic', 'previousPlacement', 'replacement'])
                ->chunkById(100, function ($placements) {
                    foreach ($placements as $placement) {
                        DB::transaction(function () use ($placement) {
                            AssetTicketService::recordPlacement($placement);
                            if ($placement->returned_at && ! $placement->replacement) {
                                AssetTicketService::recordPlacement($placement, true);
                            }
                        });
                    }
                });
        });
    }

    public function down(): void
    {
        // Preserve historical tickets and any subsequent replies.
    }
};
