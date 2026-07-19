<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use SimpleXMLElement;

class OwnCloudService
{
    private string $base;

    private string $user;

    private string $password;

    public function __construct()
    {
        $this->base = config('services.owncloud.url');
        $this->user = config('services.owncloud.user');
        $this->password = config('services.owncloud.password');
    }

    protected function client()
    {
        return Http::withBasicAuth(
            $this->user,
            $this->password
        );
    }

    protected function endpoint($path = '')
    {
        return "{$this->base}/remote.php/dav/files/{$this->user}/{$path}";
    }

    public function folders($folder = 'Documents')
    {
        return $this->listFolder($folder);
    }

    public function search(string $query = '', string $folder = 'Documents'): array
    {
        if (blank($query)) {
            return [];
        }

        $items = $this->searchInFolder($folder, strtolower($query));

        return collect($items)
            ->values()
            ->all();
    }

    public function scanTree(string $folder = 'Documents'): array
    {
        return $this->scanFolder($folder);
    }

    public function downloadFile(string $path): ?string
    {
        $response = $this->client()->get($this->endpoint($path));

        if (! $response->successful()) {
            return null;
        }

        return (string) $response->body();
    }

    protected function scanFolder(string $folder = 'Documents'): array
    {
        $items = $this->listFolder($folder);
        $results = [];

        foreach ($items as $item) {
            $results[] = $item;

            if (($item['type'] ?? '') === 'folder') {
                $subFolderPath = trim($item['path'], '/');
                $results = array_merge($results, $this->scanFolder($subFolderPath));
            }
        }

        return $results;
    }

    protected function searchInFolder(string $folder, string $query): array
    {
        $items = $this->listFolder($folder);
        $results = [];

        foreach ($items as $item) {
            $name = strtolower($item['name'] ?? '');
            $path = strtolower($item['path'] ?? '');

            if (str_contains($name, $query) || str_contains($path, $query)) {
                $results[] = $item;
            }

            if (($item['type'] ?? '') === 'folder') {
                $subFolderPath = trim($item['path'], '/');
                $subResults = $this->searchInFolder($subFolderPath, $query);
                $results = array_merge($results, $subResults);
            }
        }

        return $results;
    }

    protected function listFolder(string $folder = 'Documents'): array
    {
        if (blank($this->base) || blank($this->user) || blank($this->password)) {
            return [];
        }

        $xml = <<<XML
        <?xml version="1.0"?>
        <d:propfind xmlns:d="DAV:">
            <d:prop>
                <d:displayname/>
                <d:resourcetype/>
                <d:getcontentlength/>
                <d:getcontenttype/>
                <d:getlastmodified/>
                <d:getetag/>
            </d:prop>
        </d:propfind>
        XML;

        $response = $this->client()
            ->withHeaders([
                'Depth' => 1,
            ])
            ->send(
                'PROPFIND',
                $this->endpoint($folder),
                [
                    'body' => $xml,
                ]
            );

        if (! $response->successful()) {
            return [];
        }

        $content = $response->body();
        $parsed = simplexml_load_string($content);

        if ($parsed === false) {
            return [];
        }

        $items = [];

        foreach ($parsed->xpath('//d:response') as $responseNode) {
            $href = (string) $responseNode->href;
            $prop = $responseNode->propstat->prop;
            $displayName = (string) $prop->displayname;
            $resourceType = $prop->resourcetype;
            $isDirectory = $resourceType && isset($resourceType->collection);
            $contentLength = (string) $prop->getcontentlength;
            $contentType = (string) $prop->getcontenttype;
            $lastModified = (string) $prop->getlastmodified;
            $etag = (string) $prop->getetag;

            $name = basename($href);
            $path = trim(str_replace('/remote.php/dav/files/' . $this->user . '/', '', $href), '/');

            if ($name === '') {
                continue;
            }

            $directory = dirname($path);
            if ($directory === '.' || $directory === '/' || $directory === '\\') {
                $directory = null;
            }

            $items[] = [
                'name' => $displayName !== '' ? $displayName : $name,
                'path' => $path,
                'type' => $isDirectory ? 'folder' : 'file',
                'directory' => $directory,
                'extension' => $isDirectory ? null : pathinfo($name, PATHINFO_EXTENSION),
                'mime' => $contentType !== '' ? $contentType : null,
                'etag' => $etag !== '' ? $etag : null,
                'size' => is_numeric($contentLength) ? (int) $contentLength : null,
                'modified_at' => $lastModified !== '' ? $lastModified : null,
            ];
        }

        return $items;
    }
}