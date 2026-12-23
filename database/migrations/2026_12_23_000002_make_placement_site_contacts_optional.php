<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_placements', function (Blueprint $table) {
            $table->string('customer_pic', 100)->nullable()->change();
            $table->string('contact', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        foreach (['customer_pic', 'contact'] as $column) {
            DB::table('asset_placements')->whereNull($column)->update([$column => '']);
        }

        Schema::table('asset_placements', function (Blueprint $table) {
            $table->string('customer_pic', 100)->nullable(false)->change();
            $table->string('contact', 100)->nullable(false)->change();
        });
    }
};
