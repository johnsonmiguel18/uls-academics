<?php

namespace App\Exceptions;

use App\Support\WritableStorage;
use RuntimeException;
use Throwable;

/**
 * Replaces PHP's "tempnam(): file created in the system's temporary directory" (bootstrap/app.php), which does not
 * say what is wrong: a folder Laravel writes to cannot be written by the user PHP runs as.
 */
class StorageNotWritable extends RuntimeException
{
    public static function from(Throwable $previous): self
    {
        $folders = WritableStorage::unwritable();

        return new self(($folders
            ? 'The web server cannot write to '.implode(', ', $folders).'. '
            : 'The web server could not write a file in storage or bootstrap/cache. ').self::fix(), 0, $previous);
    }

    /** How to fix it, with the user PHP runs as when it can be read. */
    public static function fix(): string
    {
        $user = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? null) : null;
        $user = $user ?: 'www-data';

        return "Fix: from the project folder, run \"sudo chown -R $user storage bootstrap/cache\" and "
            ."\"sudo chmod -R ug+rwX storage bootstrap/cache\" ($user is the user PHP runs as), then "
            ."\"php artisan view:clear\" as that user. Run artisan as that user from then on.";
    }
}
