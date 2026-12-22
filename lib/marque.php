<?php
/**
 * lib/marque.php — feuilles de marque de qualification, modèle Résult'Arc : à remplir à la main, ou remplies des flèches
 * saisies (« card » de l'archer, lib/scorecards.php).
 *
 * A4 paysage, un archer par feuille, une distance par demi-feuille ; au-delà de deux distances, une feuille par paire.
 * Volées, flèches, distances, colonnes 10 / 9 / X, départ, cible et blason viennent d'IANSEO. Lecture seule.
 * Cibles anglaises seulement (salle, TAE) : ni campagne, ni nature, ni 3D, ni Beursault.
 */

/** « 1re », « 2e »… Fonction pure. */
function eng_fm_ordinal($n)
{
    return $n === 1 ? '1re' : $n . 'e';
}

/** « 1re et 2e », « 1re, 2e et 4e ». Fonction pure. */
function eng_fm_join(array $nums)
{
    $t = array_map('eng_fm_ordinal', array_values($nums));
    $last = array_pop($t);
    return $t ? implode(', ', $t) . ' et ' . $last : (string) $last;
}

/**
 * Titres des distances : « 50 m » ; la même distance tirée plusieurs fois : « 18 m — 1re série » ; inconnue :
 * « 1re distance ». Fonction pure.
 *
 * @param int[] $meters Distance en mètres de chaque série (0 : inconnue).
 * @return array Numéro de distance (dès 1) => titre.
 */
function eng_fm_titles(array $meters)
{
    $count = array_count_values($meters);
    $seen = [];
    $out = [];
    foreach (array_values($meters) as $i => $m) {
        $seen[$m] = ($seen[$m] ?? 0) + 1;
        if ($m <= 0) $out[$i + 1] = eng_fm_ordinal($i + 1) . ' distance';
        else $out[$i + 1] = $m . ' m' . ($count[$m] > 1 ? ' — ' . eng_fm_ordinal($seen[$m]) . ' série' : '');
    }
    return $out;
}

/**
 * Feuilles d'un archer : distances deux par deux, et lignes de report sous le tableau de gauche. Fonction pure.
 *
 * @return array Feuilles : ['dist' => [1, 2], 'rows' => [[libellé, signe, distances additionnées], …], 'last' => bool].
 */
function eng_fm_pages($numDist)
{
    $all = range(1, max(1, $numDist));
    $pages = [];
    foreach (array_chunk($all, 2) as $pair) {
        $last = end($pair) === count($all);
        $others = array_values(array_diff($last ? $all : $pair, [$pair[0]]));
        $rows = [];
        if ($others) {
            $rows[] = ['Total ' . eng_fm_ordinal($pair[0]) . ' distance', '', [$pair[0]]];
            $rows[] = ['Report ' . eng_fm_join($others) . (count($others) > 1 ? ' distances' : ' distance'), '+', $others];
        }
        $rows[] = [$last ? 'Total général' : 'Total à reporter', $others ? '=' : '', $last ? $all : $pair];
        $pages[] = ['dist' => $pair, 'rows' => $rows, 'last' => $last];
    }
    return $pages;
}

/** Plage de cibles demandée : « 5 » => [5, 5], « 3-8 » => [3, 8], sinon null (toutes). Fonction pure. */
function eng_fm_targets($txt)
{
    if (!preg_match('/^\s*(\d{1,3})\s*(?:[-àa]\s*(\d{1,3})\s*)?$/u', (string) $txt, $m)) return null;
    $a = (int) $m[1];
    $b = isset($m[2]) ? (int) $m[2] : $a;
    return [min($a, $b), max($a, $b)];
}

/**
 * Format de la compétition.
 *
 * @return array numDist, golds, xnine (en-têtes des compteurs), ends (valeurs par défaut), butts (cibles anglaises),
 *               rules (distances par catégorie : [motif, [mètres…]]), sessions (n => [name, start, dist => [ends, arrows]]).
 */
function eng_fm_format($tourId)
{
    $id = StrSafe_DB($tourId);
    $to = safe_fetch(safe_r_sql("SELECT ToType, ToTypeName, ToNumDist, ToNumEnds, ToElabTeam, ToGolds, ToXNine FROM Tournament WHERE ToId = $id"));
    $n = max(1, min(8, intval($to->ToNumDist)));
    $f = ['numDist' => $n, 'golds' => (string) $to->ToGolds, 'xnine' => (string) $to->ToXNine,
        'ends' => [intval($to->ToNumEnds) ?: 10, 3],
        'butts' => !in_array(intval($to->ToElabTeam), [1, 2], true) && stripos($to->ToTypeName, 'Beursault') === false,
        'rules' => [], 'sessions' => []];

    $rs = safe_r_sql("SELECT * FROM TournamentDistances WHERE TdTournament = $id AND TdType = " . intval($to->ToType)
        . " ORDER BY LENGTH(TdClasses) DESC");
    while ($r = safe_fetch_assoc($rs)) {
        $m = [];
        for ($i = 1; $i <= $n; $i++) $m[] = intval($r['TdDist' . $i] ?? 0) ?: intval($r['Td' . $i]);
        $f['rules'][] = ['/^' . strtr(preg_quote($r['TdClasses'], '/'), ['%' => '.*', '_' => '.']) . '$/i', $m];
    }

    $rs = safe_r_sql("SELECT SesOrder, SesName FROM Session WHERE SesTournament = $id AND SesType = 'Q' ORDER BY SesOrder");
    while ($r = safe_fetch($rs)) $f['sessions'][intval($r->SesOrder)] = ['name' => trim((string) $r->SesName), 'start' => '', 'dist' => []];
    $rs = safe_r_sql("SELECT DiSession, DiDistance, DiEnds, DiArrows, DiDay, DiStart FROM DistanceInformation
        WHERE DiTournament = $id AND DiType = 'Q' ORDER BY DiSession, DiDistance");
    while ($r = safe_fetch($rs)) {
        $s = intval($r->DiSession);
        if (!isset($f['sessions'][$s])) continue;
        if ($r->DiEnds > 0 && $r->DiArrows > 0) $f['sessions'][$s]['dist'][intval($r->DiDistance)] = [intval($r->DiEnds), intval($r->DiArrows)];
        if ($f['sessions'][$s]['start'] === '' && intval($r->DiDay) > 0) {
            $f['sessions'][$s]['start'] = eng_local_time($r->DiDay . ' ' . $r->DiStart, substr($r->DiStart, 0, 5) === '00:00' ? 'd/m/Y' : 'd/m/Y H\hi');
        }
    }
    return $f;
}

/**
 * Archers placés sur une cible, dans l'ordre des départs puis des cibles.
 *
 * @param int $scope Départ (0 : tous).
 * @param array|null $targets Plage de cibles [première, dernière].
 */
function eng_fm_archers($tourId, $scope, $targets, array $format)
{
    $rows = [];
    $rs = safe_r_sql("SELECT EnId, EnFirstName, EnName, EnCode, TRIM(EnDivision) AS EnDiv, TRIM(EnClass) AS EnCls, DivDescription, ClDescription,
            CoCode, CoName, QuSession, QuTarget, QuLetter, TfT1, TfW1, TfName, TfGolds, TfXNine
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        LEFT JOIN Countries ON CoId = EnCountry AND CoTournament = EnTournament
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        LEFT JOIN TargetFaces ON TfTournament = EnTournament AND TfId = EnTargetFace
        WHERE EnTournament = " . StrSafe_DB($tourId) . " AND EnAthlete = 1 AND QuSession > 0 AND QuTarget > 0"
        . ($scope ? " AND QuSession = " . intval($scope) : '')
        . ($targets ? " AND QuTarget BETWEEN " . intval($targets[0]) . " AND " . intval($targets[1]) : '')
        . " ORDER BY QuSession, QuTarget, QuLetter");
    while ($r = safe_fetch($rs)) {
        $meters = array_fill(0, $format['numDist'], 0);
        foreach ($format['rules'] as [$like, $m]) {
            if (preg_match($like, $r->EnDiv . $r->EnCls)) { $meters = $m; break; }
        }
        $rows[] = [
            'id'     => (int) $r->EnId,
            'name'   => trim(mb_strtoupper((string) $r->EnFirstName) . ' ' . $r->EnName),
            'code'   => (string) $r->EnCode,
            'cat'    => $r->EnCls . $r->EnDiv,
            'label'  => trim($r->DivDescription . ' ' . $r->ClDescription),
            'club'   => (string) $r->CoName,
            'club_code' => (string) $r->CoCode,
            'ses'    => intval($r->QuSession),
            'target' => intval($r->QuTarget),
            'letter' => (string) $r->QuLetter,
            'face'   => $r->TfT1 ? eng_face_code($r->TfT1, $r->TfW1, (string) $r->TfName, $r->EnDiv) : '',
            'golds'  => trim((string) $r->TfGolds) !== '' ? $r->TfGolds : $format['golds'],
            'xnine'  => trim((string) $r->TfXNine) !== '' ? $r->TfXNine : $format['xnine'],
            'meters' => $meters,
        ];
    }
    return $rows;
}

/** Feuille vierge : aucun nom ; distances et compteurs de la compétition. */
function eng_fm_blank($ses, array $format)
{
    // Distances écrites seulement si elles sont les mêmes pour toutes les catégories.
    $all = array_unique(array_map(function ($r) { return implode(',', $r[1]); }, $format['rules']));
    return ['name' => '', 'code' => '', 'cat' => '', 'label' => '', 'club' => '', 'club_code' => '', 'ses' => $ses, 'target' => 0,
        'letter' => '', 'face' => '', 'golds' => $format['golds'], 'xnine' => $format['xnine'],
        'meters' => count($all) === 1 ? $format['rules'][0][1] : array_fill(0, $format['numDist'], 0)];
}

/** Document des feuilles : sans en-tête ni pied de page, paysage, images réduites à leur taille imprimée. */
function eng_fm_new_pdf()
{
    $pdf = new EngScorecardPdf(false);
    $pdf->SetTitle('Feuilles de marque');
    return $pdf;
}

/** Arrête la page avec un message. */
function eng_fm_stop($msg)
{
    header('Content-Type: text/html; charset=utf-8');
    exit('<!DOCTYPE html><meta charset="utf-8"><title>Feuilles de marque</title><p>' . eng_h($msg) . '</p>');
}

/**
 * Flèches de barrage telles qu'IANSEO les affiche (« 10,9+ », « + » : la plus près du centre). Fonction pure.
 *
 * @return string[] Une valeur par barrage tiré ; vide si l'archer n'en a pas tiré.
 */
function eng_fm_ties($decoded)
{
    $decoded = trim((string) $decoded);
    $closest = substr($decoded, -1) === '+';
    $out = array_values(array_filter(array_map('trim', explode(',', rtrim($decoded, '+'))), 'strlen'));
    if ($closest && $out) $out[count($out) - 1] .= ' — plus près du centre';
    return $out;
}

/**
 * Barrages de qualification saisis dans IANSEO : EnId => [[libellé, valeur], …].
 * Le barrage appartient à l'épreuve : son code n'est écrit que si l'archer en a tiré dans plusieurs.
 */
function eng_fm_shootoffs($tourId)
{
    $by = [];
    $rs = safe_r_sql("SELECT IndId, IndEvent, IndTieBreak, IndTbClosest, IndTbDecoded FROM Individuals
        WHERE IndTournament = " . StrSafe_DB($tourId) . " AND TRIM(IndTieBreak) <> '' ORDER BY IndId, IndEvent");
    while ($r = safe_fetch($rs)) {
        $by[(int) $r->IndId][$r->IndEvent] = eng_fm_ties(trim((string) $r->IndTbDecoded) ?: decodeTie(trim($r->IndTieBreak), 1, $r->IndTbClosest));
    }
    $out = [];
    foreach ($by as $id => $events) {
        foreach ($events as $code => $ties) {
            foreach ($ties as $i => $v) $out[$id][] = ['Barrage n° ' . ($i + 1) . (count($events) > 1 ? ' (' . $code . ')' : ''), $v];
        }
    }
    return $out;
}

/**
 * Archers des feuilles remplies : ceux de $cards, dans leur ordre, avec leurs flèches, leurs scores et leurs barrages.
 *
 * @param array $cards eng_sc_read_cards().
 */
function eng_fm_from_cards($tourId, array $cards, array $format)
{
    static $all = null, $ties = [];
    if ($all === null) {
        $all = array_column(eng_fm_archers($tourId, 0, null, $format), null, 'id');
        $ties = eng_fm_shootoffs($tourId);
    }
    $out = [];
    foreach ($cards as $c) {
        if (isset($all[$c['EnId']])) $out[] = $all[$c['EnId']] + ['card' => $c, 'ties' => $ties[$c['EnId']] ?? []];
    }
    return $out;
}

/** Dessine les feuilles remplies de $cards. */
function eng_fm_draw_cards($pdf, $tourId, array $cards, array $format, $logos)
{
    $opt = ['logos' => $logos, 'qr' => false, 'clubs' => $logos ? eng_part_logos($tourId, array_column($cards, 'CoCode')) : []];
    foreach (eng_fm_from_cards($tourId, $cards, $format) as $a) eng_fm_draw($pdf, $a, $format, $opt);
}

/** Score sur les trois cases d'un total : « 9 » => ['', '', '9'], « 1140 » => ['11', '4', '0']. Fonction pure. */
function eng_fm_digits($n)
{
    $n = (string) $n;
    return [substr($n, 0, -2), substr($n, -2, -1), substr($n, -1)];
}

/**
 * Totaux d'un archer sur des distances, d'après les scores d'IANSEO. Fonction pure.
 *
 * @return array|null [total, 10, 9 ou X] ; null sur une feuille à remplir.
 */
function eng_fm_sum(array $a, array $dist)
{
    if (empty($a['card'])) return null;
    $t = [0, 0, 0];
    foreach ($dist as $d) {
        foreach (['QuD', 'QuGD', 'QuXD'] as $i => $k) $t[$i] += (int) ($a['card'][$k . $d] ?? 0);
    }
    return $t;
}

const ENG_FM_X = [10, 154];   // bord gauche des deux demi-feuilles, en mm
const ENG_FM_W = 133;         // largeur d'une demi-feuille
const ENG_FM_FOOT = 5.6;      // hauteur d'une ligne de total

/** Texte sur une ligne dans une zone, resserré s'il est trop long. */
function eng_fm_text($pdf, $x, $y, $w, $h, $txt, $size, $style = '', $align = 'L', $border = 0, $fill = false)
{
    $pdf->SetFont($pdf->FontStd, $style, $size);
    $pdf->SetXY($x, $y);
    $pdf->Cell($w, $h, $txt, $border, 0, $align, $fill, '', 1, false, 'T', 'M');
}

/**
 * Les feuilles d'un archer.
 *
 * @param IanseoPdf $pdf Sans en-tête ni pied de page, en paysage.
 * @param array $a Archer (eng_fm_archers) ou feuille vierge.
 * @param array $opt logos (bool), qr (bool : code ScoreKeeper sous chaque distance), clubs (code => image).
 */
function eng_fm_draw($pdf, array $a, array $format, array $opt)
{
    $titles = eng_fm_titles($a['meters']);
    $ses = $format['sessions'][$a['ses']] ?? ['name' => '', 'start' => '', 'dist' => []];
    $qr = $opt['qr'] && $a['target'] > 0;
    $bottom = $qr ? 171 : 194;   // bas des tableaux ; les QR codes occupent la suite
    $pages = eng_fm_pages($format['numDist']);
    // À remplir : trois lignes de barrage vides ; remplie : les barrages tirés seulement.
    $ties = $a['ties'] ?? [['Barrage n° 1', ''], ['Barrage n° 2', ''], ['Barrage n° 3', '']];
    $nTies = max(3, count($ties));   // place réservée : les deux moitiés gardent la même hauteur de ligne
    foreach ($pages as $k => $page) {
        $pdf->AddPage();
        $pdf->SetTextColor(0);
        $pdf->SetDrawColor(0);
        eng_fm_header($pdf, $a, $opt, count($pages) > 1 ? 'Feuille ' . ($k + 1) . ' / ' . count($pages) : '');

        foreach ($page['dist'] as $side => $d) {
            $x = ENG_FM_X[$side];
            [$ends, $arrows] = $ses['dist'][$d] ?? $format['ends'];
            // Départ, licence : rappelés sur chaque moitié, comme sur Résult'Arc (la feuille peut être coupée).
            $pdf->SetFillColor(225);
            eng_fm_text($pdf, $x, 40, 46, 8, $titles[$d], 12, 'B', 'C', 1, true);
            $dep = 'Départ ' . ($a['ses'] ?: '……') . ($ses['name'] !== '' && $ses['name'] !== 'Départ ' . $a['ses'] ? ' — ' . $ses['name'] : '')
                . ($ses['start'] !== '' ? ' — ' . $ses['start'] : '');
            eng_fm_text($pdf, $x + 47, 40, ENG_FM_W - 47, 4, 'Licence : ' . ($a['code'] ?: '……………………'), 8.5);
            eng_fm_text($pdf, $x + 47, 44, ENG_FM_W - 47, 4, $dep, 8.5);

            $nFoot = $side === 0 ? count($page['rows']) + ($page['last'] ? $nTies : 0) : 3 + $nTies;
            $y = eng_fm_table($pdf, $x, 48, $ends, $arrows, $a, $bottom - $nFoot * ENG_FM_FOOT, $d);
            if ($side === 0) {
                foreach ($page['rows'] as [$label, $sign, $sum]) { eng_fm_total($pdf, $x, $y, $label, $sign, true, eng_fm_sum($a, $sum)); $y += ENG_FM_FOOT; }
                foreach ($page['last'] ? $ties : [] as [$label, $v]) { eng_fm_total($pdf, $x, $y, $label, '', false, $v); $y += ENG_FM_FOOT; }
                $end = $y;
            } else {
                eng_fm_total($pdf, $x, $y, 'Total ' . eng_fm_ordinal($d) . ' distance', '', true, eng_fm_sum($a, [$d]));
                eng_fm_signatures($pdf, $x, $y + ENG_FM_FOOT, max($y + ENG_FM_FOOT + 20, $end));
            }
            if ($qr) {
                DrawQRCode_ISK_NG($pdf, $x, 176, (string) $a['ses'], $d, (string) $a['target']);
                eng_fm_text($pdf, $x + 28, 183, ENG_FM_W - 28, 5, 'Marquer avec ScoreKeeper', 9, 'B');
                eng_fm_text($pdf, $x + 28, 188, ENG_FM_W - 28, 5, 'Cible ' . $a['target'] . ' — ' . $titles[$d], 9);
            }
        }
        if (count($page['dist']) === 1) {   // une seule distance : la moitié droite sert aux observations et signatures
            $x = ENG_FM_X[1];
            eng_fm_text($pdf, $x, 40, 46, 8, 'Observations', 12, 'B', 'C', 1, true);
            $pdf->Rect($x, 48, ENG_FM_W, $end - 28 - 48);
            eng_fm_signatures($pdf, $x, $end - 28, $end);
        }
    }
}

/**
 * En-tête : compétition à gauche, archer et cible à droite.
 *
 * Cadre de droite : la cible, ou $a['frame'] = [titre, valeur, pied] (duels : classement de qualification).
 */
function eng_fm_header($pdf, array $a, array $opt, $sheet)
{
    $t = eng_tournament();
    [$xl, $xr] = ENG_FM_X;
    $left = $opt['logos'] ? $pdf->ToPaths['ToLeft'] : '';
    $right = $opt['logos'] ? $pdf->ToPaths['ToRight'] : '';
    $img = function ($src, $x, $y, $w, $h) use ($pdf) { $pdf->Image($src, $x, $y, $w, $h, '', '', '', false, 300, '', false, false, 0, 'CM'); };

    $x = $xl;
    if ($left) { $img($left, $xl, 9, 26, 26); $x += 29; }
    $w = $xl + ENG_FM_W - $x;
    $pdf->SetFont($pdf->FontStd, 'B', 13);
    $pdf->MultiCell($w, 12, $t->ToName, 0, 'L', false, 1, $x, 9, true, 0, false, true, 12, 'T', true);
    $from = eng_local_time($t->ToWhenFrom . ' 00:00:00', 'd/m/Y');
    $to = eng_local_time($t->ToWhenTo . ' 00:00:00', 'd/m/Y');
    eng_fm_text($pdf, $x, 22, $w, 5, ($to !== '' && $to !== $from ? "du $from au $to" : "le $from") . ($t->ToWhere !== '' ? ' — ' . $t->ToWhere : ''), 9);
    eng_fm_text($pdf, $x, 27, $w, 5, (string) $t->ToComDescr, 9);
    if ($sheet !== '') eng_fm_text($pdf, $x, 32, $w, 4, $sheet, 8, 'I');

    $end = $xr + ENG_FM_W;
    if ($right) { $img($right, $end - 25, 9, 25, 26); $end -= 28; }
    // Cible : ce que l'archer et le marqueur cherchent en premier.
    $pdf->SetFillColor(225);
    $end -= 25;
    [$top, $value, $foot] = $a['frame'] ?? ['CIBLE', $a['target'] ? $a['target'] . $a['letter'] : '', trim('Blason ' . ($a['face'] !== '' ? $a['face'] : ':'))];
    eng_fm_text($pdf, $end, 9, 25, 5, $top, 8, 'B', 'C', 'LTR', true);
    eng_fm_text($pdf, $end, 14, 25, 14, $value, 26, 'B', 'C', 'LR');
    eng_fm_text($pdf, $end, 28, 25, 6, $foot, 8, '', substr($foot, -1) === ':' ? 'L' : 'C', 1);
    $w = $end - 3 - $xr;

    if ($a['name'] === '') {
        foreach (['Nom, prénom', 'Catégorie', 'Club'] as $i => $l) {
            eng_fm_text($pdf, $xr, 10 + 8 * $i, $w, 7, $l . ' :', 9, '', 'L', 'B');
        }
        return;
    }
    $logo = $opt['logos'] ? ($opt['clubs'][$a['club_code']] ?? '') : '';
    eng_fm_text($pdf, $xr, 9, $w, 8, $a['name'], 15, 'B');
    eng_fm_text($pdf, $xr, 17, $w, 6, $a['cat'], 12, 'B');
    if ($logo !== '') $img('@' . $logo, $xr, 24, 11, 11);
    $dx = $logo !== '' ? 13 : 0;
    eng_fm_text($pdf, $xr + $dx, 24, $w - $dx, 5, $a['label'], 8.5);
    eng_fm_text($pdf, $xr + $dx, 29, $w - $dx, 5, $a['club'], 9.5, 'B');
}

/** Largeurs des colonnes : volée, une flèche, total de la volée, cumul, 10, 9 (ou X). */
function eng_fm_columns($arrows)
{
    $fixed = [13, 0, 17, 21, 13, 13];
    $fixed[1] = (ENG_FM_W - array_sum($fixed)) / $arrows;
    return $fixed;
}

/**
 * Tableau des volées.
 *
 * @param float $yMax Bas du tableau au plus tard.
 * @param int $d Distance, pour ses flèches (feuille remplie).
 * @return float Bas du tableau.
 */
function eng_fm_table($pdf, $x, $y, $ends, $arrows, array $a, $yMax, $d)
{
    [$wEnd, $wArr, $wTot, $wCum, $wG, $wX] = eng_fm_columns($arrows);
    $h = min(9, ($yMax - $y - 11) / $ends);
    $pdf->SetLineWidth(0.2);
    $pdf->SetFillColor(240);
    eng_fm_text($pdf, $x, $y, $wEnd, 11, 'Volée', 9, 'B', 'C', 1, true);
    eng_fm_text($pdf, $x + $wEnd, $y, $wArr * $arrows, 5.5, 'Points par flèche', 9, 'B', 'C', 1, true);
    for ($i = 0; $i < $arrows; $i++) eng_fm_text($pdf, $x + $wEnd + $i * $wArr, $y + 5.5, $wArr, 5.5, $i + 1, 8.5, '', 'C', 1, true);
    $cx = $x + $wEnd + $arrows * $wArr;
    foreach ([[$wTot, "Total\n$arrows fl."], [$wCum, "Total\ncumulé"]] as [$w, $txt]) {
        $pdf->SetFont($pdf->FontStd, 'B', 8.5);
        $pdf->MultiCell($w, 11, $txt, 1, 'C', true, 0, $cx, $y, true, 0, false, true, 11, 'M');
        $cx += $w;
    }
    eng_fm_text($pdf, $cx, $y, $wG, 11, $a['golds'], 9, 'B', 'C', 1, true);
    eng_fm_text($pdf, $cx + $wG, $y, $wX, 11, $a['xnine'], 9, 'B', 'C', 1, true);
    $y += 11;
    $c = $a['card'] ?? null;
    $str = $c ? (string) $c['Arr' . $d] : '';
    $sum = 0;
    for ($e = 1; $e <= $ends; $e++, $y += $h) {
        eng_fm_text($pdf, $x, $y, $wEnd, $h, $e, 10, 'B', 'C', 1, true);
        $cx = $x + $wEnd;
        $vals = array_fill(0, $arrows + 4, '');
        $shot = str_pad(substr($str, ($e - 1) * $arrows, $arrows), $arrows);
        if (trim($shot) !== '') {
            [$tot, $g, $n] = ValutaArrowStringGX($shot, $c['GoldsChars'], $c['XNineChars']);
            $sum += $tot;
            $vals = array_merge(array_map(function ($l) { return DecodeFromLetter(trim($l)); }, str_split($shot)), [$tot, $sum, $g ?: '', $n ?: '']);
        }
        foreach (array_merge(array_fill(0, $arrows, $wArr), [$wTot, $wCum, $wG, $wX]) as $i => $w) {
            eng_fm_text($pdf, $cx, $y, $w, $h, (string) $vals[$i], 10, '', 'C', 1);
            $cx += $w;
        }
    }
    return $y;
}

/** Ligne de total : libellé, signe, trois cases de chiffres, 10 et 9 ; barrage : libellé et une seule case, $vals étant alors son texte. */
function eng_fm_total($pdf, $x, $y, $label, $sign, $digits = true, $vals = null)
{
    [, , , $wCum, $wG, $wX] = eng_fm_columns(3);
    $wL = ENG_FM_W - $wCum - $wG - $wX;
    $pdf->SetLineWidth(0.35);
    eng_fm_text($pdf, $x, $y, $wL, ENG_FM_FOOT, $label . ($sign !== '' ? '   ' . $sign : '') . ' ', 9, 'B', 'R', 1);
    if (!$digits) {
        eng_fm_text($pdf, $x + $wL, $y, ENG_FM_W - $wL, ENG_FM_FOOT, (string) $vals, 10, 'B', 'C', 1);
    } else {
        foreach ([[$x + $wL, $wCum], [$x + $wL + $wCum, $wG], [$x + $wL + $wCum + $wG, $wX]] as [$cx, $w]) $pdf->Rect($cx, $y, $w, ENG_FM_FOOT);
        $pdf->SetLineWidth(0.1);
        foreach ([1, 2] as $i) $pdf->Line($x + $wL + $i * $wCum / 3, $y, $x + $wL + $i * $wCum / 3, $y + ENG_FM_FOOT);
    }
    if ($digits && $vals) {
        foreach (eng_fm_digits($vals[0]) as $i => $c) eng_fm_text($pdf, $x + $wL + $i * $wCum / 3, $y, $wCum / 3, ENG_FM_FOOT, $c, 10, 'B', 'C');
        eng_fm_text($pdf, $x + $wL + $wCum, $y, $wG, ENG_FM_FOOT, (string) $vals[1], 10, 'B', 'C');
        eng_fm_text($pdf, $x + $wL + $wCum + $wG, $y, $wX, ENG_FM_FOOT, (string) $vals[2], 10, 'B', 'C');
    }
    $pdf->SetLineWidth(0.2);
}

/** Cases de signature du marqueur et de l'archer. */
function eng_fm_signatures($pdf, $x, $y, $yEnd)
{
    $pdf->SetFillColor(240);
    foreach (['du marqueur', 'de l\'archer'] as $i => $who) {
        eng_fm_text($pdf, $x + $i * ENG_FM_W / 2, $y, ENG_FM_W / 2, ENG_FM_FOOT, 'Signature ' . $who, 9, 'B', 'C', 1, true);
        $pdf->Rect($x + $i * ENG_FM_W / 2, $y + ENG_FM_FOOT, ENG_FM_W / 2, $yEnd - $y - ENG_FM_FOOT);
    }
}
