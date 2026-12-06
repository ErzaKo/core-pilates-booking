<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Puts a decrypted backup (backup.json) back into the database.
 * WARNING: replaces all current data. See docs/DEPLOYMENT.md → Backups.
 *
 *   php artisan backup:restore backup.json
 *   php artisan backup:restore - < backup.json      (read from input)
 */
class RestoreBackup extends Command
{
    protected $signature = 'backup:restore
                            {file : Path to the decrypted backup.json, or - to read it from input}
                            {--force : Do not ask for confirmation}';

    protected $description = 'Replace all studio data with a backup (all or nothing)';

    public function handle(DatabaseBackup $backup): int
    {
        $file = $this->argument('file');
        $json = $file === '-' ? stream_get_contents(STDIN) : @file_get_contents($file);

        if ($json === false || $json === '') {
            $this->error("Could not read the backup: {$file}");

            return self::FAILURE;
        }

        $data = json_decode($json, true);
        if (! is_array($data)) {
            $this->error('The file is not valid JSON.');

            return self::FAILURE;
        }

        $this->info('Backup made at: '.($data['created_at'] ?? '?'));

        if (! $this->option('force') && ! $this->confirm('This REPLACES all current data with the backup. Continue?')) {
            $this->line('Nothing changed.');

            return self::FAILURE;
        }

        try {
            $counts = $backup->restore($data);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Table', 'Rows'], collect($counts)->map(fn ($n, $t) => [$t, $n])->values());
        $this->info('Backup restored.');

        return self::SUCCESS;
    }
}
