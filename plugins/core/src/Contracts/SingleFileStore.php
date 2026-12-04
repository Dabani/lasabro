<?php

namespace Lasabro\Core\Contracts;

use Illuminate\Http\UploadedFile;
use Lasabro\Core\Models\User;

/** Stores the one managed file of a subject (a profile picture, an organization logo). Provided by Lasabro.Files. */
interface SingleFileStore
{
    /** @return string the storage path of the new current version */
    public function storeSingle(UploadedFile $file, User $owner, string $linkType, string $linkId): string;
}
