<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vue SQL v_stock_faible (lecture seule) : produits dont le stock disponible <= seuil d'alerte.
 */
class StockFaible extends Model
{
    protected $table = 'v_stock_faible';
    protected $primaryKey = 'id_produit';
    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'seuil_alerte' => 'integer',
            'stock_disponible' => 'integer',
        ];
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class, 'id_produit', 'id_produit');
    }
}
