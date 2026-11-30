<?php

use App\Support\UsernameGenerator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $usernames = new UsernameGenerator();

        DB::table('users')
            ->leftJoin('siswas', 'siswas.user_id', '=', 'users.id')
            ->where('users.role', 'siswa')
            ->where(function ($query): void {
                $query->whereNull('users.username')
                    ->orWhere('users.username', '');
            })
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('pendaftaran_spmbs')
                    ->whereColumn('pendaftaran_spmbs.user_id', 'users.id');
            })
            ->select([
                'users.id as id',
                'users.name',
                'siswas.nama_lengkap',
            ])
            ->orderBy('users.id')
            ->chunkById(100, function ($users) use ($usernames): void {
                foreach ($users as $user) {
                    $username = $usernames->generate($user->nama_lengkap ?: $user->name);

                    DB::table('users')
                        ->where('id', $user->id)
                        ->where(function ($query): void {
                            $query->whereNull('username')
                                ->orWhere('username', '');
                        })
                        ->update(['username' => $username]);
                }
            }, 'users.id', 'id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('Generated SPMB usernames are intentionally retained when rolling this migration back.');
    }
};
