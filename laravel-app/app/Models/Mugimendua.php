<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mugimendua extends Model
{
    protected $table = 'MUGIMENDUA';
    protected $primaryKey = 'id_mugimendua';
    public $timestamps = false;

    protected $fillable = [
        'data',
        'mota',
        'deskribapena',
        'id_artikulua',
        'id_langile',
    ];

    protected $casts = [
        'data' => 'datetime',
    ];

    public function artikulua(): BelongsTo
    {
        return $this->belongsTo(Artikulua::class, 'id_artikulua', 'id_artikulua');
    }

    public function langilea(): BelongsTo
    {
        return $this->belongsTo(Langilea::class, 'id_langile', 'id_langile');
    }
}
