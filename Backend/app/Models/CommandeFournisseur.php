<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommandeFournisseur extends Model
{
    protected $table = 'commande_fournisseur';
    protected $primaryKey = 'id_cmd_fourn';
    public $timestamps = false;

    protected $fillable = [
        'date_cmd_fourn', 'date_livraison_prevue', 'statut_cmd_fourn', 'montant_cmd_fourn',
        'qte_commandee', 'id_fournisseur', 'id_produit', 'cin_gestionnaire',
    ];

    protected function casts(): array
    {
        return [
            'date_cmd_fourn' => 'date',
            'date_livraison_prevue' => 'date',
            'montant_cmd_fourn' => 'decimal:2',
            'qte_commandee' => 'integer',
        ];
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class, 'id_fournisseur', 'id_fournisseur');
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class, 'id_produit', 'id_produit');
    }

    public function gestionnaire(): BelongsTo
    {
        return $this->belongsTo(GestionnaireStock::class, 'cin_gestionnaire', 'cin');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(LotStock::class, 'id_cmd_fourn', 'id_cmd_fourn');
    }
}
