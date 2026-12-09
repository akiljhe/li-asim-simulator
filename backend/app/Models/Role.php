<?php

namespace App\Models;

use App\Support\RbacMatrix;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'roles';

    public $timestamps = false;

    protected $fillable = [
        'nama_peran',
        'deskripsi',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    /**
     * Sesuai Class Diagram: Role.getHakAkses(): List
     */
    public function getHakAkses(): array
    {
        return RbacMatrix::permissionsForRole($this->nama_peran);
    }
}
