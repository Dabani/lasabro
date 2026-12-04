<?php

namespace Lasabro\Files\Services;

use App\Contracts\SingleFileStore;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/** Profile pictures and organization logos are managed files: versioned, scanned and audited like any other. */
class FileServiceSingleStore implements SingleFileStore
{
    public function storeSingle(UploadedFile $file, User $owner, string $linkType, string $linkId): string
    {
        return FileService::storeSingle($file, $owner, $linkType, $linkId)->currentVersion->storage_path;
    }
}
