<?php

namespace App\Support;

use App\Exceptions\StorageNotWritable;

/**
 * Laravel compiles page templates into storage/framework/views. When the web server cannot write there (usually
 * after artisan ran as another user, such as root), every changed page failed with "tempnam(): file created in the
 * system's temporary directory". Pages are then compiled in a private folder in the system temp directory instead,
 * and a warning is logged (at most once an hour) so the permissions get fixed. See AppServiceProvider::register().
 */
class WritableStorage
{
    /** Folders Laravel writes to while serving pages, relative to the project. */
    public const FOLDERS = ['storage/framework/views', 'storage/framework/cache', 'storage/framework/sessions', 'storage/logs', 'bootstrap/cache'];

    /** $preferred when it can be written; else the private fallback folder; $preferred again when there is no safe one. */
    public static function viewsPath(string $preferred): string
    {
        if (self::usable($preferred)) {
            return $preferred;
        }

        $fallback = self::fallbackPath();
        if (! self::private($fallback)) {
            return $preferred; // no safe place: the request fails with StorageNotWritable, which says what to fix
        }

        self::warn($preferred, $fallback);

        return $fallback;
    }

    /** Where the fallback folder is made; tests point it elsewhere. Null: the system temp directory. */
    public static ?string $tempDir = null;

    /** One folder per installation, so two sites on one server never share compiled templates. */
    public static function fallbackPath(): string
    {
        return (self::$tempDir ?? sys_get_temp_dir()).DIRECTORY_SEPARATOR.'uls-academics-views-'.substr(hash('sha256', base_path()), 0, 16);
    }

    /** The FOLDERS that cannot be written (relative to the project). */
    public static function unwritable(): array
    {
        return array_values(array_filter(self::FOLDERS, fn (string $folder) => ! self::usable(base_path($folder))));
    }

    /** A folder that exists (or can be made) and can be written. */
    private static function usable(string $dir): bool
    {
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return false;
        }

        return is_writable($dir);
    }

    /**
     * The fallback folder, made for this user only (0700). The temp directory is shared, so a folder someone else
     * made first could hold planted templates: it is used only when it is a real folder, ours, and closed to others.
     */
    private static function private(string $dir): bool
    {
        if (! is_dir($dir) && ! @mkdir($dir, 0700) && ! is_dir($dir)) {
            return false;
        }
        clearstatcache(true, $dir);

        if (is_link($dir) || ! is_dir($dir) || ! is_writable($dir)) {
            return false;
        }

        // No ownership or permission bits to check on Windows (XAMPP), where the temp folder is the user's own.
        return ! function_exists('posix_geteuid') || (fileowner($dir) === posix_geteuid() && (fileperms($dir) & 0077) === 0);
    }

    private static function warn(string $preferred, string $fallback): void
    {
        $marker = $fallback.DIRECTORY_SEPARATOR.'.warned';
        if (is_file($marker) && filemtime($marker) > time() - 3600) {
            return;
        }
        @touch($marker);

        try {
            logger()->warning("Compiled views: $preferred cannot be written, so pages are compiled in $fallback. ".StorageNotWritable::fix());
        } catch (\Throwable) {
            // The log may not be writable either; pages still work.
        }
    }
}
