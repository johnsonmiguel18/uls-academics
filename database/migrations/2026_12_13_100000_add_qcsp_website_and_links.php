<?php

use Database\Seeders\GlobalPartnersSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Quantum Computing Society of the Philippines (QCSP) in the university-wide partners, with its website and social
 * media pages. Adds the partner when it is missing, and fills its website and links only while they are empty, so
 * what was edited in the admin is kept. Sites without saved settings yet get it from GlobalPartnersSeeder.
 */
return new class extends Migration
{
    private const NAME = 'Quantum Computing Society of the Philippines';

    public function up(): void
    {
        $row = DB::table('site_settings')->first();
        if (! $row) {
            return;
        }
        $data = json_decode((string) $row->data, true) ?: [];
        $partners = $data['global']['partners'] ?? [];

        $i = collect($partners)->search(fn ($p) => str_starts_with(mb_strtolower((string) ($p['name'] ?? '')), mb_strtolower(self::NAME)));
        if ($i === false) {
            $partners[] = ['name' => self::NAME.' (QCSP)', 'type' => 'Professional organization', 'scope' => 'local', 'country' => 'Philippines'] + GlobalPartnersSeeder::QCSP;
        } else {
            $partners[$i]['website'] = filled($partners[$i]['website'] ?? null) ? $partners[$i]['website'] : GlobalPartnersSeeder::QCSP['website'];
            $partners[$i]['links'] = filled($partners[$i]['links'] ?? null) ? $partners[$i]['links'] : GlobalPartnersSeeder::QCSP['links'];
        }

        $data['global']['partners'] = $partners;
        DB::table('site_settings')->where('id', $row->id)->update(['data' => json_encode($data), 'updated_at' => now()]);
        \App\Support\ContentVersion::bump();
    }

    public function down(): void
    {
        // Kept: removing a partner, or links someone may have edited since, is done in the admin.
    }
};
