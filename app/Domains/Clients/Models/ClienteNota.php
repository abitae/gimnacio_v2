<?php

namespace App\Domains\Clients\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClienteNota extends Model
{
    protected $table = 'cliente_notas';

    protected $fillable = [
        'cliente_id',
        'user_id',
        'contenido',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
