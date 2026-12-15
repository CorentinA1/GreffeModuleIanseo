<?php
/**
 * feuilles-finales-pdf.php — GREFFE : feuilles de marque complétées des phases finales, une page par match.
 *
 *   ?team=0|1          individuel ou équipes ;
 *   ?phase=N | 1,0     la phase (0 = finale, 1 = petite finale, 2 = demi-finales…), « 1,0 » : les deux finales ;
 *   ?Event[]=CODE…     les épreuves (seules celles dont la phase est terminée sont imprimées) ;
 *   ?ScoreFlags=1      drapeaux / logos des clubs ;  ?TeamComponents=1  archers de chaque équipe.
 *
 * La feuille est celle d'IANSEO (Final/Individual/PDFScoreMatch.php ou Final/Team/PDFScoreMatch.php, « Feuilles
 * remplies »), appelée telle quelle : même dessin, mêmes droits (lecture des phases finales). Lecture seule.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/scorecards.php';
require_once __DIR__ . '/lib/finalcards.php';
require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Phases.inc.php';

$fcTeam = !empty($_GET['team']);
if (!eng_sc_available() || !eng_fc_allowed($fcTeam)) {
    http_response_code(403);
    exit('Feuilles de marque : ScoreKeeper n\'est pas activé sur la compétition, ou la lecture des phases finales n\'est pas permise.');
}
$fcSummary = eng_fc_summary($fcTeam);
$fcAll    = ($_GET['phase'] ?? '') === 'all';
$fcPhases = eng_fc_parse_phases($_GET['phase'] ?? '', array_keys($fcSummary['phases']));
if (!$fcPhases) exit('Feuilles de marque : phase inconnue.');
$fcEvents  = eng_fc_printable($fcSummary['events'], (array) ($_GET['Event'] ?? []), $fcPhases);
if (!$fcEvents) exit('Feuilles de marque : aucune des épreuves choisies n\'a cette phase terminée avec des flèches saisies.');

// Nom du fichier : « Feuilles-finales-CODE-Ind-SHCL-1-2.pdf ».
$fcName = 'Feuilles-finales-' . (eng_sc_ascii($_SESSION['TourCode'] ?? '') ?: 'competition') . '-' . ($fcTeam ? 'Equipes' : 'Ind')
    . '-' . (count($fcEvents) === 1 ? eng_sc_ascii($fcEvents[0]) : count($fcEvents) . '-epreuves')
    . '-' . eng_sc_ascii($fcAll ? 'toutes-phases' : ($fcPhases === [1, 0] ? 'finales' : ($fcSummary['phases'][$fcPhases[0]] ?? $fcPhases[0]))) . '.pdf';

// Requête de l'impression d'IANSEO : rien d'autre que les épreuves, la phase et les options de la page.
$fcFlags = !empty($_GET['ScoreFlags']);
$fcComponents = !empty($_GET['TeamComponents']);
$_GET = $_REQUEST = [];
$_GET['Event'] = $_REQUEST['Event'] = $fcEvents;
$_GET['Phase'] = $_REQUEST['Phase'] = $fcPhases;
$_GET['ScoreFilled'] = $_REQUEST['ScoreFilled'] = 1;
if ($fcFlags) $_GET['ScoreFlags'] = $_REQUEST['ScoreFlags'] = 1;
if ($fcTeam && $fcComponents) $_GET['TeamComponents'] = $_REQUEST['TeamComponents'] = 1;

@set_time_limit(300);
ob_start();
require $CFG->DOCUMENT_PATH . ($fcTeam ? 'Final/Team/PDFScoreMatch.php' : 'Final/Individual/PDFScoreMatch.php');
// IANSEO nomme le fichier « doc.pdf » : le nom remplace le sien (rien n'est encore parti, tout est en tampon).
if (!headers_sent()) header('Content-Disposition: inline; filename="' . $fcName . '"');
ob_end_flush();
