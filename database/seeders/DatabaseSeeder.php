<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Local seed passwords. Pending and disabled accounts still have a password,
     * and sign-in rejects them until the account is active.
     *
     * @var array<string, string>
     */
    public const PASSWORDS = [
        'super.admin@example.test' => 'Super-2026',
        'principal@example.test' => 'Principal-2026',
        'sami.a@example.test' => 'Sami-2026',
        'finance@example.test' => 'Finance-2026',
        'teacher@example.test' => 'Teacher-2026',
        'yacine.h@example.test' => 'Yacine-2026',
        'amina.s@example.test' => 'Amina-2026',
        'amine.b@example.test' => 'Amine-2026',
        'lina.m@example.test' => 'Lina-2026',
        'rania.m@example.test' => 'Rania-2026',
        'samira.b@example.test' => 'Samira-2026',
        'library@example.test' => 'Library-2026',
        'guardian.unlinked@example.test' => 'Guardian-2026',
    ];

    public function run(): void
    {
        $files = glob(database_path('seeders/data/*.json')) ?: [];
        sort($files, SORT_STRING);

        DB::transaction(function () use ($files) {
            foreach ($files as $file) {
                $data = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
                foreach ($data['inserts'] ?? [] as $insert) {
                    foreach ($insert['rows'] as $row) {
                        if ($insert['table'] === 'account') {
                            $row['credential_reference'] = Hash::make(self::PASSWORDS[$row['login_name']]);
                        }
                        DB::table($insert['table'])->insert($row);
                    }
                }
                foreach ($data['updates'] ?? [] as $update) {
                    $query = DB::table($update['table']);
                    foreach ($update['where'] as $column => $value) {
                        $query->where($column, $value);
                    }
                    $query->update($update['set']);
                }
            }
        });

        $this->call(SchoolVolumeSeeder::class);
    }
}
