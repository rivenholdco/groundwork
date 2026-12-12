<?php

namespace App\Exceptions;

use Exception;

/**
 * The material can't be used. The message is written for the learner and shown on the upload form.
 */
class UnreadableMaterial extends Exception
{
    public static function notAReadablePdf(): self
    {
        return new self(__('This PDF could not be read. It may be damaged or password-protected.'));
    }

    public static function tooManyPages(int $pages, int $max): self
    {
        return new self(__('This PDF has :pages pages. The limit is :max, so try one chapter at a time.', ['pages' => $pages, 'max' => $max]));
    }

    public static function tooLittleText(): self
    {
        return new self(__('There is not enough text to study here. Scanned pages have no readable text, so try pasting the text instead.'));
    }

    public static function tooMuchText(int $max): self
    {
        return new self(__('This material is too long. The limit is :max characters, so try one chapter at a time.', ['max' => number_format($max)]));
    }
}
