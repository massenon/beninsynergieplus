{{-- Base de données saturée (connexions de l'hébergeur épuisées) : page autonome, SANS base, SANS en-tête ni pied de page dynamiques. --}}
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Site très sollicité | BESYP</title>
<meta name="robots" content="noindex,follow">
<meta name="theme-color" content="#0B0B14">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
@vite(['resources/css/public-refonte.css'])
</head>
<body class="min-h-screen" data-zone="public">
<main id="contenu">
<section class="pghero on-dark"><div class="container"><h1>Le site est très sollicité</h1>
<p class="lead">Erreur 503</p></div><span class="rainbow-end" aria-hidden="true"></span><span class="wave-end" aria-hidden="true"></span></section>
<section class="band band-white nowt nowb pad-sm"><div class="container center">
<p class="err-text">Beaucoup de personnes consultent le site en ce moment. Rien n’est perdu : patientez quelques secondes puis actualisez la page.</p>
<p class="err-cta"><a class="btn btn-leaf" href="{{ url()->current() }}">Actualiser la page</a></p>
</div></section>
</main>
</body>
</html>
