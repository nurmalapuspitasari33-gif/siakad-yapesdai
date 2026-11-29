<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapelPesantrenTingkat extends Model
{
    protected $table = 'mapel_pesantren_tingkat';

    protected $fillable = ['mapel_pesantren_id', 'tingkat'];

    public function mapelPesantren(): BelongsTo
    {
        return $this->belongsTo(MapelPesantren::class);
    }
}
