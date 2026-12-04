@extends('layouts.app')
@section('title', 'Indemnités des stagiaires')
@section('module-sidebar') @include('ressources_humaines._sidebar') @endsection
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div><h2 class="fw-bold mb-1">Indemnités des stagiaires</h2><p class="text-muted mb-0">Préparez, validez et enregistrez le paiement mensuel des stagiaires.</p></div>
        <div class="d-flex gap-2"><a href="{{ route('parametres.rh.indemnites-stagiaires.pdf', request()->only('annee','mois','statut')) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Télécharger PDF</a><a href="{{ route('parametres.rh.paie') }}" class="btn btn-outline-primary"><i class="bi bi-cash-stack me-1"></i>Paie du personnel</a></div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @can('createPayroll')
    <div class="d-flex justify-content-end mb-3"><button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#nouvelleIndemnite" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="nouvelleIndemnite"><i class="bi bi-plus-circle me-1"></i>Nouvelle indemnité</button></div>
    <div class="collapse @if($errors->any()) show @endif" id="nouvelleIndemnite"><div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
        <h5 class="fw-bold mb-3">Préparer une indemnité</h5>
        @if($employes->isEmpty())
            <div class="alert alert-info mb-0">Aucun stagiaire avec un contrat de stage actif. Créez et activez d’abord un contrat de type Stage.</div>
        @else
        <form method="POST" action="{{ route('parametres.rh.indemnites-stagiaires.store') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="employe_id">Stagiaire</label>
                <select class="form-select" id="employe_id" name="employe_id" required>
                    <option value="">Sélectionner</option>
                    @foreach($employes as $employe)
                        @php
                            $contrat = $employe->contrats->first();
                        @endphp
                        @if($contrat)
                            <option value="{{ $employe->id }}" data-montant="{{ (float)$contrat->indemnites_fixes > 0 ? $contrat->indemnites_fixes : $contrat->salaire_base }}" data-monnaie="{{ $contrat->devise }}" @selected((string)old('employe_id')===(string)$employe->id)>
                                {{ $employe->matricule }} — {{ $employe->nom }} {{ $employe->postnom }} {{ $employe->prenom }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label" for="annee">Année</label><input id="annee" type="number" name="annee" min="2000" max="2100" value="{{ old('annee', $periodeAnnee) }}" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label" for="mois">Mois</label><select id="mois" name="mois" class="form-select" required>@foreach(range(1,12) as $mois)<option value="{{ $mois }}" @selected((int)old('mois',$periodeMois)===$mois)>{{ str_pad((string)$mois,2,'0',STR_PAD_LEFT) }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label" for="montant">Montant</label><input id="montant" type="number" name="montant" min="0.01" step="0.01" value="{{ old('montant') }}" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label" for="monnaie">Monnaie</label><select id="monnaie" name="monnaie" class="form-select" required><option value="CDF" @selected(old('monnaie','CDF')==='CDF')>CDF</option><option value="USD" @selected(old('monnaie')==='USD')>USD</option></select></div>
            <div class="col-12"><label class="form-label" for="observation">Observation</label><input id="observation" name="observation" value="{{ old('observation') }}" maxlength="2000" class="form-control" placeholder="Facultatif"></div>
            <div class="col-12 text-end"><button class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Enregistrer pour validation</button></div>
        </form>
        @endif
    </div></div></div>
    @endcan

    <form method="GET" action="{{ route('parametres.rh.indemnites-stagiaires') }}" class="card border-0 shadow-sm mb-3"><div class="card-body row g-3 align-items-end">
        <div class="col-md-3"><label class="form-label" for="filtre-annee">Année</label><input id="filtre-annee" type="number" name="annee" value="{{ $periodeAnnee }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label" for="filtre-mois">Mois</label><select id="filtre-mois" name="mois" class="form-select" required>@foreach(range(1,12) as $mois)<option value="{{ $mois }}" @selected((int)$periodeMois===$mois)>{{ str_pad((string)$mois,2,'0',STR_PAD_LEFT) }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="filtre-statut">Statut</label><select id="filtre-statut" name="statut" class="form-select"><option value="">Tous</option>@foreach(['À valider','Validée','Payée'] as $value)<option value="{{ $value }}" @selected(request('statut')===$value)>{{ $value }}</option>@endforeach</select></div>
        <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filtrer</button><a class="btn btn-light border" href="{{ route('parametres.rh.indemnites-stagiaires') }}">Réinitialiser</a></div>
    </div></form>

    <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white py-3"><strong>Stagiaires - indemnités de {{ str_pad((string)$periodeMois,2,'0',STR_PAD_LEFT) }}/{{ $periodeAnnee }}</strong></div><div class="table-responsive"><table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Matricule</th><th>Stagiaire</th><th class="text-end">Indemnité</th><th>Situation</th><th>Actions</th></tr></thead>
        <tbody>@forelse($suiviStagiaires as $suivi)
            @php
                $employe = $suivi['employe'];
                $contrat = $suivi['contrat'];
                $indemnite = $suivi['indemnite'];
                $montantPropose = $contrat ? ((float)$contrat->indemnites_fixes > 0 ? $contrat->indemnites_fixes : $contrat->salaire_base) : 0;
                $couleurStatut = $suivi['statut'] === 'Payée' ? 'success' : (in_array($suivi['statut'], ['Validée','À valider'], true) ? 'primary' : ($suivi['statut'] === 'À préparer' ? 'warning' : 'secondary'));
            @endphp
            <tr>
                <td>{{ $employe->matricule }}</td>
                <td>{{ trim($employe->nom.' '.$employe->postnom.' '.$employe->prenom) }}</td>
                <td class="text-end">@if($indemnite){{ number_format((float)$indemnite->montant,2,',',' ') }} {{ $indemnite->monnaie }}@elseif($suivi['contrat_couvre_periode']){{ number_format((float)$montantPropose,2,',',' ') }} {{ $contrat->devise }} <small class="text-muted">(proposé)</small>@else—@endif</td>
                <td><span class="badge text-bg-{{ $couleurStatut }}">{{ $suivi['statut'] }}</span></td>
                <td class="text-nowrap">
                    @if($indemnite)
                        <a class="btn btn-sm btn-outline-danger" href="{{ route('parametres.rh.indemnites-stagiaires.item-pdf',$indemnite) }}" title="Télécharger le PDF"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                        @can('validatePayroll')@if($indemnite->statut==='À valider')<form method="POST" action="{{ route('parametres.rh.indemnites-stagiaires.validate',$indemnite) }}" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success">Valider</button></form>@endif @endcan
                        @can('createPayroll')@if($indemnite->statut==='Validée')<form method="POST" action="{{ route('parametres.rh.indemnites-stagiaires.pay',$indemnite) }}" class="d-inline-flex gap-1">@csrf<input type="hidden" name="date_paiement" value="{{ now()->toDateString() }}"><select name="mode_paiement" class="form-select form-select-sm" required><option value="">Mode</option>@foreach(['Espèces','Mobile Money','Virement bancaire','Chèque'] as $mode)<option>{{ $mode }}</option>@endforeach</select><button class="btn btn-sm btn-primary">Payer</button></form>@endif @endcan
                    @else
                        @if($suivi['contrat_couvre_periode'])
                            @can('createPayroll')<button type="button" class="btn btn-sm btn-outline-primary js-preparer-indemnite" data-employe="{{ $employe->id }}" data-montant="{{ $montantPropose }}" data-monnaie="{{ $contrat->devise }}"><i class="bi bi-plus-circle me-1"></i>Préparer</button>@endcan
                        @else
                            <span class="text-muted small">Contrat hors de cette période</span>
                        @endif
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="5" class="text-center text-muted py-4">Aucun contrat de stage actif.</td></tr>@endforelse</tbody>
    </table></div></div>

    <div class="d-flex justify-content-end mb-2"><button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#historiqueIndemnites" aria-expanded="false" aria-controls="historiqueIndemnites"><i class="bi bi-clock-history me-1"></i>Historique détaillé</button></div>
    <div class="collapse" id="historiqueIndemnites"><div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Période</th><th>Stagiaire</th><th>Contrat</th><th class="text-end">Indemnité</th><th>Statut</th><th>Date / référence du paiement</th><th>Actions</th></tr></thead>
        <tbody>@forelse($indemnites as $indemnite)
            <tr><td>{{ str_pad((string)$indemnite->mois,2,'0',STR_PAD_LEFT) }}/{{ $indemnite->annee }}</td><td>{{ $indemnite->employe?->matricule }} — {{ $indemnite->employe?->nom }} {{ $indemnite->employe?->prenom }}</td><td>{{ $indemnite->contrat?->numero ?? '—' }}</td><td class="text-end fw-semibold">{{ number_format((float)$indemnite->montant,2,',',' ') }} {{ $indemnite->monnaie }}</td><td><span class="badge text-bg-{{ $indemnite->statut==='Payée'?'success':($indemnite->statut==='Validée'?'primary':'warning') }}">{{ $indemnite->statut }}</span>@if($indemnite->observation)<small class="d-block text-muted">{{ $indemnite->observation }}</small>@endif</td><td>{{ $indemnite->date_paiement?->format('d/m/Y') ?? '—' }}<small class="d-block text-muted">{{ $indemnite->reference_paiement ?? '—' }}</small></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-danger" href="{{ route('parametres.rh.indemnites-stagiaires.item-pdf',$indemnite) }}" title="Télécharger le PDF"><i class="bi bi-file-earmark-pdf"></i> PDF</a> 
                @can('validatePayroll')@if($indemnite->statut==='À valider')<form method="POST" action="{{ route('parametres.rh.indemnites-stagiaires.validate',$indemnite) }}" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success">Valider</button></form>@endif @endcan
                @can('createPayroll')@if($indemnite->statut==='Validée')<form method="POST" action="{{ route('parametres.rh.indemnites-stagiaires.pay',$indemnite) }}" class="d-flex flex-wrap gap-1 mt-1">@csrf<input type="date" name="date_paiement" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required><select name="mode_paiement" class="form-select form-select-sm" required><option value="">Mode</option>@foreach(['Espèces','Mobile Money','Virement bancaire','Chèque'] as $mode)<option>{{ $mode }}</option>@endforeach</select><input name="reference_paiement" class="form-control form-control-sm" placeholder="Référence (facultative)"><button class="btn btn-sm btn-primary">Payer</button></form>@endif @endcan
            </td></tr>
        @empty<tr><td colspan="7" class="text-center text-muted py-5">Aucune indemnité pour ces filtres.</td></tr>@endforelse</tbody>
    </table></div></div>
    <div class="mt-3">{{ $indemnites->links() }}</div></div>
</div>
@push('scripts')<script>
document.addEventListener('DOMContentLoaded', () => {
    const employe = document.getElementById('employe_id');
    const montant = document.getElementById('montant');
    const monnaie = document.getElementById('monnaie');
    const collapse = document.getElementById('nouvelleIndemnite');
    const actualiser = () => {
        const option = employe?.selectedOptions[0];
        if (!option?.value) return;
        if (!montant.value) montant.value = option.dataset.montant || '';
        monnaie.value = option.dataset.monnaie || 'CDF';
    };
    employe?.addEventListener('change', () => { montant.value = ''; actualiser(); });
    document.querySelectorAll('.js-preparer-indemnite').forEach(button => button.addEventListener('click', () => {
        employe.value = button.dataset.employe;
        montant.value = button.dataset.montant || '';
        monnaie.value = button.dataset.monnaie || 'CDF';
        bootstrap.Collapse.getOrCreateInstance(collapse).show();
        collapse.scrollIntoView({behavior: 'smooth', block: 'start'});
    }));
    actualiser();
});
</script>@endpush
@endsection
