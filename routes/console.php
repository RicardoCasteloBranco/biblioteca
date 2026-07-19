<?php

use App\Console\Commands\SyncOwnCloudDocuments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('owncloud:sync {folder=Documents}', function (string $folder) {
    $this->call(SyncOwnCloudDocuments::class, ['folder' => $folder]);
})->purpose('Sincroniza documentos do OwnCloud');
