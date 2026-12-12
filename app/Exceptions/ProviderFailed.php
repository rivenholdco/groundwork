<?php

namespace App\Exceptions;

use Exception;

/**
 * One AI provider could not answer (timeout, rate limit, unreadable response). The next one is tried.
 */
class ProviderFailed extends Exception {}
