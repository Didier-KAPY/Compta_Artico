<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 38px; }
        body { font-family: DejaVu Sans, sans-serif; color: #101828; font-size: 12px; font-weight: 600; }
        .header { border-bottom: 4px solid #0f2744; padding-bottom: 14px; margin-bottom: 24px; }
        .logo { max-height: 58px; max-width: 115px; float: right; }
        h1 { color: #0f2744; font-size: 21px; font-weight: 700; margin: 0 0 8px; }
        h2 { color: #0f2744; font-size: 14px; font-weight: 700; margin: 24px 0 9px; }
        .muted { color: #344054; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        .details td { padding: 9px 8px; border-bottom: 1.5px solid #98a2b3; font-weight: 600; color: #101828; }
        .details td:first-child { width: 34%; color: #344054; font-weight: 700; }
        .amount { margin: 22px 0; padding: 15px; background: #0f766e; border-left: 5px solid #0f2744; color: #fff; font-size: 18px; font-weight: 700; }
        .signatures { width: 100%; margin-top: 42px; border-collapse: collapse; page-break-inside: avoid; }
        .signatures td { width: 33.33%; text-align: center; vertical-align: top; padding: 8px; font-weight: 700; color: #101828; }
        .signature-space { height: 82px; padding-top: 8px; }
        .signature-image { max-width: 140px; max-height: 72px; }
        .sign-line { border-top: 1.5px solid #344054; padding-top: 6px; margin-top: 10px; font-weight: 700; }
        .footer { position: fixed; bottom: -20px; left: 0; right: 0; border-top: 1px solid #667085; padding-top: 7px; color: #344054; font-size: 9px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="header">
        @if($entreprise->logo && file_exists(public_path('storage/'.$entreprise->logo)))<img class="logo" src="{{ public_path('storage/'.$entreprise->logo) }}">@endif
        <h1>INDEMNITÉ DE STAGE</h1>
        <strong>{{ $entreprise->nom_entreprise }}</strong>@include('partials.entreprise-identifiants')
        <div class="muted">{{ $entreprise->adresse }} - {{ $entreprise->telephone }}</div>
    </div>

    <h2>STAGIAIRE ET PÉRIODE</h2>
    <table class="details"><tbody>
        <tr><td>Nom complet</td><td>{{ trim(($indemnite->employe?->nom ?? '').' '.($indemnite->employe?->postnom ?? '').' '.($indemnite->employe?->prenom ?? '')) ?: '-' }}</td></tr>
        <tr><td>Matricule</td><td>{{ preg_replace('/^(?=(?:DF|DT))/i', 'STG-', (string)($indemnite->employe?->matricule ?? '-')) }}</td></tr>
        <tr><td>Période concernée</td><td>{{ str_pad((string)$indemnite->mois,2,'0',STR_PAD_LEFT) }}/{{ $indemnite->annee }}</td></tr>
    </tbody></table>

    <div class="amount">Montant de l'indemnité : {{ number_format((float)$indemnite->montant,2,',',' ') }} {{ $indemnite->monnaie }}</div>

    <h2>PAIEMENT</h2>
    <table class="details"><tbody>
        <tr><td>Statut</td><td>{{ $indemnite->statut }}</td></tr>
        <tr><td>Date de paiement</td><td>{{ $indemnite->date_paiement?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><td>Mode de paiement</td><td>{{ $indemnite->mode_paiement ?? '-' }}</td></tr>
        <tr><td>Référence</td><td>{{ $indemnite->reference_paiement ?? '-' }}</td></tr>
        <tr><td>Observation</td><td>{{ $indemnite->observation ?? '-' }}</td></tr>
    </tbody></table>

    <table class="signatures"><tr>
        <td>Nom du stagiaire
            <div class="signature-space"></div>
            <div class="sign-line">{{ trim(($indemnite->employe?->nom ?? '').' '.($indemnite->employe?->postnom ?? '').' '.($indemnite->employe?->prenom ?? '')) ?: '____________________' }}</div>
        </td>
        <td>Cachet de l'entreprise
            <div class="signature-space">
                @if($entreprise->cachet && is_file(public_path('storage/'.$entreprise->cachet)))<img class="signature-image" src="{{ public_path('storage/'.$entreprise->cachet) }}" alt="Cachet de l'entreprise">@endif
            </div>
        </td>
        <td>Signature du gérant
            <div class="signature-space">
                @if($gerant?->signature && is_file(public_path('storage/'.$gerant->signature)))<img class="signature-image" src="{{ public_path('storage/'.$gerant->signature) }}" alt="Signature du gérant">@endif
            </div>
            {{ $gerant ? trim($gerant->nom.' '.$gerant->prenom) : '____________________' }}
        </td>
    </tr></table>

    <div class="footer">Document RH - Généré le {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
