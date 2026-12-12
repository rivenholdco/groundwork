<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\File;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Learners' files are never kept: each one is deleted as soon as its text has been read.
 */
trait DiscardsUploads
{
    private function discard(TemporaryUploadedFile $upload): void
    {
        // Livewire keeps the original file name in a .json file next to the upload.
        File::delete([$upload->getRealPath(), $upload->getRealPath().'.json']);
    }
}
