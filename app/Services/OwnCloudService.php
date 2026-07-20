<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use SimpleXMLElement;

class OwnCloudService
{
    private string $base;

    private string $user;

    private string $password;

    private string $publicSharePassword;

    public function __construct()
    {
        $this->base = config('services.owncloud.url');
        $this->user = config('services.owncloud.user');
        $this->password = config('services.owncloud.password');
        $this->publicSharePassword = config('services.owncloud.public_share_password', $this->password);
    }

    protected function client()
    {
        $username = $this->user;
        $password = $this->password;

        if ($this->isPublicShareUrl($this->base)) {
            $username = $this->publicShareToken();
            $password = $this->publicSharePassword;
        }

        return Http::withBasicAuth($username, $password);
    }

    protected function endpoint($path = '')
    {
        $base = rtrim($this->base, '/');
        $trimmedPath = ltrim($path, '/');

        if ($this->isPublicShareUrl($base)) {
            $token = $this->publicShareToken();
            $base = $this->publicShareBaseUrl($base, $token);

            return $trimmedPath === ''
                ? $base
                : $base . '/' . $trimmedPath;
        }

        if (str_contains($base, '/remote.php/dav/files/')) {
            return $trimmedPath === ''
                ? $base
                : $base . '/' . $trimmedPath;
        }

        return $base . '/remote.php/dav/files/' . $this->user . '/' . $trimmedPath;
    }

    protected function isPublicShareUrl(string $url): bool
    {
        return preg_match('#/s/[^/]+#', $url) === 1;
    }

    protected function publicShareToken(): string
    {
        $parsed = parse_url($this->base);

        if (! isset($parsed['path'])) {
            return '';
        }

        preg_match('#/s/([^/]+)#', $parsed['path'], $matches);

        return $matches[1] ?? '';
    }

    protected function publicShareBaseUrl(string $url, string $token): string
    {
        $parsed = parse_url($url);

        if (! isset($parsed['host'])) {
            return $url;
        }

        $scheme = $parsed['scheme'] ?? 'https';

        return $scheme . '://' . $parsed['host'] . '/remote.php/dav/public-files/' . $token;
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

        $normalizedQuery = $this->normalizeText($query);

        foreach ($items as $item) {
            $name = $this->normalizeText($item['name'] ?? '');
            $path = $this->normalizeText($item['path'] ?? '');

            $matchesQuery = $normalizedQuery === ''
                ? false
                : (str_contains($name, $normalizedQuery) || str_contains($path, $normalizedQuery));

            $matchesTokens = $normalizedQuery === ''
                ? false
                : collect(str_split($normalizedQuery))
                    ->filter(fn ($char) => $char !== '')
                    ->contains(fn ($char) => str_contains($name, $char) || str_contains($path, $char));

            if ($matchesQuery || $matchesTokens) {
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

    protected function normalizeText(string $value): string
    {
        $value = strtolower($value);
        $value = str_replace(['_', '-', '.', ' ', '/', '\\'], '', $value);
        $value = iconv('UTF-8', 'ASCII//TRANSLIT', $value) ?: $value;
        $value = preg_replace('/[^a-z0-9]/', '', $value) ?? $value;

        return trim($value);
    }

    protected function normalizePath(string $href): string
    {
        $decodedHref = urldecode($href);
        $segments = preg_split('#/+#', trim($decodedHref, '/'));

        if ($segments === false || count($segments) < 4) {
            return trim($decodedHref, '/');
        }

        $index = 0;

        while ($index < count($segments)) {
            if ($segments[$index] === 'remote.php') {
                $davIndex = $index + 1;
                if (($segments[$davIndex] ?? '') === 'dav') {
                    $targetIndex = $davIndex + 1;
                    if (($segments[$targetIndex] ?? '') === 'files' || ($segments[$targetIndex] ?? '') === 'public-files') {
                        $start = $targetIndex + 1;
                        if ($start < count($segments)) {
                            $parts = array_slice($segments, $start);
                            if (count($parts) > 1) {
                                array_shift($parts);
                            }

                            return implode('/', $parts);
                        }

                        return '';
                    }
                }
            }

            $index++;
        }

        return trim($decodedHref, '/');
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
            $prop = null;

            foreach ($responseNode->xpath('./d:propstat/d:prop') as $propNode) {
                $prop = $propNode;
                break;
            }

            if ($prop === null) {
                continue;
            }

            $displayName = isset($prop->displayname) ? (string) $prop->displayname : '';
            $resourceType = isset($prop->resourcetype) ? $prop->resourcetype : null;
            $isDirectory = $resourceType && isset($resourceType->collection);
            $contentLength = isset($prop->getcontentlength) ? (string) $prop->getcontentlength : '';
            $contentType = isset($prop->getcontenttype) ? (string) $prop->getcontenttype : '';
            $lastModified = isset($prop->getlastmodified) ? (string) $prop->getlastmodified : '';
            $etag = isset($prop->getetag) ? (string) $prop->getetag : '';

            $name = basename($href);
            $path = $this->normalizePath($href);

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