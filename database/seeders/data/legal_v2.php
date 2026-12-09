<?php

/*
| Version 2 (BROUILLON, jamais publiée par le seeder) des textes légaux pour les formulaires enregistrés en base (phase 6, plan 6.6).
| À relire et valider par BESYP ou son juriste (Q-14) avant publication. Les passages <mark> sont des points à trancher.
| Rédigée d'après les décisions D-05, D-06, D-08 (conservation illimitée par défaut : risque légal consigné) et ADR-46.
*/
return [
    'privacy' => <<<'HTML'
<p><em>Projet de mise à jour, à valider avant publication.</em></p>
<h2>1. Qui est responsable de vos données ?</h2>
<p>Le responsable du traitement est l’association Bénin Synergies PLUS – BESYP (Abomey-Calavi, quartier Djadjo, Bénin). Contact : <a href="mailto:contact@beninsynergieplus.org">contact@beninsynergieplus.org</a>.</p>
<h2>2. Quelles données collectons-nous ?</h2>
<p>Ce site n’utilise ni publicité ni outil de statistiques tiers sans votre accord. Nous recevons des données que vous nous envoyez vous-même, par des formulaires dont le contenu est <strong>enregistré dans notre base de données, de façon chiffrée</strong> :</p>
<ul>
<li><strong>Contact :</strong> nom, adresse e-mail, téléphone (facultatif), motif et message.</li>
<li><strong>Adhésion :</strong> prénom, nom, e-mail, téléphone, profession, adresse, ville, centres d’intérêt, compétences, motivations, expérience. Si vous le demandez, un compte membre est créé (e-mail vérifié par lien, mot de passe que vous choisissez).</li>
<li><strong>Don :</strong> prénom, nom, e-mail, mode de paiement choisi, montant en francs CFA, destination et manière dont vous nous avez connus. Le site ne demande ni ne conserve aucune donnée bancaire ; aucun paiement n’est prélevé par le site.</li>
<li><strong>Lettre d’information :</strong> adresse e-mail, enregistrée comme « en attente » jusqu’à votre confirmation par le lien reçu.</li>
<li><strong>Données techniques :</strong> pour limiter les abus, une empreinte tronquée et salée de votre adresse IP (et non l’IP elle-même) est conservée avec votre envoi ; l’hébergeur peut en outre journaliser l’IP, la date et la page demandée.</li>
</ul>
<p>Nous ne vendons ni ne louons vos données.</p>
<h2>3. Pourquoi et sur quelle base ?</h2>
<p>Répondre à vos demandes, traiter une adhésion ou un don, tenir la comptabilité des dons, et, si vous y consentez, vous envoyer des informations. Bases : votre consentement (case à cocher non précochée, version de la politique et date enregistrées), la mission de l’association et l’intérêt légitime de sécuriser le site. Vous pouvez retirer votre consentement à tout moment ; la lettre d’information se quitte par le lien présent dans chaque message.</p>
<p>Les informations relatives à l’orientation sexuelle, à l’identité de genre ou à la santé sont sensibles. Ne nous les communiquez que si vous le souhaitez ; elles ne sont jamais publiées.</p>
<h2>4. Qui peut voir vos données ?</h2>
<ul>
<li>L’équipe de BESYP habilitée, selon son rôle ; les données personnelles sont masquées pour les rôles qui n’en ont pas besoin.</li>
<li>L’hébergeur du site (TrueHost) et le service d’envoi d’e-mails, qui n’agissent que sur instruction.</li>
<li>Des partenaires d’accompagnement, uniquement avec votre accord, et les autorités si la loi l’exige.</li>
<li>Si une passerelle de paiement est activée un jour (KKiaPay, FedaPay, PayPal), le prestataire reçoit les informations nécessaires au paiement ; cette politique sera alors mise à jour.</li>
</ul>
<h2>5. Combien de temps ?</h2>
<p><mark>[À valider par BESYP et son juriste : durées de conservation. Décision actuelle du client : conservation sans limite fixée, jusqu’à votre demande de suppression ; ce choix présente un risque au regard de la loi béninoise sur la protection des données.]</mark> Quelle que soit la durée, vous pouvez demander l’effacement de vos données à tout moment ; les écritures comptables de dons peuvent être conservées sous forme dépersonnalisée pour respecter les obligations comptables.</p>
<h2>6. Vos droits</h2>
<p>Accès, rectification, effacement, opposition, limitation, portabilité : écrivez à <a href="mailto:contact@beninsynergieplus.org">contact@beninsynergieplus.org</a>. Nous répondons dans un délai d’un mois au plus. Vous pouvez saisir l’autorité de protection des données personnelles (APDP au Bénin ; autorité de votre pays pour les résidents européens).</p>
<h2>7. Sécurité</h2>
<p>Échanges protégés par HTTPS ; champs personnels chiffrés en base ; formulaires protégés contre les envois automatiques sans service tiers (champ leurre invisible, délai minimal, limitation du nombre d’envois). Aucun système n’est infaillible : signalez-nous tout problème.</p>
<h2>8. Mineurs</h2>
<p>Le site s’adresse aux personnes de 18 ans et plus. <mark>[À valider : âge minimal pour adhérer ou donner.]</mark></p>
<h2>9. Autres services</h2>
<p>Le forum GANXÔ (<a href="https://forum.ganho.app" rel="noopener">forum.ganho.app</a>) et l’application d’alerte (<a href="https://ganho.app" rel="noopener">ganho.app</a>) ont leur propre politique de confidentialité.</p>
<h2>10. Modifications</h2>
<p>Cette politique peut évoluer ; la date de mise à jour figure en haut de la page.</p>
HTML,
    'cookies' => <<<'HTML'
<p><em>Projet de mise à jour, à valider avant publication.</em></p>
<h2>Qu’est-ce qu’un cookie ?</h2>
<p>Un cookie est un petit fichier enregistré sur votre appareil lorsque vous visitez un site. Il peut servir à mémoriser vos choix, mesurer l’audience ou personnaliser la publicité.</p>
<h2>Ce que ce site utilise</h2>
<p>Le site public n’utilise <strong>aucun cookie</strong>, aucun traceur tiers et aucune publicité. Les formulaires (contact, adhésion, don, lettre d’information) n’utilisent ni cookie de session ni jeton CSRF : ils sont protégés par un jeton signé contenu dans la page elle-même. Seul un choix de votre navigateur est mémorisé :</p>
<table class="ck-table"> <thead><tr><th>Nom</th><th>Finalité</th><th>Type</th><th>Durée</th></tr></thead> <tbody>
<tr><td><code>besyp-cookies</code></td><td>Mémoriser votre choix dans le bandeau de cookies</td><td>Stockage local du navigateur (strictement nécessaire)</td><td>12 mois</td></tr>
</tbody> </table>
<p>Si vous vous connectez (compte membre ou administration), un cookie de session strictement nécessaire est déposé pour la durée de votre connexion ; il ne sert qu’à vous reconnaître et à sécuriser votre compte.</p>
<h2>Mesure d’audience</h2>
<p>Si un outil de mesure d’audience respectueux de la vie privée est activé un jour, il ne sera chargé qu’après votre acceptation dans le bandeau, et cette page sera mise à jour. <mark>[À valider : outil retenu.]</mark></p>
<h2>Contenus de tiers</h2>
<p>Les liens vers le forum GANXÔ, l’application d’alerte et les réseaux sociaux mènent vers d’autres sites, qui peuvent déposer leurs propres cookies selon leur politique.</p>
<h2>Gérer votre choix</h2>
<p>Vous pouvez à tout moment modifier votre choix :</p>
<p><button type="button" class="btn btn-leaf" data-cookie-settings>Gérer mes cookies</button></p>
<h2>Contact</h2>
<p>Une question : <a href="mailto:contact@beninsynergieplus.org">contact@beninsynergieplus.org</a>. Voir aussi la <a href="politique-de-confidentialite.html">politique de confidentialité</a>.</p>
HTML,
];
