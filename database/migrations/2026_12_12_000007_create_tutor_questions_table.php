<?php

use App\Enums\CoverageDecision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutor_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('material_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->text('answer')->nullable();
            $table->boolean('covered');
            $table->json('quotes');
            $table->enum('decided_by', array_column(CoverageDecision::cases(), 'value'));
            $table->foreignUuid('ai_run_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['material_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_questions');
    }
};
