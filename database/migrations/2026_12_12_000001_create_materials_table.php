<?php

use App\Enums\MaterialStatus;
use App\Enums\SourceType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->enum('source_type', array_column(SourceType::cases(), 'value'));
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->unsignedInteger('char_count')->default(0);
            $table->enum('status', array_column(MaterialStatus::cases(), 'value'));
            $table->string('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
