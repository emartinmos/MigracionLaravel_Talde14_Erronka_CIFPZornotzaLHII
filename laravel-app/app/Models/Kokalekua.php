<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kokalekua extends Model
{
    protected $table = 'KOKALEKUA';
    protected $primaryKey = 'id_kokalekua';
    public $timestamps = false;

    protected $fillable = ['armairua', 'apala', 'bha_da'];

    protected $casts = [
        'bha_da' => 'boolean',
    ];

    public function artikuluak(): HasMany
    {
        return $this->hasMany(Artikulua::class, 'id_kokalekua', 'id_kokalekua');
    }

    public function getKokalekuOsoaAttribute(): string
    {
        if ($this->apala !== null && $this->apala !== '') {
            return $this->armairua.'-'.$this->apala;
        }

        return (string) $this->armairua;
    }
}
