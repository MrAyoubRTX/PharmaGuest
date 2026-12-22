<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacien extends Model
{
    protected $table = 'pharmacien';
    protected $primaryKey = 'cin';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['cin', 'numero_inscription_ordre'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'cin', 'cin');
    }

    public function ordonnances(): HasMany
    {
        return $this->hasMany(Ordonnance::class, 'cin_pharmacien', 'cin');
    }

    /** Commandes validées par ce pharmacien. */
    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'cin_pharmacien', 'cin');
    }

    /** Commandes remises au client par ce pharmacien. */
    public function commandesRemises(): HasMany
    {
        return $this->hasMany(Commande::class, 'cin_pharmacien_remise', 'cin');
    }
}
