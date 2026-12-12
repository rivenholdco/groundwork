<?php

namespace App\Services\Ai;

readonly class Prompt
{
    public function __construct(
        public string $name,
        public string $version,
        public string $text,
    ) {}

    /**
     * The same prompt, telling the model what was wrong with its previous answer.
     *
     * @param  list<string>  $errors
     */
    public function withErrors(array $errors): self
    {
        $note = "\n\nYour previous answer failed these checks:\n- ".implode("\n- ", $errors)."\nReturn a corrected answer.";

        return new self($this->name, $this->version, $this->text.$note);
    }
}
