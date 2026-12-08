<?php
##############################################################
# Attention, le répertoire doit avoir le droit d'écriture
# pour pouvoir écrire le token.json
##############################################################
require 'vendor/autoload.php';

$redirectUri = 'https://jdr-delain.net/adsense/test/test.php';


$client = new Google\Client();
$client->setAuthConfig(__DIR__ . '/credentials.json');
$client->setRedirectUri($redirectUri);
$client->addScope(Google\Service\Adsense::ADSENSE_READONLY);
$client->setAccessType('offline');
$client->setPrompt('consent');

if (!isset($_GET['code'])) {
    header('Location: ' . filter_var($client->createAuthUrl(), FILTER_SANITIZE_URL));
    exit;
} else {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    // Vérification si Google renvoie une erreur
    if (isset($token['error'])) {
        die('Erreur OAuth : ' . htmlspecialchars($token['error_description'] ?? $token['error']));
    }

    // Écriture du fichier avec vérification des droits
    $saved = file_put_contents(__DIR__ . '/token.json', json_encode($token, JSON_PRETTY_PRINT));

    if ($saved === false) {
        die('Erreur : impossible d\'écrire token.json (vérifiez les droits chmod du dossier).');
    }

    echo "Succès ! Le fichier token.json a bien été généré.";
}

