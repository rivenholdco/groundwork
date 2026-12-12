<?php

namespace App\Exceptions;

use Exception;

/**
 * No provider gave a valid answer, even after the retry. Callers must show their fallback.
 */
class AiUnavailable extends Exception {}
