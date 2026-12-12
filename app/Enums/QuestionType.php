<?php

namespace App\Enums;

enum QuestionType: string
{
    case Why = 'why';
    case WhatIf = 'what_if';
    case Explain = 'explain';
    case SpotMistake = 'spot_mistake';

    public function label(): string
    {
        return match ($this) {
            self::Why => __('Why?'),
            self::WhatIf => __('What would happen if?'),
            self::Explain => __('Explain in your own words'),
            self::SpotMistake => __('Spot the mistake'),
        };
    }
}
