<?php
/**
 * duels.php — GREFFE : feuilles de marque des duels individuels, modèle Résult'Arc (PDF, une feuille par archer).
 *
 *   ?Event[]=CODE…            les épreuves (défaut : toutes celles dont les duels sont créés dans IANSEO)
 *   &remplies=1               remplies des flèches saisies : seulement les épreuves terminées, ScoreKeeper activé
 *   ?vierges=<n>              à la place, n feuilles sans nom (100 au plus)
 *     &mode=sets|cumul        en sets, ou au cumul
 *     &phase=32|16|8|4|2      première phase
 *   &logos=0                  sans logos
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Phases.inc.php';
require_once __DIR__ . '/lib/scorecards.php';
require_once __DIR__ . '/lib/finalcards.php';
require_once __DIR__ . '/lib/participants.php';
require_once __DIR__ . '/lib/marque.php';
require_once __DIR__ . '/lib/duels.php';
checkFullACL(AclIndividuals, '', AclReadOnly);   // comme l'impression des feuilles de match d'IANSEO

$blank  = min(100, max(0, intval($_GET['vierges'] ?? 0)));
$filled = !$blank && !empty($_GET['remplies']);
$opt    = ['logos' => ($_GET['logos'] ?? '1') !== '0', 'clubs' => []];
$events = [];
if (!eng_fm_format($ENG_TOUR)['butts']) eng_fm_stop('Ces feuilles de duel sont prévues pour la salle et le TAE.');
if ($filled && !eng_sc_available()) eng_fm_stop('Ianseo ScoreKeeper n\'est pas activé sur la compétition.');
if (!$blank) {
    $codes  = isset($_GET['Event']) ? array_filter(array_map('strval', array_filter((array) $_GET['Event'], 'is_scalar')), 'strlen') : null;
    $events = eng_du_events($ENG_TOUR, $codes);
    if ($filled) $events = array_intersect_key($events, array_filter(eng_fc_summary(false)['events'], 'eng_du_ready'));
    if (!$events) {
        eng_fm_stop($filled ? 'Aucune des épreuves choisies n\'est terminée avec des flèches saisies.'
            : 'Aucun archer dans les duels pour ce choix : créez les duels dans IANSEO après la qualification, ou sortez des feuilles vierges.');
    }
    if ($opt['logos']) {
        $clubs = [];
        foreach ($events as $ev) $clubs = array_merge($clubs, array_filter(array_column($ev['rows'], 'CoCode')));
        $opt['clubs'] = eng_part_logos($ENG_TOUR, $clubs);
    }
}

@set_time_limit(300);
$pdf = eng_fm_new_pdf();
if ($blank) {
    $first = intval($_GET['phase'] ?? 8);
    if (!in_array($first, [32, 16, 8, 4, 2], true)) $first = 8;
    for ($i = 0; $i < $blank; $i++) eng_du_draw_blank($pdf, $first, ($_GET['mode'] ?? '') !== 'cumul', $opt);
}
foreach ($events as $ev) eng_du_draw_event($pdf, $ev, $opt, $filled);
$pdf->Output('duels' . ($blank ? '_vierges' : ($filled ? '_remplis' : '')) . (count($events) === 1 ? '_' . eng_sc_ascii(key($events)) : '') . '.pdf', 'I');
