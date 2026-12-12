<?php

use App\Enums\Locale;
use App\Enums\QuestionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('topic_id')->constrained()->cascadeOnDelete();
            $table->enum('locale', array_column(Locale::cases(), 'value'));
            $table->enum('type', array_column(QuestionType::cases(), 'value'));
            $table->unsignedTinyInteger('difficulty');
            $table->text('prompt');
            $table->text('flawed_statement')->nullable();
            $table->json('key_points');
            $table->foreignUuid('ai_run_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['topic_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
