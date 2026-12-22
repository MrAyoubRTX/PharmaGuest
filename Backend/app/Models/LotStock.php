<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LotStock extends Model
{
    protected $table = 'lot_stock';
    protected $primaryKey = 'id_lot';
    public $timestamps = false;

    protected $fillable = [
        'numero_lot', 'date_reception', 'date_peremption', 'qte_initiale', 'qte_actuelle',
        'id_produit', 'cin_gestionnaire', 'id_cmd_fourn',
    ];

    protected function casts(): array
    {
        return [
            'date_reception' => 'date',
            'date_peremption' => 'date',
            'qte_initiale' => 'integer',
            'qte_actuelle' => 'integer',
        ];
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class, 'id_produit', 'id_produit');
    }

    public function gestionnaire(): BelongsTo
    {
        return $this->belongsTo(GestionnaireStock::class, 'cin_gestionnaire', 'cin');
    }

    public function commandeFournisseur(): BelongsTo
    {
        return $this->belongsTo(CommandeFournisseur::class, 'id_cmd_fourn', 'id_cmd_fourn');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class, 'id_lot', 'id_lot');
    }
}
