<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fournisseur extends Model
{
    protected $table = 'fournisseur';
    protected $primaryKey = 'id_fournisseur';
    public $timestamps = false;

    protected $fillable = [
        'raison_sociale', 'contact', 'tel_fournisseur', 'email_fournisseur', 'adresse_fournisseur',
    ];

    public function commandesFournisseur(): HasMany
    {
        return $this->hasMany(CommandeFournisseur::class, 'id_fournisseur', 'id_fournisseur');
    }
}
