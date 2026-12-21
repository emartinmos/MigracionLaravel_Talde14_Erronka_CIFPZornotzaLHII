<?php

namespace App\Models;

use App\Enums\EgoeraArtikulua;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Artikulua extends Model
{
    protected $table = 'ARTIKULUA';
    protected $primaryKey = 'id_artikulua';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_artikulua',
        'a_izena',
        'a_deskribapena',
        'egoera',
        'iragankorra',
        'sarrera_data',
        'iraungitze_data',
        'argazkia',
        'id_kategoria',
        'id_kokalekua',
    ];

    protected $casts = [
        'egoera' => EgoeraArtikulua::class,
        'iragankorra' => 'boolean',
        'sarrera_data' => 'date:Y-m-d',
        'iraungitze_data' => 'date:Y-m-d',
    ];

    public function kategoria(): BelongsTo
    {
        return $this->belongsTo(Kategoria::class, 'id_kategoria', 'id_kategoria');
    }

    public function kokalekua(): BelongsTo
    {
        return $this->belongsTo(Kokalekua::class, 'id_kokalekua', 'id_kokalekua');
    }

    public function aurkitzailea(): HasOne
    {
        return $this->hasOne(Aurkitzailea::class, 'id_artikulua', 'id_artikulua');
    }

    public function emanaldia(): HasOne
    {
        return $this->hasOne(Emanaldia::class, 'id_artikulua', 'id_artikulua');
    }

    public function mugimenduak(): HasMany
    {
        return $this->hasMany(Mugimendua::class, 'id_artikulua', 'id_artikulua');
    }

    public function argazkiUrl(): ?string
    {
        if (! $this->argazkia) {
            return null;
        }

        return '/irudiak/'.rawurlencode($this->argazkia);
    }
}
