<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chunks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('material_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            // Pasted text has no pages.
            $table->unsignedSmallInteger('page')->nullable();
            $table->text('content');
            $table->json('embedding')->nullable();

            $table->unique(['material_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chunks');
    }
};
