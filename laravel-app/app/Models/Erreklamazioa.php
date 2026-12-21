<?php

namespace App\Models;

use App\Enums\EgoeraErreklamazioa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Erreklamazioa extends Model
{
    protected $table = 'ERREKLAMAZIOA';
    protected $primaryKey = 'id_erreklamazio';
    public $timestamps = false;

    protected $fillable = [
        'erreklamazio_data',
        'errek_egoera',
        'deskribapen_bilatua',
        'id_hartzailea',
        'id_langile',
        'id_kategoria',
    ];

    protected $casts = [
        'erreklamazio_data' => 'date:Y-m-d',
        'errek_egoera' => EgoeraErreklamazioa::class,
    ];

    public function hartzailea(): BelongsTo
    {
        return $this->belongsTo(Hartzailea::class, 'id_hartzailea', 'id_hartzailea');
    }

    public function kategoria(): BelongsTo
    {
        return $this->belongsTo(Kategoria::class, 'id_kategoria', 'id_kategoria');
    }

    public function langilea(): BelongsTo
    {
        return $this->belongsTo(Langilea::class, 'id_langile', 'id_langile');
    }
}
