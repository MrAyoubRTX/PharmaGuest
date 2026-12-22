<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produit extends Model
{
    protected $table = 'produit';
    protected $primaryKey = 'id_produit';
    public $timestamps = false;

    protected $fillable = [
        'nom_commercial', 'type_produit', 'forme', 'dosage', 'prix_achat', 'prix_vente',
        'seuil_alerte', 'ordonnance_obligatoire', 'id_categorie',
    ];

    protected function casts(): array
    {
        return [
            'prix_achat' => 'decimal:2',
            'prix_vente' => 'decimal:2',
            'seuil_alerte' => 'integer',
            'ordonnance_obligatoire' => 'boolean',
        ];
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'id_categorie', 'id_categorie');
    }

    public function commandes(): BelongsToMany
    {
        return $this->belongsToMany(Commande::class, 'ligne_commande', 'id_produit', 'id_commande')
            ->withPivot('qte_vendue', 'prix_unitaire');
    }

    public function commandesFournisseur(): HasMany
    {
        return $this->hasMany(CommandeFournisseur::class, 'id_produit', 'id_produit');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(LotStock::class, 'id_produit', 'id_produit');
    }
}
