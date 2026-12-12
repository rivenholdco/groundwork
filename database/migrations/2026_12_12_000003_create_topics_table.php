<?php

use App\Enums\TopicSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topics', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('material_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title');
            $table->text('summary');
            $table->enum('source', array_column(TopicSource::cases(), 'value'));
            $table->unsignedTinyInteger('difficulty')->default(2);
            $table->unsignedTinyInteger('review_step')->default(0);
            $table->timestamp('next_review_at')->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'position']);
        });

        Schema::create('chunk_topic', function (Blueprint $table) {
            $table->foreignUuid('chunk_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('topic_id')->constrained()->cascadeOnDelete();

            $table->primary(['chunk_id', 'topic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chunk_topic');
        Schema::dropIfExists('topics');
    }
};
