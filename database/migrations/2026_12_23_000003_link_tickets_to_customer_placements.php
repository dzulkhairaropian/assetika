<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('asset_placement_id')->nullable()->constrained('asset_placements')->nullOnDelete();
            $table->string('placement_event', 24)->nullable();
            $table->unique(['asset_placement_id', 'placement_event'], 'tickets_placement_event_unique');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['asset_placement_id']);
            $table->dropUnique('tickets_placement_event_unique');
            $table->dropColumn(['asset_placement_id', 'placement_event']);
        });
    }
};
