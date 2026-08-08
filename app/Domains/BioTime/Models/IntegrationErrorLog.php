<?php

namespace App\Domains\BioTime\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationErrorLog extends Model
{
    protected $table = 'integration_error_logs';

    protected $fillable = [
        'source',
        'payload',
        'error_message',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'resolved_at' => 'datetime',
        ];
    }
}
