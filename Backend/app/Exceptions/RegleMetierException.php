<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Refus d'une opération pour une raison métier (réponse 422 { message, data }).
 * Laravel appelle render() automatiquement.
 */
class RegleMetierException extends Exception
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'data' => null], 422, [], JSON_UNESCAPED_UNICODE);
    }
}
