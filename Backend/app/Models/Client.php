<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $table = 'client';
    protected $primaryKey = 'id_client';
    public $timestamps = false;

    protected $fillable = ['nom_client', 'prenom_client', 'tel_client', 'email_client', 'adresse_client'];

    public function ordonnances(): HasMany
    {
        return $this->hasMany(Ordonnance::class, 'id_client', 'id_client');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'id_client', 'id_client');
    }
}
