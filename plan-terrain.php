<?php
/**
 * plan-terrain.php — GREFFE : plan de terrain (PDF, A4 paysage, une page par départ), pensé pour le TAE.
 *
 *   ?depart=<n>     le plan d'un départ (défaut : tous les départs ayant au moins un archer placé)
 *   ?simple=1       version simplifiée : cibles consécutives semblables regroupées en bandes, une page par départ
 *
 * Vue de dessus : le pas de tir en bas, chaque cible tracée à sa distance (graduations tous les 10 m), avec ses
 * blasons ; cibles réparties régulièrement sur la largeur ; cible sans archer grisée, à la distance de la précédente ; ligne
 * d'attente ; nombre de buttes par distance. En-tête et pied de page des PDF d'IANSEO.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/faces.php';
require_once $CFG->DOCUMENT_PATH . 'Common/pdf/ResultPDF.inc.php';
require_once $CFG->DOCUMENT_PATH . 'Common/Fun_FormatText.inc.php';

$tour   = eng_tournament();
$depart = (string) ($_GET['depart'] ?? '');
$scope  = ctype_digit($depart) && (int) $depart >= 1 && (int) $depart <= $tour->Sessions ? (int) $depart : 0;
$simple = !empty($_GET['simple']);
[$sessions, $types] = eng_plan_load($ENG_TOUR, $scope);

$pdf = new ResultPDF('Plan de terrain', false);
$breakMargin = $pdf->getBreakMargin();   // pied de page IANSEO : lu avant de couper le saut de page automatique
$pdf->SetAutoPageBreak(false);
$firstPage = true;
foreach ($sessions as $order => $ses) {
    if (!$firstPage) $pdf->AddPage();
    $firstPage = false;
    eng_terrain_page($pdf, $order, $ses, $types, $breakMargin, $simple);
}

$pdf->Output('plan-terrain' . ($scope ? '_depart-' . $scope : '') . ($simple ? '_simplifie' : '') . '.pdf', 'I');
