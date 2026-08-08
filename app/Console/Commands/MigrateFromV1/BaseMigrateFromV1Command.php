<?php

namespace App\Console\Commands\MigrateFromV1;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

abstract class BaseMigrateFromV1Command extends Command
{
    protected function v1()
    {
        return DB::connection(config('database.v1_connection', 'v1'));
    }

    protected function dryRun(): bool
    {
        return (bool) $this->option('dry-run');
    }

    protected function chunkSize(): int
    {
        return max(1, (int) $this->option('chunk'));
    }

    protected function logDryRun(string $message): void
    {
        if ($this->dryRun()) {
            $this->line("[dry-run] {$message}");
        }
    }
}
