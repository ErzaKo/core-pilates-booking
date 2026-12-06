<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Copies all studio data (clients, bookings, memberships, admins, schedule...)
 * to a plain array and back. Used by the nightly backup and the restore command.
 */
class DatabaseBackup
{
    public const FORMAT = 'core-pilates-backup-v1';

    /** @return array{format: string, created_at: string, tables: array<string, list<array<string, mixed>>>} */
    public function export(): array
    {
        $tables = [];

        foreach ($this->tables() as $table) {
            $tables[$table] = DB::table($table)->orderBy(DB::raw('1'))->get()
                ->map(fn ($row) => (array) $row)
                ->all();
        }

        return [
            'format' => self::FORMAT,
            'created_at' => now()->toIso8601String(),
            'tables' => $tables,
        ];
    }

    /**
     * Replaces the current data with the backup. All or nothing.
     *
     * @return array<string, int> rows restored per table
     */
    public function restore(array $backup): array
    {
        if (($backup['format'] ?? null) !== self::FORMAT || ! is_array($backup['tables'] ?? null)) {
            throw new InvalidArgumentException('This file is not a Core Pilates backup.');
        }

        $unknown = array_diff(array_keys($backup['tables']), $this->tables());
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown tables in backup: '.implode(', ', $unknown));
        }

        $counts = [];

        Schema::withoutForeignKeyConstraints(function () use ($backup, &$counts) {
            DB::transaction(function () use ($backup, &$counts) {
                foreach ($backup['tables'] as $table => $rows) {
                    DB::table($table)->delete();

                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }

                    $counts[$table] = count($rows);
                }
            });
        });

        return $counts;
    }

    /** @return list<string> */
    public function tables(): array
    {
        return array_values(array_diff(
            Schema::getTableListing(schemaQualified: false),
            config('backup.skip_tables'),
        ));
    }
}
