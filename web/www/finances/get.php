<?php

set_include_path('/home/delain/delain/web/www/includes');
include_once('/home/delain/delain/web/www/includes/delain_header.php');
###################################################
# Le fichier auth.php doit être lancé au moins
# une fois depuis un navigateur
# pour générer le fichier token.json
###################################################
require 'vendor/autoload.php';

$client = new Google\Client();
$client->setAuthConfig('/home/delain/delain/web/www/finances/credentials.json');
$client->addScope(Google\Service\Adsense::ADSENSE_READONLY);

// Chargement et renouvellement automatique du jeton
$accessToken = json_decode(file_get_contents('/home/delain/delain/web/www/finances/token.json'), true);
$client->setAccessToken($accessToken);

if ($client->isAccessTokenExpired()) {
    $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
    file_put_contents('/home/delain/delain/web/www/finances/token.json', json_encode($client->getAccessToken()));
}

$service = new Google\Service\Adsense($client);

// 1. Récupérer l'identifiant de votre compte (format : accounts/pub-XXXXXXXXXXXXXXXX)
$accounts = $service->accounts->listAccounts();
$accountName = $accounts->getAccounts()[0]->getName();

// 2. Générer le rapport des gains (ex: du 1er au 31 du mois en cours)
$params = [
    'dateRange' => 'CUSTOM',
    'startDate.year' => (int)date('Y'),
    'startDate.month' => (int)date('m'),
    'startDate.day' => 1,
    'endDate.year' => (int)date('Y'),
    'endDate.month' => (int)date('m'),
    'endDate.day' => (int)date('t'),
    'metrics' => ['ESTIMATED_EARNINGS', 'CLICKS', 'PAGE_VIEWS']
];

$report = $service->accounts_reports->generate($accountName, $params);

// Affichage des totaux
$totals = $report->getTotals()->getCells();
$gainsMoisEnCours = $totals[0]->getValue();

$finances = new finances;
// on cherche s'il y a déjà un truc pour la date en cours
$PubDuJour = $finances->effacePubDuJour();

$finances->fin_date = date('d/m/Y');
$finances->fin_montant = $gainsMoisEnCours;
$finances->fin_desc = 'Publicité';
$finances->stocke(true);

//
// on regarde si on est le dernier jour du mois
//

if (date('j') === date('t')) {
    echo "C'est le dernier jour du mois !";
    $workMonth = date('m');
    $workYear  = date('Y');
    $rappel = $finances->getTotalByDate(workMonth,workYear);
    // coût serveur
    unset($finances);
    $finances = new finances;
    $finances->fin_date = date('d/m/Y', strtotime('+1 day'));
    $finances->fin_montant = -35;
    $finances->desc = 'Coût serveur';
    $finances->stocke(true);
    // rappel mois passé
     unset($finances);
    $finances = new finances;
    $finances->fin_date = date('d/m/Y', strtotime('+1 day'));
    $finances->fin_montant = $rappel;
    $finances->desc = 'Report ' . date('M Y');
    $finances->stocke(true);

}

echo "ok - $gainsMoisEnCours";
