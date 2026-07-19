<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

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
}
