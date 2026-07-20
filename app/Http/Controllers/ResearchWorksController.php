<?php

namespace App\Http\Controllers;

use App\Jobs\SyncOwnCloudDocumentsJob;
use App\Models\Document;
use Illuminate\Http\Request;

class ResearchWorksController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) $request->get('q', ''));
        $folder = (string) $request->get('folder', 'Documents');

        $results = [];

        if ($query !== '') {
            SyncOwnCloudDocumentsJob::dispatchSync($folder);

            try {
                $results = Document::search($query)
                    ->query(function ($builder) use ($folder, $query) {
                        $builder->when($folder !== '', function ($queryBuilder) use ($folder) {
                            $queryBuilder->where('directory', $folder)
                                ->orWhere('path', 'like', $folder . '/%')
                                ->orWhere('path', $folder);
                        });

                        if ($query !== '') {
                            $builder->where(function ($queryBuilder) use ($query) {
                                $queryBuilder->where('name', 'like', '%' . $query . '%')
                                    ->orWhere('path', 'like', '%' . $query . '%')
                                    ->orWhere('text', 'like', '%' . $query . '%');
                            });
                        }
                    })
                    ->get()
                    ->map(function (Document $document) {
                        return [
                            'name' => $document->name,
                            'path' => $document->path,
                            'type' => $document->mime && str_contains($document->mime, 'directory') ? 'folder' : 'file',
                            'directory' => $document->directory,
                            'extension' => $document->extension,
                            'mime' => $document->mime,
                            'etag' => $document->etag,
                            'size' => $document->size,
                            'modified_at' => $document->modified_at,
                        ];
                    })
                    ->all();
            } catch (\Exception $exception) {
                $results = Document::query()
                    ->when($folder !== '', function ($queryBuilder) use ($folder) {
                        $queryBuilder->where('directory', $folder)
                            ->orWhere('path', 'like', $folder . '/%')
                            ->orWhere('path', $folder);
                    })
                    ->where(function ($queryBuilder) use ($query) {
                        $queryBuilder->where('name', 'like', '%' . $query . '%')
                            ->orWhere('path', 'like', '%' . $query . '%')
                            ->orWhere('text', 'like', '%' . $query . '%');
                    })
                    ->get()
                    ->map(function (Document $document) {
                        return [
                            'name' => $document->name,
                            'path' => $document->path,
                            'type' => $document->mime && str_contains($document->mime, 'directory') ? 'folder' : 'file',
                            'directory' => $document->directory,
                            'extension' => $document->extension,
                            'mime' => $document->mime,
                            'etag' => $document->etag,
                            'size' => $document->size,
                            'modified_at' => $document->modified_at,
                        ];
                    })
                    ->all();
            }
                ->map(function (Document $document) {
                    return [
                        'name' => $document->name,
                        'path' => $document->path,
                        'type' => $document->mime && str_contains($document->mime, 'directory') ? 'folder' : 'file',
                        'directory' => $document->directory,
                        'extension' => $document->extension,
                        'mime' => $document->mime,
                        'etag' => $document->etag,
                        'size' => $document->size,
                        'modified_at' => $document->modified_at,
                    ];
                })
                ->all();
        }

        return view('research.works', [
            'query' => $query,
            'folder' => $folder,
            'results' => $results,
        ]);
    }
}
