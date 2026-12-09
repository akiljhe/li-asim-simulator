<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'peran',
        'aksi',
        'objek',
        'objek_id',
        'hasil',
        'ip',
        'waktu',
        'hash_sebelumnya',
        'hash',
    ];

    protected function casts(): array
    {
        return [
            'objek_id' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
