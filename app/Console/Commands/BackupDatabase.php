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
        $partial = $path.'.partial';
        $handle = fopen($partial, 'w');
        if ($handle === false) {
            $this->error('The backup file could not be opened.');

            return self::FAILURE;
        }
        fwrite($handle, '-- SMS backup '.now()->toDateTimeString().PHP_EOL);
        fwrite($handle, '-- Fingerprint images and biometric templates are excluded. None are stored.'.PHP_EOL);
        fwrite($handle, '-- Views are omitted. Generated columns are omitted from INSERT rows.'.PHP_EOL);

        $tables = collect(DB::select('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = \'BASE TABLE\' ORDER BY TABLE_NAME'))
            ->pluck('name');
        foreach ($tables as $table) {
            $create = DB::select('SHOW CREATE TABLE `'.$table.'`');
            $statement = (string) (array_values((array) $create[0])[1] ?? '');
            fwrite($handle, PHP_EOL.$statement.';'.PHP_EOL);

            $columns = collect(DB::select('SHOW COLUMNS FROM `'.$table.'`'))
                ->reject(fn ($column) => str_contains(strtoupper((string) $column->Extra), 'GENERATED'))
                ->pluck('Field')
                ->reject(fn ($column) => preg_match('/fingerprint.?image|biometric.?template|raw.?image/i', (string) $column))
                ->values();
            if ($columns->isEmpty()) {
                continue;
            }

            $quoted = $columns->map(fn ($column) => '`'.$column.'`')->implode(', ');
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

        $triggers = DB::select('SELECT TRIGGER_NAME AS name FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY TRIGGER_NAME');
        foreach ($triggers as $trigger) {
            $create = DB::select('SHOW CREATE TRIGGER `'.$trigger->name.'`');
            $statement = (string) (collect((array) $create[0])->first(fn ($value) => is_string($value) && str_contains($value, 'CREATE')) ?? '');
            if ($statement !== '') {
                fwrite($handle, PHP_EOL.$statement.';'.PHP_EOL);
            }
        }

        fclose($handle);
        if (! is_file($partial) || filesize($partial) < 1 || ! rename($partial, $path)) {
            @unlink($partial);
            $this->error('The backup could not be saved.');

            return self::FAILURE;
        }
        $this->info($path);

        return self::SUCCESS;
    }
}
