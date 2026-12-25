<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LookupLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'ip',
        'address',
        'found',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'found' => 'boolean',
    ];
}

