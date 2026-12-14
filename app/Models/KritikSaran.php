<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'nama',
    'email',
    'subjek',
    'kategori',
    'pesan',
    'status',
    'tanggapan',
    'ditanggapi_oleh',
    'ditanggapi_pada',
])]
class KritikSaran extends Model
{
    protected $table = 'kritik_saran';

    protected $primaryKey = 'id_kritik_saran';

    protected function casts(): array
    {
        return ['ditanggapi_pada' => 'datetime'];
    }

    public function penanggap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditanggapi_oleh');
    }
}
