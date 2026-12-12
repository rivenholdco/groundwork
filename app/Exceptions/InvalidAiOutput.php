<?php

namespace App\Exceptions;

use Exception;

/**
 * The model answered, but a validator rejected the answer. The errors are sent back to the model on the retry.
 */
class InvalidAiOutput extends Exception
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}
