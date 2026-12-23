<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placement_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_placement_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 24);
            $table->string('number')->unique();
            $table->json('parties');
            $table->foreignId('created_by')->constrained('users');
            $table->string('signed_path')->nullable();
            $table->timestamps();
            $table->unique(['asset_placement_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placement_documents');
    }
};
