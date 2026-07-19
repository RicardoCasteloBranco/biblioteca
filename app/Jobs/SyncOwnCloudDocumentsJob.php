<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\DocumentContentExtractor;
use App\Services\OwnCloudService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class SyncOwnCloudDocumentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $folder = 'Documents')
    {
    }

    public function handle(OwnCloudService $service, DocumentContentExtractor $extractor): void
    {
        $items = $service->scanTree($this->folder);

        foreach ($items as $item) {
            if (($item['type'] ?? '') !== 'file') {
                continue;
            }

            $document = Document::where('path', $item['path'])->first();
            $content = null;

            if (($item['type'] ?? '') === 'file') {
                $content = $service->downloadFile($item['path']);
            }

            $text = $content !== null ? $extractor->extract($item['name'], $content) : null;

            $attributes = [
                'uuid' => $document?->uuid ?? (string) Str::uuid(),
                'name' => $item['name'],
                'path' => $item['path'],
                'directory' => $item['directory'] ?? null,
                'extension' => $item['extension'] ?? null,
                'mime' => $item['mime'] ?? null,
                'etag' => $item['etag'] ?? null,
                'hash' => $item['hash'] ?? null,
                'modified_at' => $item['modified_at'] ?? null,
                'size' => $item['size'] ?? null,
                'text' => $text,
            ];

            if ($document) {
                $document->fill($attributes);
                $document->save();
                continue;
            }

            Document::create($attributes);
        }
    }
}
