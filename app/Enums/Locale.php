<?php

namespace App\Enums;

enum Locale: string
{
    case English = 'en';
    case Indonesian = 'id';

    /**
     * The language of this request, as chosen by the SetLocale middleware.
     */
    public static function current(): self
    {
        return self::from(app()->getLocale());
    }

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
