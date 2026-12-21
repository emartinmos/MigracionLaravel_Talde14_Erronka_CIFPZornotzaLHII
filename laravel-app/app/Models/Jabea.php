<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jabea extends Model
{
    protected $table = 'JABEA';
    protected $primaryKey = 'id_hartzailea';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id_hartzailea',
        'nan',
        'izena',
        'abizena',
        'herria',
        'pk',
        'probintzia',
    ];

    public function hartzailea(): BelongsTo
    {
        return $this->belongsTo(Hartzailea::class, 'id_hartzailea', 'id_hartzailea');
    }
}
