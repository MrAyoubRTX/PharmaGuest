<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vente\StoreClientRequest;
use App\Http\Requests\Vente\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Clients — pharmacien (RG08 à RG11, O13).
 */
class ClientController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $page = Client::query()
            ->when($request->query('q'), fn ($q, $texte) => $q->where(fn ($q) => $q
                ->where('nom_client', 'like', "%{$texte}%")
                ->orWhere('prenom_client', 'like', "%{$texte}%")
                ->orWhere('tel_client', 'like', "%{$texte}%")))
            ->orderBy('nom_client')->orderBy('prenom_client')
            ->paginate($this->parPage());

        return $this->paginer($page, ClientResource::class, 'Liste des clients.');
    }

    public function show(Client $client): JsonResponse
    {
        $client->load([
            'ordonnances' => fn ($q) => $q->orderByDesc('date_ordonnance'),
            'commandes' => fn ($q) => $q->orderByDesc('date_commande'),
        ]);

        return $this->repondre(new ClientResource($client), 'Client.');
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        return $this->repondre(new ClientResource(Client::create($request->validated())), 'Client enregistré.', 201);
    }

    public function update(UpdateClientRequest $request, Client $client): JsonResponse
    {
        $client->update($request->validated());

        return $this->repondre(new ClientResource($client), 'Client mis à jour.');
    }
}
