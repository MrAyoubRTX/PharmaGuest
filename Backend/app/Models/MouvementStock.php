<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementStock extends Model
{
    protected $table = 'mouvement_stock';
    protected $primaryKey = 'id_mouvement';
    public $timestamps = false;

    protected $fillable = [
        'type_mouvement', 'qte_mouvement', 'date_mouvement', 'motif', 'id_lot',
        'cin_gestionnaire', 'id_commande',
    ];

    protected function casts(): array
    {
        return [
            'qte_mouvement' => 'integer',
            'date_mouvement' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LotStock::class, 'id_lot', 'id_lot');
    }

    public function gestionnaire(): BelongsTo
    {
        return $this->belongsTo(GestionnaireStock::class, 'cin_gestionnaire', 'cin');
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class, 'id_commande', 'id_commande');
    }
}
