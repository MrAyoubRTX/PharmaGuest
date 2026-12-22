<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GestionnaireStock extends Model
{
    protected $table = 'gestionnaire_stock';
    protected $primaryKey = 'cin';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['cin', 'depot_affecte'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'cin', 'cin');
    }

    public function commandesFournisseur(): HasMany
    {
        return $this->hasMany(CommandeFournisseur::class, 'cin_gestionnaire', 'cin');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(LotStock::class, 'cin_gestionnaire', 'cin');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class, 'cin_gestionnaire', 'cin');
    }
}
