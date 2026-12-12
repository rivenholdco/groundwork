<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Log of every model call: which prompt, which provider, what came back and whether it passed validation.
 *
 * @property string $id
 * @property string $material_id
 * @property string $prompt_name
 * @property string $prompt_version
 * @property string $provider
 * @property string $model
 * @property string $input_hash
 * @property array<string, mixed>|null $output
 * @property bool $valid
 * @property list<string>|null $errors
 * @property int $latency_ms
 * @property Carbon $created_at
 */
#[Fillable(['material_id', 'prompt_name', 'prompt_version', 'provider', 'model', 'input_hash', 'output', 'valid', 'errors', 'latency_ms'])]
class AiRun extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'output' => 'array',
            'valid' => 'boolean',
            'errors' => 'array',
        ];
    }
}
