<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('license_tag')->nullable()->unique()->after('id');
        });

        DB::table('licenses')->select('id')->orderBy('id')->chunkById(500, function ($licenses) {
            foreach ($licenses as $license) {
                DB::table('licenses')->where('id', $license->id)->update([
                    'license_tag' => 'LIC-'.str_pad((string) $license->id, 3, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropColumn('license_tag');
        });
    }
};
