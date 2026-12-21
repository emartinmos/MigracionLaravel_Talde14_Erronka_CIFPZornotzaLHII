<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jakinarazpena extends Model
{
    protected $table = 'JAKINARAZPENA';
    protected $primaryKey = 'id_jakinarazpena';
    public $timestamps = false;

    protected $fillable = [
        'bidaltze_data',
        'kanala',
        'mezua',
        'irakurrita',
        'id_erreklamazio',
        'id_artikulua',
    ];

    protected $casts = [
        'bidaltze_data' => 'date:Y-m-d',
        'irakurrita' => 'boolean',
    ];

    public function erreklamazioa(): BelongsTo
    {
        return $this->belongsTo(Erreklamazioa::class, 'id_erreklamazio', 'id_erreklamazio');
    }

    public function artikulua(): BelongsTo
    {
        return $this->belongsTo(Artikulua::class, 'id_artikulua', 'id_artikulua');
    }
}
