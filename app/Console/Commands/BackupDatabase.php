<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackupDatabase extends Command
{
    protected $signature = 'sms:backup';

    protected $description = 'Write a SQL backup that excludes fingerprint images and biometric templates';

    public function handle(): int
    {
        $directory = storage_path('app/backups');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory.'/sms-'.now()->format('YmdHis').'.sql';
        $handle = fopen($path, 'w');
        fwrite($handle, '-- SMS backup '.now()->toDateTimeString().PHP_EOL);
        fwrite($handle, '-- Fingerprint images and biometric templates are excluded. None are stored.'.PHP_EOL);

        $tables = collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0]);
        foreach ($tables as $table) {
            $columns = collect(DB::select('SHOW COLUMNS FROM `'.$table.'`'))
                ->pluck('Field')
                ->reject(fn ($column) => preg_match('/fingerprint.?image|biometric.?template|raw.?image/i', $column))
                ->values();
            if ($columns->isEmpty()) {
                continue;
            }

            $quoted = $columns->map(fn ($column) => '`'.$column.'`')->implode(', ');
            fwrite($handle, PHP_EOL.'-- '.$table.PHP_EOL);
            foreach (DB::table($table)->select($columns->all())->get() as $row) {
                $values = $columns->map(function ($column) use ($row) {
                    $value = $row->{$column};
                    if ($value === null) {
                        return 'NULL';
                    }

                    return "'".str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $value)."'";
                })->implode(', ');
                fwrite($handle, 'INSERT INTO `'.$table.'` ('.$quoted.') VALUES ('.$values.');'.PHP_EOL);
            }
        }

        fclose($handle);
        $this->info($path);

        return self::SUCCESS;
    }
}
