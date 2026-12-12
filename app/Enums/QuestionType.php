<?php

namespace App\Enums;

enum QuestionType: string
{
    case Why = 'why';
    case WhatIf = 'what_if';
    case Explain = 'explain';
    case SpotMistake = 'spot_mistake';
}
