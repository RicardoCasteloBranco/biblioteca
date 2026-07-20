<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class Document extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'uuid',
        'name',
        'path',
        'directory',
        'extension',
        'mime',
        'etag',
        'hash',
        'modified_at',
        'size',
        'text',
    ];

    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->uuid,
            'name' => $this->name,
            'path' => $this->path,
            'directory' => $this->directory,
            'extension' => $this->extension,
            'mime' => $this->mime,
            'text' => $this->text,
            'modified_at' => $this->modified_at?->toISOString(),
        ];
    }
}
