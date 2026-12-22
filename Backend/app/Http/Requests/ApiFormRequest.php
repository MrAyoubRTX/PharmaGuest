<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator as LaravelValidator;

/**
 * Base de tous les FormRequest de l'API : messages de validation en français
 * et réponse 422 au format { message, data, errors }.
 * L'accès par rôle est contrôlé par le middleware « role » : authorize() renvoie true.
 */
abstract class ApiFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'required_if' => 'Le champ :attribute est obligatoire.',
            'present' => 'Le champ :attribute doit être présent.',
            'prohibited' => 'Le champ :attribute ne peut pas être modifié ici.',
            'missing' => 'Le champ :attribute ne peut pas être modifié ici.',
            'string' => 'Le champ :attribute doit être une chaîne de caractères.',
            'integer' => 'Le champ :attribute doit être un nombre entier.',
            'numeric' => 'Le champ :attribute doit être un nombre.',
            'decimal' => 'Le champ :attribute doit avoir au plus :decimal décimales.',
            'boolean' => 'Le champ :attribute doit être vrai ou faux.',
            'array' => 'Le champ :attribute doit être une liste.',
            'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
            'date' => 'Le champ :attribute doit être une date valide.',
            'in' => 'La valeur du champ :attribute est invalide.',
            'regex' => 'Le format du champ :attribute est invalide.',
            'distinct' => 'Le champ :attribute contient une valeur en double.',
            'exists' => "L'élément choisi pour :attribute n'existe pas.",
            'unique' => 'Cette valeur de :attribute est déjà utilisée.',
            'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
            'different' => 'Le champ :attribute doit être différent de :other.',
            'current_password' => "L'ancien mot de passe est incorrect.",
            // « :date » est remplacé par datePourMessage() : « aujourd'hui » ou « la date de … ».
            'before' => 'Le champ :attribute doit être une date antérieure à :date.',
            'before_or_equal' => 'Le champ :attribute doit être une date antérieure ou égale à :date.',
            'after' => 'Le champ :attribute doit être une date postérieure à :date.',
            'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale à :date.',
            'min' => [
                'numeric' => 'Le champ :attribute doit être supérieur ou égal à :min.',
                'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
                'array' => 'Le champ :attribute doit contenir au moins :min élément(s).',
            ],
            'max' => [
                'numeric' => 'Le champ :attribute doit être inférieur ou égal à :max.',
                'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
                'array' => 'Le champ :attribute ne doit pas contenir plus de :max éléments.',
            ],
            'password.mixed' => 'Le champ :attribute doit contenir au moins une majuscule et une minuscule.',
            'password.numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        ];
    }

    /**
     * Remplacements français de « :date » et « :decimal » (défauts D1 à D3).
     * Laravel insérerait sinon le paramètre brut de la règle : « au today »,
     * « au date de réception », « 0-2 décimales ». Les règles elles-mêmes ne changent pas.
     */
    protected function getValidatorInstance()
    {
        $validator = parent::getValidatorInstance();

        if ($validator instanceof LaravelValidator) {
            $date = fn (string $message, string $attribut, string $regle, array $parametres, LaravelValidator $v) => str_replace(
                ':date', $this->datePourMessage($parametres[0] ?? '', $v), $message);

            $validator->addReplacers([
                'before' => $date,
                'before_or_equal' => $date,
                'after' => $date,
                'after_or_equal' => $date,
                // decimal:0,2 => « au plus 2 décimales » (borne maximale).
                'decimal' => fn (string $message, string $attribut, string $regle, array $parametres) => str_replace(
                    ':decimal', (string) end($parametres), $message),
            ]);
        }

        return $validator;
    }

    /** « today » => « aujourd'hui » ; autre champ => « la date de … » ; date fixe => cette date. */
    private function datePourMessage(string $parametre, LaravelValidator $validator): string
    {
        $mots = ['today' => "aujourd'hui", 'tomorrow' => 'demain', 'yesterday' => 'hier'];
        if (isset($mots[$parametre])) {
            return $mots[$parametre];
        }

        if (strtotime($parametre) === false) {
            // Référence à un autre champ : tous les champs comparés sont des « date de … ».
            $libelle = $validator->getDisplayableAttribute($parametre);

            return str_starts_with($libelle, 'date') ? "la {$libelle}" : "« {$libelle} »";
        }

        return $parametre;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Les données envoyées sont invalides.',
            'data' => null,
            'errors' => $validator->errors(),
        ], 422, [], JSON_UNESCAPED_UNICODE));
    }
}
