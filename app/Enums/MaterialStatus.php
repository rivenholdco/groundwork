<?php

namespace App\Enums;

enum MaterialStatus: string
{
    case Extracting = 'extracting';
    case FindingTopics = 'topics';
    case Embedding = 'embedding';
    case Ready = 'ready';
    case Failed = 'failed';
}
