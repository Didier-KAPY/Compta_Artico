<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 30px 38px; }
        body { font-family: DejaVu Sans, sans-serif; color: #101828; font-size: 10px; font-weight: 600; }
        .header { border-bottom: 4px solid #0f2744; padding-bottom: 10px; margin-bottom: 14px; }
        .logo { max-height: 48px; max-width: 100px; float: right; }
        h1 { color: #0f2744; font-size: 18px; margin: 0 0 5px; }
        .muted { color: #344054; font-weight: 600; }
        .filters { margin: 8px 0 12px; padding: 8px; background: #e4e7ec; color: #101828; font-weight: 600; }
        .summary { width: 100%; margin: 10px 0; border-collapse: separate; }
        .summary td { padding: 7px; border: 1.5px solid #667085; color: #101828; font-weight: 600; }
        .summary strong { color: #0f2744; font-size: 12px; font-weight: 700; }
        table.rows { width: 100%; border-collapse: collapse; }
        .rows thead { display: table-header-group; }
        .rows th { background: #0f2744; color: #fff; padding: 7px 5px; text-align: left; }
        .rows td { border-bottom: 1.5px solid #98a2b3; padding: 6px 5px; vertical-align: top; color: #101828; font-weight: 600; }
        .amount { text-align: right; white-space: nowrap; font-weight: 700; }
        .footer { position: fixed; bottom: -23px; left: 0; right: 0; border-top: 1px solid #667085; padding-top: 5px; color: #344054; font-size: 9px; font-weight: 600; }
        .page:after { content: counter(page); }
    </style>
</head>
<body>
    <div class="header">
        @if($entreprise->logo && file_exists(public_path('storage/'.$entreprise->logo)))<img class="logo" src="{{ public_path('storage/'.$entreprise->logo) }}">@endif
        <h1>INDEMNITÉS DES STAGIAIRES</h1>
        <strong>{{ $entreprise->nom_entreprise }}</strong>@include('partials.entreprise-identifiants')
        <div class="muted">{{ $entreprise->adresse }} - {{ $entreprise->telephone }}</div>
    </div>
    <div class="filters"><strong>Filtres :</strong> Année {{ $filtres['Année'] }} | Mois {{ $filtres['Mois'] }} | Statut {{ $filtres['Statut'] }} <span class="muted">| Généré le {{ now()->format('d/m/Y H:i') }}</span></div>

    <table class="summary"><tr>
        <td><strong>{{ $indemnites->count() }}</strong><br>Indemnité(s) listée(s)</td>
        @forelse($totaux as $monnaie => $total)<td><strong>{{ number_format((float)$total,2,',',' ') }} {{ $monnaie }}</strong><br>Total {{ $monnaie }}</td>@empty<td><strong>0,00</strong><br>Total</td>@endforelse
    </tr></table>

    <table class="rows">
        <thead><tr><th>Période</th><th>Matricule</th><th>Stagiaire</th><th>Contrat</th><th class="amount">Montant</th><th>Statut</th><th>Date paiement</th><th>Mode</th><th>Référence</th><th>Observation</th></tr></thead>
        <tbody>
        @forelse($indemnites as $indemnite)
            <tr>
                <td>{{ str_pad((string)$indemnite->mois,2,'0',STR_PAD_LEFT) }}/{{ $indemnite->annee }}</td>
                <td>{{ preg_replace('/^(?=(?:DF|DT))/i', 'STG-', (string)($indemnite->employe?->matricule ?? '-')) }}</td>
                <td>{{ trim(($indemnite->employe?->nom ?? '').' '.($indemnite->employe?->postnom ?? '').' '.($indemnite->employe?->prenom ?? '')) ?: '-' }}</td>
                <td>{{ $indemnite->contrat?->numero ?? '-' }}</td>
                <td class="amount">{{ number_format((float)$indemnite->montant,2,',',' ') }} {{ $indemnite->monnaie }}</td>
                <td>{{ $indemnite->statut }}</td>
                <td>{{ $indemnite->date_paiement?->format('d/m/Y') ?? '-' }}</td>
                <td>{{ $indemnite->mode_paiement ?? '-' }}</td>
                <td>{{ $indemnite->reference_paiement ?? '-' }}</td>
                <td>{{ $indemnite->observation ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="10" style="text-align:center;padding:18px">Aucune indemnité pour ces filtres.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="footer">Document RH - Indemnités stagiaires <span style="float:right">Page <span class="page"></span></span></div>
</body>
</html>
