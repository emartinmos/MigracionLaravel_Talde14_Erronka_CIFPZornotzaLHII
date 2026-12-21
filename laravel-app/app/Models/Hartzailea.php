<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Hartzailea extends Model
{
    protected $table = 'HARTZAILEA';
    protected $primaryKey = 'id_hartzailea';
    public $timestamps = false;

    protected $fillable = ['helbidea', 'telefonoa', 'emaila'];

    public function jabea(): HasOne
    {
        return $this->hasOne(Jabea::class, 'id_hartzailea', 'id_hartzailea');
    }

    public function erakundea(): HasOne
    {
        return $this->hasOne(Erakundea::class, 'id_hartzailea', 'id_hartzailea');
    }

    public function erreklamazioak(): HasMany
    {
        return $this->hasMany(Erreklamazioa::class, 'id_hartzailea', 'id_hartzailea');
    }

    public function emanaldiak(): HasMany
    {
        return $this->hasMany(Emanaldia::class, 'id_hartzailea', 'id_hartzailea');
    }

    public function izenOsoa(): string
    {
        if ($this->jabea) {
            return trim($this->jabea->izena.' '.$this->jabea->abizena);
        }
        if ($this->erakundea) {
            return (string) $this->erakundea->izen_ofiziala;
        }

        return '—';
    }
}
