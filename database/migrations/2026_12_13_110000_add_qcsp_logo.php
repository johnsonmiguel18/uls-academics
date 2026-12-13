<?php

use Database\Seeders\GlobalPartnersSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Quantum Computing Society of the Philippines (QCSP) logo, from qcsp.ph. Copies it onto the public disk and sets
 * it on the partner only while the partner has no logo, so a logo uploaded in the admin is kept.
 */
return new class extends Migration
{
    private const NAME = 'quantum computing society of the philippines';

    public function up(): void
    {
        $row = DB::table('site_settings')->first();
        if (! $row) {
            return;
        }
        $data = json_decode((string) $row->data, true) ?: [];
        $partners = $data['global']['partners'] ?? [];

        $i = collect($partners)->search(fn ($p) => str_starts_with(mb_strtolower((string) ($p['name'] ?? '')), self::NAME));
        if ($i === false || filled($partners[$i]['logo'] ?? null)) {
            return;
        }

        $partners[$i]['logo'] = GlobalPartnersSeeder::logo('qcsp.png');
        $data['global']['partners'] = $partners;
        DB::table('site_settings')->where('id', $row->id)->update(['data' => json_encode($data), 'updated_at' => now()]);
        \App\Support\ContentVersion::bump();
    }

    public function down(): void
    {
        // Kept: a logo is changed or removed in the admin.
    }
};
