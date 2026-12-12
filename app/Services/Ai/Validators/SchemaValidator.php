<?php

namespace App\Services\Ai\Validators;

use App\Exceptions\InvalidAiOutput;
use Illuminate\Support\Facades\Validator;

/**
 * Checks the shape of a model's answer. Structured output makes a wrong shape unlikely, not impossible.
 */
class SchemaValidator
{
    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $rules
     *
     * @throws InvalidAiOutput
     */
    public function check(array $output, array $rules): void
    {
        $validator = Validator::make($output, $rules);

        if ($validator->fails()) {
            throw new InvalidAiOutput(array_values($validator->errors()->all()));
        }
    }
}
