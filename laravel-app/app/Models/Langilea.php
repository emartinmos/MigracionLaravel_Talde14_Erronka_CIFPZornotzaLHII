<?php

namespace App\Models;

use App\Enums\RolaMota;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Langilea extends Authenticatable
{
    protected $table = 'LANGILEA';
    protected $primaryKey = 'id_langile';
    public $timestamps = false;

    protected $fillable = [
        'izena',
        'abizena',
        'erabiltzailea',
        'pasahitza_hash',
        'id_rola',
    ];

    protected $hidden = [
        'pasahitza_hash',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->pasahitza_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'pasahitza_hash';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function rola(): BelongsTo
    {
        return $this->belongsTo(Rola::class, 'id_rola', 'id_rola');
    }

    public function mugimenduak(): HasMany
    {
        return $this->hasMany(Mugimendua::class, 'id_langile', 'id_langile');
    }

    public function rolaIzena(): string
    {
        return $this->rola?->deskribapena ?? '';
    }

    public function isAdmin(): bool
    {
        return strcasecmp($this->rolaIzena(), RolaMota::ADMINISTRATZAILEA->value) === 0;
    }

    public function isLangilea(): bool
    {
        return strcasecmp($this->rolaIzena(), RolaMota::LANGILEA->value) === 0;
    }

    public function isIkuslea(): bool
    {
        return strcasecmp($this->rolaIzena(), RolaMota::IKUSLEA->value) === 0;
    }

    public function canManageOperations(): bool
    {
        return $this->isAdmin() || $this->isLangilea();
    }

    public function izenOsoa(): string
    {
        return trim($this->izena.' '.$this->abizena);
    }

    public function inicialak(): string
    {
        $i = mb_substr((string) $this->izena, 0, 1);
        $a = mb_substr((string) $this->abizena, 0, 1);

        return mb_strtoupper($i.$a);
    }
}
