<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (range(1, 4) as $slot) {
            $nameColumn = "ekstra_{$slot}_nama";

            DB::table('catatan_rapors')
                ->where($nameColumn, 'Bahasa Jepang dan Korea')
                ->update([$nameColumn => 'Bahasa Jepang']);
        }
    }

    /**
     * Keep Japanese report entries unchanged on rollback because new Japanese scores may have been saved since.
     */
    public function down(): void {}
};
