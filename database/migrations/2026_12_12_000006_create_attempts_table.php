<?php

use App\Enums\InputType;
use App\Enums\MarkedBy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('question_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->text('answer');
            $table->enum('input_type', array_column(InputType::cases(), 'value'));
            $table->json('marks');
            $table->json('misconceptions');
            $table->unsignedTinyInteger('score');
            $table->text('feedback')->nullable();
            $table->enum('marked_by', array_column(MarkedBy::cases(), 'value'));
            $table->timestamps();

            $table->index(['question_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
    }
};
