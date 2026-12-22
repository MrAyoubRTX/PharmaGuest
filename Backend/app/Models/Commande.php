<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    protected $table = 'commande';
    protected $primaryKey = 'id_commande';
    public $timestamps = false;

    protected $fillable = [
        'date_commande', 'statut_commande', 'montant_commande', 'id_client', 'cin_pharmacien',
        'id_ordonnance', 'date_remise', 'cin_pharmacien_remise',
    ];

    protected function casts(): array
    {
        return [
            'date_commande' => 'datetime',
            'date_remise' => 'datetime',
            'montant_commande' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'id_client', 'id_client');
    }

    public function pharmacien(): BelongsTo
    {
        return $this->belongsTo(Pharmacien::class, 'cin_pharmacien', 'cin');
    }

    public function pharmacienRemise(): BelongsTo
    {
        return $this->belongsTo(Pharmacien::class, 'cin_pharmacien_remise', 'cin');
    }

    public function ordonnance(): BelongsTo
    {
        return $this->belongsTo(Ordonnance::class, 'id_ordonnance', 'id_ordonnance');
    }

    /**
     * Lignes de la commande : table ligne_commande lue comme table pivot (sans modèle dédié,
     * cahier des charges §7.12). Quantité et prix unitaire dans $produit->pivot.
     */
    public function produits(): BelongsToMany
    {
        return $this->belongsToMany(Produit::class, 'ligne_commande', 'id_commande', 'id_produit')
            ->withPivot('qte_vendue', 'prix_unitaire');
    }

    /**
     * Produits déjà préparés : table preparer lue comme table pivot (sans modèle dédié).
     * Préparateur et date de préparation dans $produit->pivot.
     */
    public function produitsPrepares(): BelongsToMany
    {
        return $this->belongsToMany(Produit::class, 'preparer', 'id_commande', 'id_produit')
            ->withPivot('cin_preparateur', 'date_preparation');
    }

    public function facture(): HasOne
    {
        return $this->hasOne(Facture::class, 'id_commande', 'id_commande');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class, 'id_commande', 'id_commande');
    }
}
