<?php

namespace App\Enums;

enum CoverageDecision: string
{
    case Retrieval = 'retrieval';
    case Ai = 'ai';
}
