<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Emanaldia extends Model
{
    protected $table = 'EMANALDIA';
    protected $primaryKey = 'id_emanaldia';
    public $timestamps = false;

    protected $fillable = [
        'emate_data',
        'oharrak',
        'dokumentu_bidea',
        'id_artikulua',
        'id_hartzailea',
        'id_langile',
    ];

    protected $casts = [
        'emate_data' => 'date:Y-m-d',
    ];

    public function artikulua(): BelongsTo
    {
        return $this->belongsTo(Artikulua::class, 'id_artikulua', 'id_artikulua');
    }

    public function hartzailea(): BelongsTo
    {
        return $this->belongsTo(Hartzailea::class, 'id_hartzailea', 'id_hartzailea');
    }

    public function langilea(): BelongsTo
    {
        return $this->belongsTo(Langilea::class, 'id_langile', 'id_langile');
    }
}
