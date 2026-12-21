<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aurkitzailea extends Model
{
    protected $table = 'AURKITZAILEA';
    protected $primaryKey = 'id_aurkitzailea';
    public $timestamps = false;

    protected $fillable = [
        'izena',
        'abizena',
        'telefonoa',
        'emaila',
        'aurkipen_lekua',
        'id_artikulua',
    ];

    public function artikulua(): BelongsTo
    {
        return $this->belongsTo(Artikulua::class, 'id_artikulua', 'id_artikulua');
    }

    public function izenOsoa(): string
    {
        return trim($this->izena.' '.$this->abizena);
    }
}
