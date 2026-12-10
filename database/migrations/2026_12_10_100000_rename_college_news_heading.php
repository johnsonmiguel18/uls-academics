<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One name for news across the site (UI/UX review, December 2026): college pages said "News and articles", the
 * home page "News and announcements". Only the old default is replaced; a heading edited in the admin stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename('News and articles', 'News and announcements');
    }

    public function down(): void
    {
        $this->rename('News and announcements', 'News and articles');
    }

    private function rename(string $from, string $to): void
    {
        $row = DB::table('site_settings')->first();
        $data = $row ? json_decode((string) $row->data, true) : null;
        if (! is_array($data['college']['sections'] ?? null)) {
            return;
        }

        $changed = false;
        foreach ($data['college']['sections'] as $i => $section) {
            if (($section['type'] ?? null) === 'news' && ($section['heading'] ?? null) === $from) {
                $data['college']['sections'][$i]['heading'] = $to;
                $changed = true;
            }
        }

        if ($changed) {
            DB::table('site_settings')->where('id', $row->id)->update(['data' => json_encode($data), 'updated_at' => now()]);
            \App\Support\ContentVersion::bump();
        }
    }
};
