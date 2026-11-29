<?php

namespace Database\Seeders;

use App\Models\MapelPesantren;
use Illuminate\Database\Seeder;

class MapelPesantrenSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['BTQ', 'Nahwu', 'Ke-NU-an', 'Fiqih'] as $name) {
            MapelPesantren::query()->updateOrCreate(
                ['nama_mapel' => $name],
                ['kkm' => 75, 'is_active' => true],
            );
        }
    }
}
