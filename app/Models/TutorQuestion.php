<?php

namespace App\Models;

use App\Enums\CoverageDecision;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A learner's "ask your material" question and its grounded (or "not covered") answer.
 *
 * @property string $id
 * @property string $material_id
 * @property string $user_id
 * @property string $question
 * @property string|null $answer
 * @property bool $covered
 * @property list<array{quote: string, chunk_id: string, page: int|null}> $quotes
 * @property CoverageDecision $decided_by
 * @property string|null $ai_run_id
 */
#[Fillable(['user_id', 'question', 'answer', 'covered', 'quotes', 'decided_by', 'ai_run_id'])]
class TutorQuestion extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'covered' => 'boolean',
            'quotes' => 'array',
            'decided_by' => CoverageDecision::class,
        ];
    }

    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
