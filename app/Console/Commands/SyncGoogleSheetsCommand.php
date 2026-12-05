<?php

namespace App\Console\Commands;

use App\Services\GoogleSheets\GoogleSheetsSyncService;
use Illuminate\Console\Command;

class SyncGoogleSheetsCommand extends Command
{
    protected $signature = 'sheets:sync {--direction=both : Arah sinkronisasi: pull, push, atau both}';

    protected $description = 'Sinkronisasi data member dua arah antara sistem dan Google Sheets';

    public function handle(GoogleSheetsSyncService $syncService): int
    {
        $direction = strtolower((string) $this->option('direction'));

        try {
            $result = match ($direction) {
                'pull' => $syncService->pullFromSheet(),
                'push' => $syncService->pushAllToSheet(),
                'both' => $syncService->syncTwoWay(),
                default => throw new \InvalidArgumentException("Arah '{$direction}' tidak valid. Gunakan: pull, push, atau both."),
            };

            $this->info($result['message']);
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Sinkronisasi gagal: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
