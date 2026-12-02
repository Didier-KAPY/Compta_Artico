<?php

namespace App\Http\Controllers;

use App\Models\RhPeriodePaie;
use App\Services\{CurrentEntreprise, RhWorkflowService};
use Illuminate\Http\Request;

class RhPeriodePaieController extends Controller
{
    public function index(CurrentEntreprise $c)
    {
        $id = $c->for()->id;

        return view('ressources_humaines.periodes.index', [
            'periodes' => RhPeriodePaie::where('entreprise_id', $id)->latest('date_debut')->paginate(20),
        ]);
    }

    public function store(Request $r, CurrentEntreprise $c)
    {
        $data = $this->validatedPeriod($r);
        RhPeriodePaie::create($data + [
            'entreprise_id' => $c->for()->id,
            'cree_par' => $r->user()->id,
            'statut' => 'Ouverte',
        ]);

        return back()->with('success', 'Période de paie ouverte.');
    }

    public function update(Request $r, RhPeriodePaie $periode, CurrentEntreprise $c)
    {
        $this->assertOpenPeriod($periode, $c);
        $periode->update($this->validatedPeriod($r));

        return back()->with('success', 'Période de paie modifiée.');
    }

    public function destroy(RhPeriodePaie $periode, CurrentEntreprise $c)
    {
        $this->assertOpenPeriod($periode, $c);

        if ($periode->syntheses()->exists() || $periode->paies()->exists()) {
            return back()->with('error', 'Cette période est liée à des synthèses ou des paies et ne peut pas être supprimée.');
        }

        $periode->delete();

        return back()->with('success', 'Période de paie supprimée.');
    }

    public function transition(Request $r, RhPeriodePaie $periode, RhWorkflowService $w, CurrentEntreprise $c)
    {
        abort_unless($periode->entreprise_id === $c->for()->id, 404);
        $data = $r->validate(['statut' => 'required|in:En préparation,Calculée,Validée,Payée,Clôturée']);
        $w->transition($periode, $data['statut'], [
            'Ouverte' => ['En préparation'],
            'En préparation' => ['Calculée'],
            'Calculée' => ['Validée'],
            'Validée' => ['Payée'],
            'Payée' => ['Clôturée'],
        ], $r->user()->id);

        return back()->with('success', 'Période mise à jour.');
    }

    private function validatedPeriod(Request $request): array
    {
        return $request->validate([
            'libelle' => 'required|string|max:100',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'annee' => 'required|integer|min:2000|max:2100',
            'mois' => 'required|integer|min:1|max:12',
        ]);
    }

    private function assertOpenPeriod(RhPeriodePaie $periode, CurrentEntreprise $c): void
    {
        abort_unless($periode->entreprise_id === $c->for()->id, 404);
        abort_unless($periode->statut === 'Ouverte', 403, 'Seules les périodes ouvertes peuvent être modifiées ou supprimées.');
    }
}
