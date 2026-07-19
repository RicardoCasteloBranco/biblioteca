<?php

namespace App\Console\Commands;

use App\Jobs\SyncOwnCloudDocumentsJob;
use Illuminate\Console\Command;

class SyncOwnCloudDocuments extends Command
{
    protected $signature = 'owncloud:sync {folder=Documents}';

    protected $description = 'Sincroniza documentos do OwnCloud para o banco local';

    public function handle(): int
    {
        SyncOwnCloudDocumentsJob::dispatch($this->argument('folder'));

        $this->info('Sincronização enviada para a fila.');

        return self::SUCCESS;
    }
}
