<?php

namespace Ndeblauw\BlueAdmin\Models;

use Illuminate\Support\Facades\Crypt;
use Ndeblauw\BlueAdmin\Exceptions\InvalidPathException;
use Ndeblauw\BlueAdmin\Uploads\PendingFiles;

/** For controllers of apps that save uploaded files themselves. */
class Filepond
{
    public function getServerIdFromPath($path)
    {
        return Crypt::encryptString($path);
    }

    public function getPathFromServerId($serverId)
    {
        return app(PendingFiles::class)->path((string) $serverId) ?? throw new InvalidPathException;
    }

    public function getBasePath()
    {
        return app(PendingFiles::class)->basePath();
    }
}
