@extends('layouts.app')

@section('title', 'Périodes de paie')

@section('module-sidebar')
    @include('ressources_humaines._sidebar')
@endsection

@section('content')
<div class="container-fluid py-4">
    <h2>Périodes de paie</h2>

    @foreach (['success' => 'success', 'error' => 'danger'] as $key => $class)
        @if (session($key))
            <div class="alert alert-{{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @can('createPayroll')
        <form method="POST" action="{{ route('parametres.rh.periodes.store') }}" class="card card-body border-0 shadow-sm mb-4">
            @csrf
            <div class="row g-2">
                <div class="col"><input name="libelle" class="form-control" placeholder="Septembre 2026" required></div>
                <div class="col"><input name="date_debut" type="date" class="form-control" required></div>
                <div class="col"><input name="date_fin" type="date" class="form-control" required></div>
                <div class="col"><input name="annee" type="number" min="2000" max="2100" value="{{ now()->year }}" class="form-control" required></div>
                <div class="col"><input name="mois" type="number" min="1" max="12" value="{{ now()->month }}" class="form-control" required></div>
                <div class="col-auto"><button class="btn btn-primary">Ouvrir</button></div>
            </div>
        </form>
    @endcan

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Période</th><th>Dates</th><th>Statut</th>@can('managePayrollPeriods')<th>Actions</th>@endcan</tr></thead>
                <tbody>
                @forelse ($periodes as $p)
                    <tr>
                        <td>{{ $p->libelle }}</td>
                        <td>{{ $p->date_debut->format('d/m/Y') }} – {{ $p->date_fin->format('d/m/Y') }}</td>
                        <td>{{ $p->statut }}</td>
                        @can('managePayrollPeriods')
                            <td>
                                @if ($p->statut === 'Ouverte')
                                    <details>
                                        <summary class="btn btn-sm btn-outline-primary">Modifier</summary>
                                        <form method="POST" action="{{ route('parametres.rh.periodes.update', $p) }}" class="row g-2 mt-2">
                                            @csrf @method('PUT')
                                            <div class="col-md-3"><input name="libelle" class="form-control form-control-sm" value="{{ $p->libelle }}" aria-label="Libellé" required></div>
                                            <div class="col-md-2"><input name="date_debut" type="date" class="form-control form-control-sm" value="{{ $p->date_debut->format('Y-m-d') }}" aria-label="Date de début" required></div>
                                            <div class="col-md-2"><input name="date_fin" type="date" class="form-control form-control-sm" value="{{ $p->date_fin->format('Y-m-d') }}" aria-label="Date de fin" required></div>
                                            <div class="col-md-1"><input name="annee" type="number" min="2000" max="2100" class="form-control form-control-sm" value="{{ $p->annee }}" aria-label="Année" required></div>
                                            <div class="col-md-1"><input name="mois" type="number" min="1" max="12" class="form-control form-control-sm" value="{{ $p->mois }}" aria-label="Mois" required></div>
                                            <div class="col-auto"><button class="btn btn-sm btn-primary">Enregistrer</button></div>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('parametres.rh.periodes.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Supprimer cette période de paie ?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                                    </form>
                                @else
                                    <span class="text-muted">Modification disponible quand la période est ouverte.</span>
                                @endif
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4">Aucune période.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $periodes->links() }}
</div>
@endsection
