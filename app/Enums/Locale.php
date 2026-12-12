<?php

namespace App\Enums;

enum Locale: string
{
    case English = 'en';
    case Indonesian = 'id';

    /**
     * The language's name as written in prompts and in the language switch.
     */
    public function languageName(): string
    {
        return match ($this) {
            self::English => 'English',
            self::Indonesian => 'Bahasa Indonesia',
        };
    }
}
