<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Personnel\ReinitialiserMotDePasseRequest;
use App\Http\Requests\Personnel\StorePersonnelRequest;
use App\Http\Requests\Personnel\UpdatePersonnelRequest;
use App\Http\Resources\PersonnelResource;
use App\Models\Personnel;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Comptes du personnel — administrateur (RG05, RG06, RG66, RG83, RG84, RG88 ; O01, O05, O06).
 * Un compte n'est jamais supprimé (§7.8) : pas de destroy.
 */
class PersonnelController extends Controller
{
    use ApiResponse;

    /** Attributs propres au sous-type (RG69), stockés dans la table du rôle. */
    private const DETAILS_ROLE = ['date_nomination', 'numero_inscription_ordre', 'numero_diplome', 'depot_affecte'];

    private const FICHES = ['administrateur', 'pharmacien', 'preparateur', 'gestionnaireStock'];

    public function index(Request $request): JsonResponse
    {
        $page = Personnel::with(self::FICHES)
            ->when($request->query('role'), fn ($q, $role) => $q->where('role', $role))
            ->when($request->has('actif'), fn ($q) => $q->where('actif', $request->boolean('actif')))
            ->when($request->query('q'), fn ($q, $texte) => $q->where(fn ($q) => $q
                ->where('cin', 'like', "%{$texte}%")
                ->orWhere('nom_personnel', 'like', "%{$texte}%")
                ->orWhere('prenom_personnel', 'like', "%{$texte}%")
                ->orWhere('email_personnel', 'like', "%{$texte}%")))
            ->orderBy('nom_personnel')->orderBy('prenom_personnel')
            ->paginate($this->parPage());

        return $this->paginer($page, PersonnelResource::class, 'Liste du personnel.');
    }

    public function show(Personnel $personnel): JsonResponse
    {
        return $this->repondre(new PersonnelResource($personnel->load(self::FICHES)), 'Membre du personnel.');
    }

    /** O01 — La fiche du rôle est créée par trg_personnel_ai, puis complétée si besoin. */
    public function store(StorePersonnelRequest $request): JsonResponse
    {
        $donnees = $request->validated();
        $details = Arr::only($donnees, self::DETAILS_ROLE);

        $personnel = DB::transaction(function () use ($donnees, $details) {
            $personnel = Personnel::create(Arr::except($donnees, self::DETAILS_ROLE));
            if ($details) {
                $personnel->ficheRole()->update($details);
            }

            return $personnel->refresh();
        });

        return $this->repondre(new PersonnelResource($personnel), 'Compte créé.', 201);
    }

    public function update(UpdatePersonnelRequest $request, Personnel $personnel): JsonResponse
    {
        $donnees = $request->validated();
        $details = Arr::only($donnees, self::DETAILS_ROLE);

        DB::transaction(function () use ($personnel, $donnees, $details) {
            $personnel->update(Arr::except($donnees, self::DETAILS_ROLE));
            if ($details) {
                $personnel->ficheRole()->update($details);
            }
        });

        return $this->repondre(new PersonnelResource($personnel->refresh()), 'Compte mis à jour.');
    }

    /** O06 — Réactiver un compte. */
    public function activer(Personnel $personnel): JsonResponse
    {
        $personnel->update(['actif' => true]);

        return $this->repondre(new PersonnelResource($personnel->refresh()), 'Compte activé.');
    }

    /** O06 — Désactiver (refusé pour le dernier administrateur actif : trg_personnel_bu) ; ses jetons sont révoqués. */
    public function desactiver(Personnel $personnel): JsonResponse
    {
        DB::transaction(function () use ($personnel) {
            $personnel->update(['actif' => false]);
            $personnel->tokens()->delete();
        });

        return $this->repondre(new PersonnelResource($personnel->refresh()), 'Compte désactivé.');
    }

    /** O05 — Nouveau mot de passe sans l'ancien (RG88) ; le membre doit se reconnecter. */
    public function reinitialiserMotDePasse(ReinitialiserMotDePasseRequest $request, Personnel $personnel): JsonResponse
    {
        DB::transaction(function () use ($request, $personnel) {
            $personnel->update(['mot_de_passe' => $request->validated('mot_de_passe')]);
            $personnel->tokens()->delete();
        });

        return $this->repondre(null, 'Mot de passe réinitialisé.');
    }
}
