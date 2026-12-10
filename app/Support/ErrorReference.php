<?php

namespace App\Support;

/**
 * A short code for one failed request: shown on the error page and written with the error in the log
 * (bootstrap/app.php), so a visitor's report can be matched to the exact error.
 */
class ErrorReference
{
    public static function current(): string
    {
        return once(fn () => strtoupper(bin2hex(random_bytes(4))));
    }
}
