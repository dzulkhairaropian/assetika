<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->timestamp('replacement_requested_at')->nullable();
            $table->foreignId('replacement_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('replacement_request_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replacement_requested_by');
            $table->dropColumn(['replacement_requested_at', 'replacement_request_reason']);
        });
    }
};
