<?php
/**
 * feuilles-finales-zip.php — GREFFE : archive ZIP des feuilles de marque des phases finales, un PDF par épreuve ou
 * un PDF par épreuve et par phase (phases terminées seulement).
 *
 * Construite par étapes, comme l'archive de la qualification (même dossier temporaire, même téléchargement) :
 *   POST do=start  team, Event[], Mode (event|phase), ScoreFlags, TeamComponents → identifiant, nombre de fichiers ;
 *   POST do=step   job=…  → UN fichier : la feuille d'IANSEO (Final/…/PDFScoreMatch.php) ne se charge qu'une fois
 *                            par requête (elle déclare ses fonctions) ;
 *   POST do=finish job=…  → archive rangée, adresse de téléchargement (feuilles-zip.php?dl=…).
 * Les POST portent le jeton anti-CSRF de la session. Lecture seule en base.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/scorecards.php';
require_once __DIR__ . '/lib/finalcards.php';
require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Phases.inc.php';

/** Réponse JSON et fin (en-têtes posés par la feuille d'IANSEO retirés). */
function eng_fc_json(array $data)
{
    while (ob_get_level()) ob_end_clean();
    if (!headers_sent()) {
        header_remove();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($data);
    exit;
}

if (!eng_sc_available()) eng_fc_json(['error' => 1, 'msg' => 'ScoreKeeper n\'est pas activé sur la compétition, ou la lecture des qualifications n\'est pas permise.']);
eng_check_token();
$fcDo = (string) ($_POST['do'] ?? '');

if ($fcDo === 'start') {
    $fcTeam = !empty($_POST['team']);
    if (!eng_fc_allowed($fcTeam)) eng_fc_json(['error' => 1, 'msg' => 'Lecture des phases finales non permise.']);
    if (!class_exists('ZipArchive')) eng_fc_json(['error' => 1, 'msg' => 'L\'extension « zip » de PHP manque sur ce serveur.']);
    $fcMode  = ($_POST['Mode'] ?? '') === 'event' ? 'event' : 'phase';
    $fcFiles = eng_fc_zip_files(eng_fc_summary($fcTeam)['events'], (array) ($_POST['Event'] ?? []), $fcMode);
    if (!$fcFiles) eng_fc_json(['error' => 1, 'msg' => 'Aucune phase terminée avec des flèches saisies pour les épreuves cochées.']);
    $fcZip = 'Feuilles-finales-' . (eng_sc_ascii($_SESSION['TourCode'] ?? '') ?: 'competition') . '-' . ($fcTeam ? 'Equipes' : 'Ind')
        . '-' . ($fcMode === 'event' ? 'epreuves' : 'phases') . '.zip';
    $fcJob = eng_sc_job_create(['team' => $fcTeam ? 1 : 0, 'flags' => !empty($_POST['ScoreFlags']),
        'components' => !empty($_POST['TeamComponents']), 'names' => array_keys($fcFiles), 'zip' => $fcZip], $fcFiles);
    if ($fcJob === '') eng_fc_json(['error' => 1, 'msg' => 'Impossible d\'écrire dans le répertoire temporaire du serveur.']);
    eng_fc_json(['error' => 0, 'job' => $fcJob, 'done' => 0, 'total' => count($fcFiles)]);
}

$fcJob  = (string) ($_POST['job'] ?? '');
$fcData = eng_sc_job_load($fcJob);
if (!$fcData || !isset($fcData['team'])) eng_fc_json(['error' => 1, 'msg' => 'Archive introuvable : relancez-la.']);
session_write_close();   // plus rien n'écrit dans la session : ne pas bloquer les autres pages du navigateur
@set_time_limit(300);
$fcTotal = count($fcData['names']);

if ($fcDo === 'step') {
    if ($fcData['next'] >= $fcTotal) eng_fc_json(['error' => 0, 'done' => $fcTotal, 'total' => $fcTotal]);
    $fcFiles = eng_sc_job_files($fcJob);
    $fcName  = $fcData['names'][$fcData['next']];
    $fcFile  = $fcFiles[$fcName] ?? null;
    if (!$fcFile) eng_fc_json(['error' => 1, 'msg' => 'Archive introuvable : relancez-la.']);
    if (!eng_fc_allowed((bool) $fcData['team'])) eng_fc_json(['error' => 1, 'msg' => 'Lecture des phases finales non permise.']);

    // Requête de l'impression d'IANSEO : une épreuve, ses phases, feuilles remplies.
    $_GET = $_REQUEST = ['Event' => [$fcFile['event']], 'Phase' => $fcFile['phases'], 'ScoreFilled' => 1];
    if ($fcData['flags']) $_GET['ScoreFlags'] = $_REQUEST['ScoreFlags'] = 1;
    if ($fcData['team'] && $fcData['components']) $_GET['TeamComponents'] = $_REQUEST['TeamComponents'] = 1;
    // Chargée ici, hors de toute fonction : son code lit ses propres variables globales.
    ob_start();
    require $CFG->DOCUMENT_PATH . ($fcData['team'] ? 'Final/Team/PDFScoreMatch.php' : 'Final/Individual/PDFScoreMatch.php');
    $fcPdf = (string) ob_get_clean();
    if (strncmp($fcPdf, '%PDF', 4) !== 0) eng_fc_json(['error' => 1, 'msg' => 'Feuille non produite pour ' . $fcName . '.']);
    $fcDir = eng_sc_job_dir($fcJob) . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR;
    if (@file_put_contents($fcDir . $fcName . '.pdf', $fcPdf) === false) {
        eng_fc_json(['error' => 1, 'msg' => 'Impossible d\'écrire dans le répertoire temporaire du serveur.']);
    }
    $fcData['next']++;
    if (!eng_sc_job_save($fcJob, $fcData)) eng_fc_json(['error' => 1, 'msg' => 'Impossible d\'écrire dans le répertoire temporaire du serveur.']);
    eng_fc_json(['error' => 0, 'done' => $fcData['next'], 'total' => $fcTotal]);
}

if ($fcDo === 'finish') {
    if ($fcData['next'] < $fcTotal) eng_fc_json(['error' => 1, 'msg' => 'Archive incomplète : relancez-la.']);
    if (eng_sc_job_zip($fcJob) === '') eng_fc_json(['error' => 1, 'msg' => 'Impossible de construire l\'archive.']);
    eng_fc_json(['error' => 0, 'url' => $ENG_ROOT . 'feuilles-zip.php?dl=' . $fcJob]);
}

eng_fc_json(['error' => 1, 'msg' => 'Demande inconnue.']);
