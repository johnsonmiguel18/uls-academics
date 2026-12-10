<?php

namespace App\Support;

/**
 * asset() plus "?v=<last modified time>", so browsers can cache CSS/JS for a year
 * (see public/.htaccess) and still get edits immediately.
 */
class Asset
{
    public static function url(string $path): string
    {
        $file = public_path($path);

        return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }

    /**
     * Whether the built site scripts can be loaded: "npm run build" has written public/build, or
     * "npm run dev" is running. If not, pages still work without their scripts (menus fall back to
     * plain links) instead of failing, and a warning is logged at most once an hour.
     */
    public static function viteReady(): bool
    {
        if (\Illuminate\Support\Facades\Vite::isRunningHot() || is_file(public_path('build/manifest.json'))) {
            return true;
        }

        if (! app()->runningUnitTests() && \Illuminate\Support\Facades\Cache::add('vite-build-missing-warned', true, 3600)) {
            logger()->warning('Site scripts are not built: run "npm ci && npm run build". Pages are served without them.');
        }

        return false;
    }

    /**
     * A small script to print inline (with the CSP nonce): the obfuscated build of resources/js/... when "npm run build"
     * has made one, else the source file as it is, so the page never depends on a separate script file.
     */
    public static function inlineScript(string $source): string
    {
        $code = str_replace('</script', '<\\/script', (function () use ($source) {
            if (! \Illuminate\Support\Facades\Vite::isRunningHot() && is_file(public_path('build/manifest.json'))) {
                try {
                    return \Illuminate\Support\Facades\Vite::content($source);
                } catch (\Throwable) {
                    // A build from before this script existed: use the source below.
                }
            }

            return (string) @file_get_contents(base_path($source));
        })());

        // In a function of its own, so the obfuscator's helper names do not become globals.
        return $code === '' ? '' : "(() => {\n{$code}\n})();";
    }
}
