<?php
/**
 * marque.php — GREFFE : feuilles de marque à remplir à la main (PDF, A4 paysage, un archer par feuille).
 *
 *   ?depart=<n>      un départ (défaut : tous)
 *   &cibles=5 | 3-8  une cible ou une plage de cibles (défaut : toutes)
 *   &vierges=<n>     à la place, n feuilles sans nom (100 au plus)
 *   &qr=1            QR code ScoreKeeper sous chaque distance (si ScoreKeeper NG est réglé)
 *   &logos=0         sans logos
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
checkFullACL(AclQualification, '', AclReadOnly);   // comme l'impression des feuilles de marque d'IANSEO
require_once __DIR__ . '/lib/participants.php';
require_once __DIR__ . '/lib/scorecards.php';
require_once __DIR__ . '/lib/marque.php';

$tour   = eng_tournament();
$depart = (string) ($_GET['depart'] ?? '');
$scope  = ctype_digit($depart) && (int) $depart >= 1 && (int) $depart <= $tour->Sessions ? (int) $depart : 0;
$cibles = trim((string) ($_GET['cibles'] ?? ''));
$range  = eng_fm_targets($cibles);
$blank  = min(100, max(0, intval($_GET['vierges'] ?? 0)));
$format = eng_fm_format($ENG_TOUR);

$error = '';
$archers = [];
if (!$format['butts']) {
    $error = 'Cette feuille de marque est prévue pour la salle et le TAE, pas pour le parcours ni le Beursault.';
} elseif ($blank) {
    $archers = array_fill(0, $blank, eng_fm_blank($scope, $format));
    // Volées et flèches : celles du premier départ si aucun n'est choisi.
    if (!$scope && $format['sessions']) $format['sessions'][0] = ['name' => '', 'start' => ''] + reset($format['sessions']);
} elseif ($cibles !== '' && !$range) {
    $error = 'Cibles non comprises : écrivez « 5 » ou « 3-8 ».';
} elseif (!($archers = eng_fm_archers($ENG_TOUR, $scope, $range, $format))) {
    $error = 'Aucun archer placé sur une cible pour ce choix.';
}
if ($error !== '') eng_fm_stop($error);

$qr = !empty($_GET['qr']) && eng_scorekeeper_on() && getModuleParameter('ISK-NG', 'ServerUrl', '') !== '';
if ($qr) require_once $CFG->DOCUMENT_PATH . 'Api/ISK-NG/DrawQRCode.php';

@set_time_limit(300);
$pdf = eng_fm_new_pdf();
$opt = ['logos' => ($_GET['logos'] ?? '1') !== '0', 'qr' => $qr, 'clubs' => []];
if ($opt['logos']) $opt['clubs'] = eng_part_logos($ENG_TOUR, array_column($archers, 'club_code'));
foreach ($archers as $a) eng_fm_draw($pdf, $a, $format, $opt);

$pdf->Output('feuilles-de-marque' . ($blank ? '_vierges' : '') . ($scope ? '_depart-' . $scope : '') . '.pdf', 'I');
