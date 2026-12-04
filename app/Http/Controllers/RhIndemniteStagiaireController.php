<?php

namespace App\Http\Controllers;

use App\Models\Employe;
use App\Models\RhContrat;
use App\Models\RhIndemniteStagiaire;
use App\Services\CurrentEntreprise;
use App\Services\RhWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;

class RhIndemniteStagiaireController extends Controller
{
    public function index(Request $request, CurrentEntreprise $context)
    {
        $entreprise = $context->for($request->user());
        $periodeAnnee = $request->integer('annee') ?: now()->year;
        $periodeMois = $request->integer('mois') ?: now()->month;
        $employes = Employe::query()
            ->where('entreprise_id', $entreprise->id)
            ->where('statut', 'Actif')
            ->whereHas('contrats', fn ($query) => $query->where('type', 'Stage')->where('statut', 'Actif'))
            ->with(['contrats' => fn ($query) => $query->where('type', 'Stage')->where('statut', 'Actif')->latest('date_debut')])
            ->orderBy('nom')->get();

        $indemnites = $this->indemnitesQuery($request, $entreprise->id)
            ->paginate(20)->withQueryString();

        $debutPeriode = sprintf('%04d-%02d-01', $periodeAnnee, $periodeMois);
        $finPeriode = date('Y-m-t', strtotime($debutPeriode));
        $indemnitesPeriode = RhIndemniteStagiaire::query()->where('entreprise_id', $entreprise->id)
            ->where('annee', $periodeAnnee)->where('mois', $periodeMois)->get()->keyBy('employe_id');
        $suiviStagiaires = $employes->map(function (Employe $employe) use ($debutPeriode, $finPeriode, $indemnitesPeriode): array {
            $contratPeriode = $employe->contrats->first(function (RhContrat $contrat) use ($debutPeriode, $finPeriode): bool {
                $debut = $contrat->date_debut?->toDateString();
                $fin = $contrat->date_fin?->toDateString();
                return $debut && $debut <= $finPeriode && (! $fin || $fin >= $debutPeriode);
            });
            $contrat = $contratPeriode ?? $employe->contrats->first();
            $indemnite = $indemnitesPeriode->get($employe->id);

            return [
                'employe' => $employe,
                'contrat' => $contrat,
                'indemnite' => $indemnite,
                'contrat_couvre_periode' => (bool) $contratPeriode,
                'statut' => $indemnite?->statut ?? ($contratPeriode ? 'À préparer' : 'Hors période du contrat'),
            ];
        });

        return view('ressources_humaines.indemnites-stagiaires', compact('employes', 'indemnites', 'suiviStagiaires', 'periodeAnnee', 'periodeMois'));
    }

    public function downloadPdf(Request $request, CurrentEntreprise $context)
    {
        $entreprise = $context->for($request->user());
        $indemnites = $this->indemnitesQuery($request, $entreprise->id)->get();
        $totaux = $indemnites->groupBy('monnaie')->map(fn ($rows) => $rows->sum(fn ($row) => (float) $row->montant));
        $filtres = [
            'Année' => $request->input('annee') ?: 'Toutes',
            'Mois' => $request->filled('mois') ? str_pad((string) $request->integer('mois'), 2, '0', STR_PAD_LEFT) : 'Tous',
            'Statut' => $request->input('statut') ?: 'Tous',
        ];

        return Pdf::loadView('ressources_humaines.indemnites-stagiaires-pdf', compact('entreprise', 'indemnites', 'totaux', 'filtres'))
            ->setPaper('a4', 'landscape')
            ->download('indemnites-stagiaires-'.now()->format('Ymd-His').'.pdf');
    }

    public function downloadOnePdf(Request $request, RhIndemniteStagiaire $indemnite, CurrentEntreprise $context)
    {
        $this->sameCompany($request, $indemnite, $context);
        $indemnite->loadMissing(['employe', 'contrat']);
        $entreprise = $context->for($request->user());
        $gerant = app(\App\Services\RhPayslipSignatureService::class)->gerant($entreprise);

        $nomStagiaire = $indemnite->employe?->matricule ?: (string) $indemnite->employe_id;
        $nomFichier = sprintf('indemnite-stagiaire-%04d%02d-%s.pdf', $indemnite->annee, $indemnite->mois, $nomStagiaire);

        return Pdf::loadView('ressources_humaines.indemnite-stagiaire-pdf', compact('entreprise', 'indemnite', 'gerant'))
            ->setPaper('a4', 'portrait')
            ->download($nomFichier);
    }

    private function indemnitesQuery(Request $request, int $entrepriseId)
    {
        return RhIndemniteStagiaire::query()
            ->with(['employe', 'contrat'])
            ->where('entreprise_id', $entrepriseId)
            ->when($request->filled('annee'), fn ($query) => $query->where('annee', $request->integer('annee')))
            ->when($request->filled('mois'), fn ($query) => $query->where('mois', $request->integer('mois')))
            ->when($request->filled('statut'), fn ($query) => $query->where('statut', $request->input('statut')))
            ->orderByDesc('annee')->orderByDesc('mois')->orderBy('employe_id');
    }

    public function store(Request $request, CurrentEntreprise $context)
    {
        $data = $request->validate([
            'employe_id' => ['required', 'integer', 'exists:rh_employes,id'],
            'annee' => ['required', 'integer', 'min:2000', 'max:2100'],
            'mois' => ['required', 'integer', 'between:1,12'],
            'montant' => ['required', 'numeric', 'min:0.01'],
            'monnaie' => ['required', 'in:CDF,USD'],
            'observation' => ['nullable', 'string', 'max:2000'],
        ]);
        $entreprise = $context->for($request->user());
        $employe = Employe::where('entreprise_id', $entreprise->id)->whereKey($data['employe_id'])->firstOrFail();
        $debut = sprintf('%04d-%02d-01', $data['annee'], $data['mois']);
        $fin = date('Y-m-t', strtotime($debut));
        $contrat = RhContrat::query()->where('entreprise_id', $entreprise->id)
            ->where('employe_id', $employe->id)->where('type', 'Stage')->where('statut', 'Actif')
            ->whereDate('date_debut', '<=', $fin)
            ->where(fn ($query) => $query->whereNull('date_fin')->orWhereDate('date_fin', '>=', $debut))
            ->latest('date_debut')->first();
        if (! $contrat) {
            throw ValidationException::withMessages(['employe_id' => 'Aucun contrat de stage actif ne couvre cette période.']);
        }
        if (RhIndemniteStagiaire::where('employe_id', $employe->id)->where('annee', $data['annee'])->where('mois', $data['mois'])->exists()) {
            throw ValidationException::withMessages(['mois' => 'Une indemnité de stage existe déjà pour cet employé et cette période.']);
        }

        $indemnite = RhIndemniteStagiaire::create($data + [
            'entreprise_id' => $entreprise->id,
            'contrat_id' => $contrat->id,
            'statut' => 'À valider',
            'cree_par' => $request->user()->id,
        ]);
        app(RhWorkflowService::class)->trace($indemnite, 'creation_indemnite_stagiaire', $request->user()->id, $data['observation'] ?? null, null, $indemnite->toArray());

        return back()->with('success', 'Indemnité de stage enregistrée et envoyée pour validation.');
    }

    public function validateAllowance(Request $request, RhIndemniteStagiaire $indemnite, CurrentEntreprise $context, RhWorkflowService $workflow)
    {
        $this->sameCompany($request, $indemnite, $context);
        $workflow->transition($indemnite, 'Validée', ['À valider' => ['Validée']], $request->user()->id, null, [
            'valide_par' => $request->user()->id,
            'valide_le' => now(),
        ]);

        return back()->with('success', 'Indemnité validée. Elle peut maintenant être payée.');
    }

    public function pay(Request $request, RhIndemniteStagiaire $indemnite, CurrentEntreprise $context, RhWorkflowService $workflow)
    {
        $this->sameCompany($request, $indemnite, $context);
        $data = $request->validate([
            'date_paiement' => ['required', 'date'],
            'mode_paiement' => ['required', 'in:Espèces,Mobile Money,Virement bancaire,Chèque'],
            'reference_paiement' => ['nullable', 'string', 'max:190', Rule::unique('rh_indemnites_stagiaires', 'reference_paiement')->where('entreprise_id', $indemnite->entreprise_id)],
        ]);
        if ($indemnite->statut !== 'Validée') {
            throw ValidationException::withMessages(['statut' => 'Seule une indemnité validée peut être payée.']);
        }

        DB::transaction(function () use ($request, $indemnite, $data, $workflow) {
            $locked = RhIndemniteStagiaire::whereKey($indemnite->id)->lockForUpdate()->firstOrFail();
            $reference = $data['reference_paiement'] ?? $this->reference($locked);
            $workflow->transition($locked, 'Payée', ['Validée' => ['Payée']], $request->user()->id, null, [
                'date_paiement' => $data['date_paiement'],
                'mode_paiement' => $data['mode_paiement'],
                'reference_paiement' => $reference,
                'paye_par' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Paiement de l’indemnité de stage enregistré.');
    }

    private function reference(RhIndemniteStagiaire $indemnite): string
    {
        $prefix = sprintf('STG-%04d%02d-', $indemnite->annee, $indemnite->mois);
        $last = RhIndemniteStagiaire::where('entreprise_id', $indemnite->entreprise_id)
            ->where('reference_paiement', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('reference_paiement')->value('reference_paiement');
        $next = $last ? ((int) substr($last, -6)) + 1 : 1;

        do {
            $reference = $prefix.str_pad((string) $next++, 6, '0', STR_PAD_LEFT);
        } while (RhIndemniteStagiaire::where('entreprise_id', $indemnite->entreprise_id)->where('reference_paiement', $reference)->exists());

        return $reference;
    }

    private function sameCompany(Request $request, RhIndemniteStagiaire $indemnite, CurrentEntreprise $context): void
    {
        abort_unless((int) $indemnite->entreprise_id === (int) $context->for($request->user())->id, 404);
    }
}
