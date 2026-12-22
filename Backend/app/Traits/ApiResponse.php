<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Format unique des réponses de l'API : { message, data } (+ meta pour les listes paginées).
 */
trait ApiResponse
{
    protected function repondre(mixed $data, string $message, int $status = 200): JsonResponse
    {
        if ($data instanceof JsonResource) {
            $data = $data->resolve();
        }

        return response()->json(
            ['message' => $message, 'data' => $data],
            $status,
            [],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    /**
     * @param  class-string<JsonResource>  $resource
     */
    protected function paginer(LengthAwarePaginator $page, string $resource, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => $resource::collection($page->getCollection())->resolve(),
            'meta' => [
                'page' => $page->currentPage(),
                'par_page' => $page->perPage(),
                'total' => $page->total(),
                'derniere_page' => $page->lastPage(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Taille de page demandée (?par_page=), bornée entre 1 et 100.
     */
    protected function parPage(): int
    {
        return min(max((int) request()->query('par_page', 15), 1), 100);
    }
}
