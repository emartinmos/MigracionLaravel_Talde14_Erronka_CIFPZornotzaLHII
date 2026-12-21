<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rola extends Model
{
    protected $table = 'ROLA';
    protected $primaryKey = 'id_rola';
    public $timestamps = false;

    protected $fillable = ['deskribapena'];

    public function langileak(): HasMany
    {
        return $this->hasMany(Langilea::class, 'id_rola', 'id_rola');
    }
}
