<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SessionResource;
use App\Services\SystemeService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Consultation des informations du système — administrateur uniquement (RG65, RG67, §7.9).
 * Lecture seule.
 */
class SystemeController extends Controller
{
    use ApiResponse;

    public function __construct(private SystemeService $systeme) {}

    public function index(): JsonResponse
    {
        return $this->repondre($this->systeme->informations(), 'Informations du système.');
    }

    public function comptes(): JsonResponse
    {
        return $this->repondre($this->systeme->comptes(), 'Comptes du personnel.');
    }

    /** Uniquement les sessions Sanctum encore valides. */
    public function sessions(): JsonResponse
    {
        return $this->paginer($this->systeme->listeSessions($this->parPage()), SessionResource::class, 'Sessions valides.');
    }

    public function commandes(): JsonResponse
    {
        return $this->repondre($this->systeme->commandes(), 'Commandes par statut.');
    }
}
