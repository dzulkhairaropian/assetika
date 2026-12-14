<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ga_asset_assignments', function (Blueprint $table) {
            $table->string('handover_number')->nullable()->unique();
        });

        DB::table('ga_asset_assignments')->select('id', 'assigned_at')->orderBy('id')->chunkById(500, function ($assignments) {
            foreach ($assignments as $assignment) {
                DB::table('ga_asset_assignments')->where('id', $assignment->id)->update([
                    'handover_number' => 'BAST-GA/'.date('Ym', strtotime($assignment->assigned_at)).'/'.str_pad((string) $assignment->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('ga_asset_assignments', function (Blueprint $table) {
            $table->dropColumn('handover_number');
        });
    }
};
