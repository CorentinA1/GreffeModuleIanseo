<?php
/**
 * plan-illustre.php — GREFFE : plan des blasons (PDF, A4 paysage, une page par départ, 18 cibles au plus par page).
 *
 *   ?depart=<n>     le plan d'un départ (défaut : tous les départs ayant au moins un archer placé)
 *
 * Chaque cible du départ est une butte carrée, à l'échelle (130 cm), avec les blasons à y poser, dessinés
 * d'après la table Targets d'IANSEO : un grand blason pour 4 archers (122, 80), un par colonne pour un 60,
 * un par archer pour un 40 ou un trispot. Disposition du plan de cible visuel (Modules/DragDropTarget) :
 * colonne A/C à gauche, B/D à droite. Cible sans archer : la butte seule. Pas de nom d'archer.
 * En-tête et pied de page des PDF d'IANSEO.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/faces.php';
require_once $CFG->DOCUMENT_PATH . 'Common/pdf/ResultPDF.inc.php';
require_once $CFG->DOCUMENT_PATH . 'Common/Fun_FormatText.inc.php';

$tour   = eng_tournament();
$depart = (string) ($_GET['depart'] ?? '');
$scope  = ctype_digit($depart) && (int) $depart >= 1 && (int) $depart <= $tour->Sessions ? (int) $depart : 0;
[$sessions, $types] = eng_plan_load($ENG_TOUR, $scope);

$pdf = new ResultPDF('Plan des blasons', false);
$breakMargin = $pdf->getBreakMargin();   // pied de page IANSEO : lu avant de couper le saut de page automatique
$pdf->SetAutoPageBreak(false);
$firstPage = true;
foreach ($sessions as $order => $ses) {
    if (!$firstPage) $pdf->AddPage();
    $firstPage = false;
    eng_plan_page($pdf, $order, $ses, $types, $breakMargin);
}

$pdf->Output('plan-blasons' . ($scope ? '_depart-' . $scope : '') . '.pdf', 'I');
