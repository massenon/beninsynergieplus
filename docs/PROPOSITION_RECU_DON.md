# PROPOSITION : reçu / attestation de don (non fiscal)

Statut : **proposition** à valider par un comptable ou un juriste béninois avant toute utilisation. Décision D-07 : BESYP n'émet pas de reçu fiscal ; le client demande un modèle d'**attestation de don non fiscale**.

## 1. Principe
Un document PDF simple, remis au donateur après **réception confirmée** du don (statut `confirmed` dans la gestion des fonds), qui atteste le don **sans** ouvrir droit à une déduction fiscale. Il sert de justificatif de bonne foi, de preuve pour le donateur et de pièce de rapprochement pour l'association.

## 2. Mentions proposées
1. Titre : « Attestation de don » et la mention en gras : **« Ce document n'est pas un reçu fiscal et n'ouvre pas droit à une réduction d'impôt. »**
2. Identité de l'association : Bénin Synergies PLUS (BESYP), forme juridique et numéro d'enregistrement (récépissé de déclaration) [À COMPLÉTER], adresse (Abomey-Calavi, quartier Djadjo), e-mail de contact, représentant légal [À COMPLÉTER].
3. Numéro d'attestation (voir §3), date d'émission, date de réception du don.
4. Donateur : nom (ou « Donateur anonyme » si demandé), e-mail ; adresse facultative. Aucune donnée inutile.
5. Montant en chiffres et en lettres, devise **XOF (franc CFA)**, mode de réception (virement, mobile money, espèces, autre) et référence de transaction si elle existe.
6. Destination : « don libre » ou affectation indiquée par le donateur.
7. Formule : « BESYP remercie le donateur et atteste avoir reçu la somme ci-dessus. »
8. Signature : nom et qualité du signataire [À COMPLÉTER] ; signature numérique par image (pas de cachet inventé).
9. Mention vie privée : renvoi à la politique de confidentialité, droit d'accès/effacement, contact.
10. Pied : « Document généré le … ; vérifiable à l'adresse … avec le code … ».

## 3. Numérotation
Format `ATT-AAAA-NNNNNN` (année + séquence continue sur 6 chiffres), générée en base par un compteur annuel sous verrou transactionnel : **aucun trou ni doublon**. Une attestation émise n'est jamais modifiée : correction = **annulation** (statut `voided`, motif obligatoire, journal) puis nouvelle attestation qui référence l'ancienne. Un code de vérification aléatoire (12 caractères) permet de contrôler l'authenticité sur une page publique sans afficher de donnée personnelle (« Attestation valide, montant, date »).

## 4. Génération PDF
- Bibliothèque : **dompdf** (PHP pur, compatible hébergement mutualisé), vue Blade dédiée, polices Montserrat auto-hébergées.
- Génération à la demande ou lors de la confirmation, stockée hors `public/` ; envoi en pièce jointe par e-mail au donateur (file d'attente), copie téléchargeable depuis l'espace membre (D-05) et depuis la page de gestion des fonds.
- Accessibilité : PDF balisé si possible, texte réel (pas d'image de texte).

## 5. Contrôles de conformité à faire par un professionnel
- Vocabulaire : éviter « reçu fiscal », « déductible », « Cerfa » ; vérifier qu'« attestation » n'induit pas en erreur selon le droit béninois.
- Conservation comptable des pièces (durée légale, distincte de la politique de conservation des données personnelles : décision D-08 = illimitée).
- Dons d'origine étrangère, obligations de déclaration, lutte anti-blanchiment : seuils et mentions éventuelles.
- Statut juridique exact de BESYP (association déclarée, reconnue d'utilité publique ?) : conditionne toute évolution vers un vrai reçu fiscal.
- Mentions obligatoires de l'APDP sur le traitement des données des donateurs.

## 6. Hors périmètre actuel
Aucun code en phase 0. Mise en œuvre avec le module Dons (phase 8), après validation de ce modèle.
