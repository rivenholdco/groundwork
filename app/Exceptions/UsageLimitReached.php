<?php

namespace App\Exceptions;

use Exception;

/**
 * The learner used up a limit that protects the free AI quota. The message is shown to them.
 */
class UsageLimitReached extends Exception {}
