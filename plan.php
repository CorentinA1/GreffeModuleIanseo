<?php
/**
 * plan.php — GREFFE : liste par cible : le plan de cible d'IANSEO, blasons en codes courts (PDF).
 *
 *   ?depart=<n>     le plan d'un départ (défaut : tous les départs)
 *
 * Même état qu'IANSEO (Participants › Impressions › Liste par cible « + Type de cible »,
 * Partecipants/PrnSession.php?tf=1), mais le libellé du blason, illisible dans sa colonne étroite,
 * est remplacé par un code tiré du blason physique : « 60 » pour un blason unique de 60 cm,
 * « T40 (CL) » / « T40 (CO) » pour un trispot classique / poulie. Légende en fin de document.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/faces.php';
require_once $CFG->DOCUMENT_PATH . 'Common/pdf/ResultPDF.inc.php';
require_once $CFG->DOCUMENT_PATH . 'Common/Fun_FormatText.inc.php';
require_once $CFG->DOCUMENT_PATH . 'Common/OrisFunctions.php';
require_once $CFG->DOCUMENT_PATH . 'Common/pdf/PdfChunkLoader.php';

$tour   = eng_tournament();
$depart = (string) ($_GET['depart'] ?? '');
$scope  = ctype_digit($depart) && (int) $depart >= 1 && (int) $depart <= $tour->Sessions ? (int) $depart : 0;

// Paramètres lus par la requête et l'état IANSEO : un départ ou tous, colonne des blasons.
unset($_REQUEST['Session'], $_REQUEST['Empty'], $_REQUEST['Filled'], $_REQUEST['EnCodes']);
if ($scope) $_REQUEST['Session'] = $scope;
$_REQUEST['tf'] = 1;

// Blason de chaque place (départ, cible, lettre) : la requête de l'état ne donne que le libellé.
$faces = [];
$rs = safe_r_sql("SELECT QuSession, QuTarget, QuLetter, TfName, TfT1, TfW1, TRIM(EnDivision) AS EnDiv
    FROM Qualifications
    INNER JOIN Entries ON EnId = QuId AND EnTournament = " . StrSafe_DB($ENG_TOUR) . "
    INNER JOIN TargetFaces ON TfTournament = EnTournament AND TfId = EnTargetFace
    WHERE QuSession > 0");
while ($r = safe_fetch($rs)) {
    $faces[$r->QuSession . '|' . intval($r->QuTarget) . '|' . $r->QuLetter] = $r;
}

$PdfData = getStartList();

// Libellés remplacés par les codes ; la légende garde chaque libellé derrière son code. Archers comptés par départ.
$legend = [];
$count = [];
foreach ($PdfData->Data['Items'] as $ev => $rows) {
    foreach ($rows as $i => $row) {
        $f = $faces[$row->Session . '|' . intval(substr($row->TargetNo, 0, -1)) . '|' . substr($row->TargetNo, -1)] ?? null;
        if (!$row->Athlete) continue;
        $count[intval($row->Session)] = ($count[intval($row->Session)] ?? 0) + 1;
        if (!$f) continue;
        $name = get_text($f->TfName, 'Tournament', '', true);
        $code = eng_face_code($f->TfT1, $f->TfW1, $name, $f->EnDiv);
        $PdfData->Data['Items'][$ev][$i]->TfName = $code;
        if ($code !== $name) $legend[$code][$name] = true;
    }
}

$pdf = new ResultPDF($PdfData->Description);
require_once(PdfChunkLoader('StartList.inc.php'));

// Total des archers placés, après le plan : par départ s'il y en a plusieurs.
if ($count) {
    ksort($count);
    $total = array_sum($count);
    $parts = [];
    if (count($count) > 1) foreach ($count as $s => $n) $parts[] = 'Départ ' . $s . ' : ' . $n;
    if (!$pdf->SamePage(10)) $pdf->AddPage();
    $pdf->SetY($pdf->GetY() + 4);
    $pdf->SetFont($pdf->FontStd, 'B', 10);
    $pdf->Cell(190, 5, 'Total : ' . $total . ' archer' . ($total > 1 ? 's' : '') . ($parts ? ' (' . implode(' · ', $parts) . ')' : ''), 0, 1, 'L');
}

if ($legend) {
    uksort($legend, 'strnatcmp');
    if (!$pdf->SamePage(8 + 4 * count($legend))) $pdf->AddPage();
    $pdf->SetY($pdf->GetY() + 4);
    $pdf->SetFont($pdf->FontStd, 'B', 9);
    $pdf->Cell(190, 5, 'Blasons', 0, 1, 'L');
    foreach ($legend as $code => $names) {
        $pdf->SetFont($pdf->FontStd, 'B', 8);
        $pdf->Cell(18, 4, $code, 0, 0, 'L');
        $pdf->SetFont($pdf->FontStd, '', 8);
        $pdf->Cell(172, 4, implode(' · ', array_keys($names)), 0, 1, 'L');
    }
}

$pdf->Output('liste-par-cible' . ($scope ? '_depart-' . $scope : '') . '.pdf', 'I');
