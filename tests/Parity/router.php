<?php

/*
| Routeur du serveur intégré de PHP pour les tests de parité (php -S 127.0.0.1:8147 -t public tests/Parity/router.php).
| Sert d'abord les fichiers existants de public/ (assets, storage), sinon passe la requête à Laravel.
*/
$root = dirname(__DIR__, 2).'/public';
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($path !== '/' && is_file($root.$path)) {
    return false;
}
$_SERVER['SCRIPT_FILENAME'] = $root.'/index.php';
chdir($root);
require $root.'/index.php';
