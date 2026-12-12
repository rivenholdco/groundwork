<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Loads versioned prompts from resources/prompts/{name}.{version}.md and fills their {{placeholders}}.
 */
class PromptLoader
{
    /**
     * @param  array<string, string|int>  $variables
     */
    public function load(string $name, string $version, array $variables): Prompt
    {
        $template = File::get(resource_path("prompts/{$name}.{$version}.md"));

        // One pass only, so a "{{placeholder}}" inside the learner's own text is left alone.
        $text = preg_replace_callback(
            '/\{\{\s*(\w+)\s*\}\}/',
            fn (array $match): string => (string) ($variables[$match[1]]
                ?? throw new InvalidArgumentException("Prompt [{$name}.{$version}] needs a value for [{$match[1]}].")),
            $template,
        );

        return new Prompt($name, $version, trim((string) $text));
    }
}
