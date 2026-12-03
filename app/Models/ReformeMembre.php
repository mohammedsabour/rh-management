<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReformeMembre extends Model
{
    protected $table = 'reforme_membres';

    public const ROLES = [
        'president' => 'Président',
        'membre' => 'Membre',
    ];

    protected $fillable = ['reforme_id', 'user_id', 'role'];

    public function reforme(): BelongsTo
    {
        return $this->belongsTo(Reforme::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}