<?php

namespace Lasabro\Files\Services;

use Illuminate\Http\UploadedFile;
use Lasabro\Core\Contracts\SingleFileStore;
use Lasabro\Core\Models\User;

/** Profile pictures and organization logos are managed files: versioned, scanned and audited like any other. */
class FileServiceSingleStore implements SingleFileStore
{
    public function storeSingle(UploadedFile $file, User $owner, string $linkType, string $linkId): string
    {
        return FileService::storeSingle($file, $owner, $linkType, $linkId)->currentVersion->storage_path;
    }
}
