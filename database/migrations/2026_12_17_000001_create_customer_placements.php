<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('name', 150);
            $table->unique(['company_id', 'name']);
            $table->timestamps();
        });

        Schema::create('customer_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->string('name', 150);
            $table->string('address', 300);
            $table->unique(['customer_id', 'name']);
            $table->timestamps();
        });

        Schema::create('asset_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('asset_id')->constrained();
            $table->foreignId('customer_site_id')->constrained();
            $table->foreignId('internal_pic_id')->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('replaces_id')->nullable()->constrained('asset_placements');
            $table->string('customer_pic', 100);
            $table->string('contact', 100);
            $table->string('purpose', 32);
            $table->string('instrument')->nullable();
            $table->string('notes', 500)->nullable();
            $table->date('placed_at');
            $table->date('expected_return_date')->nullable()->index();
            $table->string('handover_number')->unique();
            $table->json('handover_snapshot');
            $table->string('signed_path')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users');
            $table->date('returned_at')->nullable();
            $table->string('return_number')->nullable()->unique();
            $table->string('return_condition', 300)->nullable();
            $table->string('received_by')->nullable();
            // NULL permits multiple closed placements for the same asset.
            $table->boolean('active')->nullable()->default(true);
            $table->unique(['asset_id', 'active']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_placements');
        Schema::dropIfExists('customer_sites');
        Schema::dropIfExists('customers');
    }
};
