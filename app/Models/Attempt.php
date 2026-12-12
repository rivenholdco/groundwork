<?php

namespace App\Models;

use App\Enums\InputType;
use App\Enums\MarkedBy;
use Database\Factories\AttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One marked answer. The score is always calculated by code from the marks.
 *
 * @property string $id
 * @property string $question_id
 * @property string $user_id
 * @property string $answer
 * @property InputType $input_type
 * @property list<array{key_point_id: string, status: string, comment: string|null}> $marks
 * @property list<array{claim: string, correction: string, quote: string, chunk_id: string, page: int|null}> $misconceptions
 * @property int $score
 * @property string|null $feedback
 * @property MarkedBy $marked_by
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'answer', 'input_type', 'marks', 'misconceptions', 'score', 'feedback', 'marked_by'])]
class Attempt extends Model
{
    /** @use HasFactory<AttemptFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_type' => InputType::class,
            'marks' => 'array',
            'misconceptions' => 'array',
            'marked_by' => MarkedBy::class,
        ];
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
