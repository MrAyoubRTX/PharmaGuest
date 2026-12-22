<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Facture extends Model
{
    protected $table = 'facture';
    protected $primaryKey = 'id_facture';
    public $timestamps = false;

    protected $fillable = [
        'numero_facture', 'date_emission', 'montant_ht', 'tva', 'montant_ttc',
        'statut_facture', 'mode_paiement', 'id_commande',
    ];

    protected function casts(): array
    {
        return [
            'date_emission' => 'date',
            'montant_ht' => 'decimal:2',
            'tva' => 'decimal:2',
            'montant_ttc' => 'decimal:2',
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class, 'id_commande', 'id_commande');
    }
}
