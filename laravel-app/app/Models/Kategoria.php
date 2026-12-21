<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategoria extends Model
{
    protected $table = 'KATEGORIA';
    protected $primaryKey = 'id_kategoria';
    public $timestamps = false;

    protected $fillable = ['izena'];

    public function artikuluak(): HasMany
    {
        return $this->hasMany(Artikulua::class, 'id_kategoria', 'id_kategoria');
    }
}
