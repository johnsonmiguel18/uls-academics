<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Accreditation and rankings on the Global page (each entry now chooses Academics, Global or both). The seeder never
 * merges section lists, so existing sites get the new section here: added after "Opportunities" (or at the end) only
 * when it is missing, and left alone if an admin already has it.
 */
return new class extends Migration
{
    private const SECTION = ['type' => 'recognitions', 'enabled' => true, 'kicker' => 'Quality and recognition',
        'heading' => 'Accreditation, rankings and recognition', 'link_label' => '', 'limit' => 6];

    public function up(): void
    {
        $this->change(function (array $sections) {
            if (in_array('recognitions', array_column($sections, 'type'), true)) {
                return null;
            }
            $after = array_search('opportunities', array_column($sections, 'type'), true);
            array_splice($sections, $after === false ? count($sections) : $after + 1, 0, [self::SECTION]);

            return $sections;
        });
    }

    public function down(): void
    {
        $this->change(function (array $sections) {
            $kept = array_values(array_filter($sections, fn ($s) => ($s['type'] ?? null) !== 'recognitions'));

            return count($kept) === count($sections) ? null : $kept;
        });
    }

    /** $edit returns the new list, or null for no change. */
    private function change(callable $edit): void
    {
        $row = DB::table('site_settings')->first();
        $data = $row ? json_decode((string) $row->data, true) : null;
        if (! is_array($data['global']['sections'] ?? null)) {
            return;
        }

        $sections = $edit($data['global']['sections']);
        if ($sections !== null) {
            $data['global']['sections'] = $sections;
            DB::table('site_settings')->where('id', $row->id)->update(['data' => json_encode($data), 'updated_at' => now()]);
            \App\Support\ContentVersion::bump();
        }
    }
};
