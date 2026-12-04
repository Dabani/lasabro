<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Http\UploadedFile;

/** Stores the one managed file of a subject (a profile picture, an organization logo). Provided by Lasabro.Files. */
interface SingleFileStore
{
    /** @return string the storage path of the new current version */
    public function storeSingle(UploadedFile $file, User $owner, string $linkType, string $linkId): string;
}
