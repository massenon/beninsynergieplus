<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><title>Attestation de don {{ $certificate->number }}</title>
<style>body{font-family:'DejaVu Sans',sans-serif;font-size:12px;color:#17132b;line-height:1.5}h1{font-size:22px;margin:0 0 6px}.box{border:2px solid #17132b;padding:10px;margin:14px 0;font-weight:bold}table{width:100%;border-collapse:collapse;margin:10px 0}td{padding:5px 6px;border-bottom:1px solid #ddd;vertical-align:top}td:first-child{width:36%;color:#55506b}.small{font-size:10px;color:#55506b}.sign{margin-top:40px}</style></head><body>
<h1>Attestation de don</h1>
<p class="small">Bénin Synergies PLUS (BESYP), Abomey-Calavi, quartier Djadjo, Bénin, contact@beninsynergieplus.org</p>
<div class="box">Ce document n’est pas un reçu fiscal et n’ouvre pas droit à une réduction d’impôt.</div>
<table>
<tr><td>Numéro d’attestation</td><td>{{ $certificate->number }}</td></tr>
<tr><td>Date d’émission</td><td>{{ $certificate->issued_at->translatedFormat('j F Y') }}</td></tr>
<tr><td>Association</td><td>Bénin Synergies PLUS (BESYP) — enregistrement : {{ $legalForm }} — représentant légal : {{ $representative }}</td></tr>
<tr><td>Donateur</td><td>{{ $donation->first_name }} {{ $donation->last_name }} ({{ $donation->email }})</td></tr>
<tr><td>Référence du don</td><td>{{ $donation->reference }}</td></tr>
<tr><td>Date de réception</td><td>{{ ($donation->confirmed_at ?? $donation->created_at)->translatedFormat('j F Y') }}</td></tr>
<tr><td>Montant</td><td><strong>{{ $donation->formattedAmount() }}</strong> — {{ $words }}</td></tr>
<tr><td>Mode de réception</td><td>{{ $donation->payment_method?->label() }}@if ($donation->external_reference) — transaction {{ $donation->external_reference }}@endif</td></tr>
<tr><td>Destination</td><td>{{ $donation->fund?->name ?? 'Don libre' }}</td></tr>
</table>
<p>BESYP remercie le donateur et atteste avoir reçu la somme ci-dessus.</p>
<div class="sign"><p>Signataire : {{ $signatory }}</p><p class="small">Signature numérique par image : à ajouter après validation du modèle.</p></div>
<p class="small">Vie privée : vos données sont traitées selon la politique de confidentialité de BESYP ; droits d’accès et d’effacement : contact@beninsynergieplus.org.</p>
<p class="small">Document généré le {{ now()->translatedFormat('j F Y') }} ; vérifiable à l’adresse {{ $verifyUrl }} (code {{ $certificate->verification_code }}).</p>
</body></html>
