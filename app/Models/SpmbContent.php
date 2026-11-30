<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['unit', 'content_key', 'content'])]
class SpmbContent extends Model
{
    public const UNITS = [
        'smk' => [
            'label' => "SMK Al Mu'allim",
            'name' => "SMK Al Mu'allim Kesugihan",
        ],
        'mts' => [
            'label' => 'MTs',
            'name' => 'Madrasah Tsanawiyah YAPESDAI',
        ],
        'ma' => [
            'label' => 'MA / Ulya',
            'name' => 'Madrasah Aliyah / Ulya YAPESDAI',
        ],
        'ponpes' => [
            'label' => 'Ponpes Al Fiel',
            'name' => 'Pondok Pesantren Al Fiel Kesugihan',
        ],
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }
}
