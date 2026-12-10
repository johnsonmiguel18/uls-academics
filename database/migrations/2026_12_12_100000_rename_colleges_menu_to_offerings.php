<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The header's Colleges menu became "Offerings" (colleges, Graduate School, Basic Education, grouped by level). The
 * seeder never changes saved text, so existing sites get the new label here, only while it still has the old default.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->relabel('Colleges', 'Offerings');
    }

    public function down(): void
    {
        $this->relabel('Offerings', 'Colleges');
    }

    private function relabel(string $from, string $to): void
    {
        $row = DB::table('site_settings')->first();
        $data = $row ? json_decode((string) $row->data, true) : null;
        if (($data['header']['colleges_menu_label'] ?? null) !== $from) {
            return;
        }

        $data['header']['colleges_menu_label'] = $to;
        DB::table('site_settings')->where('id', $row->id)->update(['data' => json_encode($data), 'updated_at' => now()]);
        \App\Support\ContentVersion::bump();
    }
};
