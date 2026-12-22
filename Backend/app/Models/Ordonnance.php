<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ordonnance extends Model
{
    protected $table = 'ordonnance';
    protected $primaryKey = 'id_ordonnance';
    public $timestamps = false;

    protected $fillable = [
        'medecin_prescripteur', 'date_ordonnance', 'statut_ordonnance', 'id_client', 'cin_pharmacien',
    ];

    protected function casts(): array
    {
        return ['date_ordonnance' => 'date'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'id_client', 'id_client');
    }

    public function pharmacien(): BelongsTo
    {
        return $this->belongsTo(Pharmacien::class, 'cin_pharmacien', 'cin');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'id_ordonnance', 'id_ordonnance');
    }
}
