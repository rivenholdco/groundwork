<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Outputs quote the material, so deleting the material must delete its runs too.
            $table->foreignUuid('material_id')->constrained()->cascadeOnDelete();
            $table->string('prompt_name');
            $table->string('prompt_version');
            $table->string('provider');
            $table->string('model');
            $table->char('input_hash', 64);
            $table->json('output')->nullable();
            $table->boolean('valid');
            $table->json('errors')->nullable();
            $table->unsignedInteger('latency_ms');
            $table->timestamp('created_at');

            $table->index(['material_id', 'input_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
    }
};
