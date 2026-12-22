<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Preparateur extends Model
{
    protected $table = 'preparateur';
    protected $primaryKey = 'cin';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['cin', 'numero_diplome'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'cin', 'cin');
    }
}
