<?php

namespace App\Enums;

enum KeyPointStatus: string
{
    case Covered = 'covered';
    case Partial = 'partial';
    case Missing = 'missing';

    public function label(): string
    {
        return match ($this) {
            self::Covered => __('You got this'),
            self::Partial => __('Partly there'),
            self::Missing => __('Missing'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Covered => 'green',
            self::Partial => 'amber',
            self::Missing => 'red',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Covered => 'check',
            self::Partial => 'minus',
            self::Missing => 'x-mark',
        };
    }
}
