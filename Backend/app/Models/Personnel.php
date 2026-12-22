<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Personnel extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'personnel';
    protected $primaryKey = 'cin';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    /** Colonne utilisée comme mot de passe pour l'authentification. */
    protected $authPasswordName = 'mot_de_passe';

    protected $fillable = [
        'cin', 'nom_personnel', 'prenom_personnel', 'date_naissance', 'ville',
        'adresse_personnel', 'tel_personnel', 'email_personnel', 'mot_de_passe',
        'actif', 'photo', 'role',
    ];

    protected $hidden = ['mot_de_passe'];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'date_creation' => 'datetime',
            'actif' => 'boolean',
            'mot_de_passe' => 'hashed',
        ];
    }

    /**
     * Fiche du sous-type correspondant au rôle (héritage XT, une seule fiche par CIN).
     */
    public function ficheRole(): HasOne
    {
        return match ($this->role) {
            'ADMINISTRATEUR' => $this->administrateur(),
            'PHARMACIEN' => $this->pharmacien(),
            'PREPARATEUR' => $this->preparateur(),
            'GESTIONNAIRE' => $this->gestionnaireStock(),
        };
    }

    public function administrateur(): HasOne
    {
        return $this->hasOne(Administrateur::class, 'cin', 'cin');
    }

    public function pharmacien(): HasOne
    {
        return $this->hasOne(Pharmacien::class, 'cin', 'cin');
    }

    public function preparateur(): HasOne
    {
        return $this->hasOne(Preparateur::class, 'cin', 'cin');
    }

    public function gestionnaireStock(): HasOne
    {
        return $this->hasOne(GestionnaireStock::class, 'cin', 'cin');
    }
}
