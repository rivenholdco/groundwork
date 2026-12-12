<?php

namespace App\Enums;

enum MaterialStatus: string
{
    case FindingTopics = 'topics';
    case Embedding = 'embedding';
    case Ready = 'ready';
}
