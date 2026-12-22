<?php
/**
 * lib/duels.php — feuilles de marque des duels individuels, modèle Résult'Arc : une feuille A4 paysage par archer,
 * une case par phase de son épreuve (six par page), en sets ou au cumul selon l'épreuve. Salle et TAE.
 *
 * À remplir à la main, ou remplies des flèches saisies une fois l'épreuve terminée. Petite finale et finale : une seule
 * case avec les deux cibles, comme la feuille par archer d'IANSEO (Final/Individual/PDFScore.php). Lecture seule.
 * Demande lib/marque.php (en-tête, textes) ; préfixe eng_du_.
 */

/** Phases d'une épreuve qui commence à $first (64, 32… 2) ; 0 : petite finale et finale. Fonction pure. */
function eng_du_phases($first)
{
    $out = [];
    for ($p = (int) $first; $p >= 2; $p = intdiv($p, 2)) $out[] = $p;
    $out[] = 0;
    return $out;
}

/** Titre d'une phase, d'après le numéro affiché par IANSEO (namePhase() : 48, 24…). Fonction pure. */
function eng_du_title($num)
{
    switch ((int) $num) {
        case 0: return 'Finale';
        case 1: return 'Petite finale';
        case 2: return 'Demi-finale';
        case 4: return 'Quart de finale';
    }
    return '1/' . (int) $num . 'e de finale';
}

/**
 * Numéro du match de l'archer à chaque phase s'il gagne toujours. Fonction pure.
 *
 * @param int $matchNo Sa place à la première phase (numéros d'IANSEO : 8 à 15 en quart…).
 * @return array phase => numéro ; phase 0 => [finale, petite finale].
 */
function eng_du_path($matchNo, $first)
{
    $out = [];
    $m = (int) $matchNo;
    foreach (eng_du_phases($first) as $p) {
        if ($p === 0) { $out[0] = [$m - 2, $m]; break; }
        $out[$p] = $m;
        $m = intdiv($m, 2);
    }
    return $out;
}

/**
 * Épreuve terminée : feuilles remplies disponibles ? Plus aucun match en cours, finale jouée, et au moins une phase
 * saisie flèche par flèche. Fonction pure.
 *
 * @param array $event Élément d'eng_fc_summary()['events'].
 */
function eng_du_ready(array $event)
{
    $st = array_map(function ($p) { return $p['status'] ?? 'empty'; }, $event['phases']);
    return !in_array('pending', $st, true) && in_array('complete', $st, true) && ($st[0] ?? 'empty') !== 'empty';
}

/**
 * Lignes d'un match : flèches et points de chaque volée. Fonction pure.
 *
 * @param array $f Ligne de Finals (FinArrowstring, FinSetPoints, FinSetPointsByEnd).
 * @return array Par volée : [flèches (lettres d'IANSEO), total ('' si non tirée), points de set ('' au cumul)].
 */
function eng_du_ends(array $f, $ends, $arrows)
{
    $str = str_pad((string) $f['FinArrowstring'], $ends * $arrows);
    $tot = $f['FinSetPoints'] === '' ? [] : explode('|', $f['FinSetPoints']);
    $pts = $f['FinSetPointsByEnd'] === '' ? [] : explode('|', $f['FinSetPointsByEnd']);
    $out = [];
    for ($i = 0; $i < $ends; $i++) {
        $a = substr($str, $i * $arrows, $arrows);
        $shot = trim($a) !== '';
        $out[] = [$a, $shot ? ($tot[$i] ?? '') : '', $shot ? ($pts[$i] ?? '') : ''];
    }
    return $out;
}

/**
 * Épreuves individuelles à duels dont les archers sont connus.
 *
 * @param string[]|null $codes Seulement ces épreuves.
 * @return array code => [code, name, first (niveau de la grille), start (EvFinalFirstPhase), sets (bool),
 *               rows => numéro de match => ligne de Finals + archer, targets => numéro => cible].
 */
function eng_du_events($tourId, $codes = null)
{
    $id = StrSafe_DB($tourId);
    $in = $codes === null ? '' : ' AND EvCode IN (' . (implode(',', array_map('StrSafe_DB', $codes)) ?: "''") . ')';
    $events = [];
    $rs = safe_r_sql("SELECT EvCode, EvEventName, EvFinalFirstPhase, EvMatchMode, GREATEST(PhId, PhLevel) AS First
        FROM Events INNER JOIN Phases ON PhId = EvFinalFirstPhase
        WHERE EvTournament = $id AND EvTeamEvent = 0 AND EvFinalFirstPhase >= 2$in ORDER BY EvProgr, EvCode");
    while ($r = safe_fetch($rs)) {
        $events[$r->EvCode] = ['code' => (string) $r->EvCode, 'name' => get_text($r->EvEventName, '', '', true), 'first' => (int) $r->First,
            'start' => (int) $r->EvFinalFirstPhase, 'sets' => (int) $r->EvMatchMode === 1, 'rows' => [], 'targets' => []];
    }
    if (!$events) return [];
    $rs = safe_r_sql("SELECT FinEvent, FinMatchNo, FinAthlete, FinScore, FinSetScore, FinSetPoints, FinSetPointsByEnd, FinTie, FinArrowstring,
            FinTiebreak, FinTbDecoded, FinWinLose, EnFirstName, EnName, EnCode, TRIM(EnDivision) AS EnDiv, TRIM(EnClass) AS EnCls,
            DivDescription, ClDescription, CoCode, CoName, IndRank
        FROM Finals
        LEFT JOIN Entries ON EnId = FinAthlete AND EnTournament = FinTournament
        LEFT JOIN Countries ON CoId = EnCountry AND CoTournament = EnTournament
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        LEFT JOIN Individuals ON IndId = FinAthlete AND IndEvent = FinEvent AND IndTournament = FinTournament
        WHERE FinTournament = $id" . str_replace('EvCode', 'FinEvent', $in));
    while ($r = safe_fetch_assoc($rs)) {
        if (isset($events[$r['FinEvent']])) $events[$r['FinEvent']]['rows'][(int) $r['FinMatchNo']] = $r;
    }
    $rs = safe_r_sql("SELECT FSEvent, FSMatchNo, FSTarget, FSLetter FROM FinSchedule WHERE FSTournament = $id AND FSTeamEvent = 0");
    while ($r = safe_fetch($rs)) {
        $t = ltrim(trim((string) $r->FSLetter) !== '' ? $r->FSLetter : (string) $r->FSTarget, '0');
        if ($t !== '' && isset($events[$r->FSEvent])) $events[$r->FSEvent]['targets'][(int) $r->FSMatchNo] = $t;
    }
    return array_filter($events, 'eng_du_starters');
}

/** Places de la première phase occupées par un archer. */
function eng_du_starters(array $ev)
{
    $out = [];
    foreach ($ev['rows'] as $m => $r) {
        if ($m >= 2 * $ev['first'] && $m < 4 * $ev['first'] && $r['FinAthlete'] > 0) $out[] = $m;
    }
    sort($out);
    return $out;
}

/** « NOM Prénom » d'une ligne de Finals. */
function eng_du_name(array $r)
{
    return trim(mb_strtoupper((string) $r['EnFirstName']) . ' ' . $r['EnName']);
}

/**
 * Case d'une phase : titre, cible, adversaire, résultat et, sur une feuille remplie, les deux lignes du match.
 *
 * @return array|null null : phase non atteinte (feuille remplie).
 */
function eng_du_box(array $ev, $phase, $matchNo, $athlete, $filled)
{
    $rows = $ev['rows'];
    $t = $ev['targets'];
    if ($phase === 0) {
        [$gold, $bronze] = $matchNo;
        $box = ['title' => 'Petite finale / Finale', 'target' => ''];
        $m = null;
        foreach ([[0, $gold], [1, $bronze]] as [$num, $try]) {
            if ((int) ($rows[$try]['FinAthlete'] ?? 0) === $athlete) { $m = $try; $box['title'] = eng_du_title($num); }
        }
        // Sa place exacte n'est connue qu'après la demi-finale : jusque-là, les deux cibles.
        if ($m !== null) $box['target'] = $t[$m] ?? '';
        elseif (isset($t[$gold]) || isset($t[$bronze])) $box['target'] = 'Or ' . ($t[$gold] ?? '?') . ' / Bronze ' . ($t[$bronze] ?? '?');
    } else {
        $m = $matchNo;
        $box = ['title' => eng_du_title(namePhase($ev['start'], $phase)), 'target' => $t[$m] ?? ''];
        if ((int) ($rows[$m]['FinAthlete'] ?? 0) !== $athlete) $m = null;
    }
    $p = getEventArrowsParams($ev['code'], $phase, 0);
    $box += ['ends' => (int) $p->ends ?: 5, 'arrows' => (int) $p->arrows ?: 3, 'opp' => '', 'bye' => false, 'won' => null, 'me' => null, 'him' => null];
    if ($m === null) return $filled ? null : $box;
    $me  = $rows[$m];
    $him = $rows[$m ^ 1] ?? null;
    $box['bye'] = (int) $me['FinTie'] === 2;
    if ($him && $him['FinAthlete'] > 0) $box['opp'] = eng_du_name($him);
    if ($filled && !$box['bye'] && $him) {
        $box['me']  = $me;
        $box['him'] = $him;
        if ((int) $me['FinWinLose'] === 1 || (int) $him['FinWinLose'] === 1) $box['won'] = (int) $me['FinWinLose'] === 1;
    }
    return $box;
}

/** Feuilles d'une épreuve : une page par archer, dans l'ordre de la grille. */
function eng_du_draw_event($pdf, array $ev, array $opt, $filled)
{
    foreach (eng_du_starters($ev) as $start) {
        $r = $ev['rows'][$start];
        $boxes = [];
        foreach (eng_du_path($start, $ev['first']) as $phase => $m) {
            $b = eng_du_box($ev, $phase, $m, (int) $r['FinAthlete'], $filled);
            if ($b) $boxes[] = $b;
        }
        $rank = (int) $r['IndRank'];
        eng_du_sheet($pdf, [
            'name' => eng_du_name($r), 'code' => (string) $r['EnCode'], 'cat' => $r['EnCls'] . $r['EnDiv'],
            'label' => trim($r['DivDescription'] . ' ' . $r['ClDescription']) . ($r['EnCode'] !== '' ? ' — licence ' . $r['EnCode'] : ''),
            'club' => (string) $r['CoName'], 'club_code' => (string) $r['CoCode'],
            'frame' => ['QUALIFICATION', $rank ? 'n° ' . $rank : '', 'Épreuve ' . $ev['code']],
        ], $boxes, $ev['sets'], $opt);
    }
}

/** Feuille vierge : ni nom ni épreuve, phases à partir de $first. */
function eng_du_draw_blank($pdf, $first, $sets, array $opt)
{
    $boxes = [];
    foreach (eng_du_phases($first) as $p) {
        $boxes[] = ['title' => $p === 0 ? 'Petite finale / Finale' : eng_du_title($p), 'target' => '', 'ends' => 5, 'arrows' => 3, 'opp' => '',
            'bye' => false, 'won' => null, 'me' => null, 'him' => null];
    }
    eng_du_sheet($pdf, ['name' => '', 'club_code' => '', 'frame' => ['QUALIFICATION', '', 'Épreuve :']], $boxes, $sets, $opt);
}

const ENG_DU_W = 89;    // largeur d'une case de duel, en mm (trois par ligne)
const ENG_DU_H = 79;    // hauteur

/** Pages d'un archer, six cases par page. */
function eng_du_sheet($pdf, array $a, array $boxes, $sets, array $opt)
{
    $pages = array_chunk($boxes, 6);
    foreach ($pages as $k => $page) {
        $pdf->AddPage();
        $pdf->SetTextColor(0);
        $pdf->SetDrawColor(0);
        eng_fm_header($pdf, $a, $opt, count($pages) > 1 ? 'Feuille ' . ($k + 1) . ' / ' . count($pages) : '');
        foreach ($page as $i => $box) eng_du_draw_box($pdf, 10 + ($i % 3) * (ENG_DU_W + 5), 39 + intdiv($i, 3) * (ENG_DU_H + 3), $box, $sets);
    }
}

/** Une case : titre, adversaire, résultat, volées, barrage, totaux, signatures. */
function eng_du_draw_box($pdf, $x, $y, array $b, $sets)
{
    $w = ENG_DU_W;
    $pdf->SetLineWidth(0.2);
    $pdf->SetFillColor(225);
    eng_fm_text($pdf, $x, $y, 50, 7, $b['title'], 11, 'B', 'L', 'LTB', true);
    eng_fm_text($pdf, $x + 50, $y, $w - 50, 7, $b['target'] !== '' ? 'Cible ' . $b['target'] : 'Cible :            ', 9, 'B', 'R', 'TRB', true);
    $y += 7;
    eng_fm_text($pdf, $x, $y, 20, 5.5, 'Adversaire :', 8.5);
    eng_fm_text($pdf, $x + 20, $y, $w - 20, 5.5, $b['bye'] ? 'aucun (exempt)' : $b['opp'], 9.5, 'B', 'L', 'B');
    $y += 5.5;
    eng_fm_text($pdf, $x, $y, 20, 6, 'Résultat :', 8.5);
    foreach ([[20, 'Gagné', true], [42, 'Perdu', false]] as [$dx, $txt, $won]) {
        $hit = $b['won'] === $won;
        if ($hit) $pdf->Rect($x + $dx, $y + 0.9, 18, 4.4);
        $pdf->SetTextColor($b['won'] === null || $hit ? 0 : 150);
        eng_fm_text($pdf, $x + $dx, $y + 0.9, 18, 4.4, $txt, 9, $hit ? 'B' : '', 'C');
        $pdf->SetTextColor(0);
    }
    $y += 6;

    $n = $b['arrows'];
    // Colonnes : volée, flèches, puis [largeur, en-tête].
    $wEnd  = $sets ? 9 : 12;
    $right = $sets ? [[12, "Score\nset"], [13, "Points\n2 / 1 / 0"], [12, "Points\nadv."], [13, "Score\nadv."]] : [[19, 'Total'], [23, "Total\ncumulé"]];
    $wArr  = ($w - $wEnd - array_sum(array_column($right, 0))) / $n;
    $xR    = $x + $wEnd + $n * $wArr;
    $pdf->SetFillColor(240);
    eng_fm_text($pdf, $x, $y, $wEnd, 8, $sets ? 'Set' : 'Volée', 8, 'B', 'C', 1, true);
    eng_fm_text($pdf, $x + $wEnd, $y, $n * $wArr, 8, 'Flèches', 8.5, 'B', 'C', 1, true);
    $cx = $xR;
    foreach ($right as [$cw, $txt]) {
        $pdf->SetFont($pdf->FontStd, 'B', 7);
        $pdf->MultiCell($cw, 8, $txt, 1, 'C', true, 0, $cx, $y, true, 0, false, true, 8, 'M');
        $cx += $cw;
    }
    $y += 8;

    $h   = 27.5 / $b['ends'];
    $me  = $b['me'] ? eng_du_ends($b['me'], $b['ends'], $n) : null;
    $him = $b['him'] ? eng_du_ends($b['him'], $b['ends'], $n) : null;
    $sum = 0;
    for ($i = 0; $i < $b['ends']; $i++, $y += $h) {
        eng_fm_text($pdf, $x, $y, $wEnd, $h, $i + 1, 9, 'B', 'C', 1, true);
        for ($j = 0; $j < $n; $j++) {
            eng_fm_text($pdf, $x + $wEnd + $j * $wArr, $y, $wArr, $h, $me ? DecodeFromLetter(trim($me[$i][0][$j])) : '', 9, '', 'C', 1);
        }
        $vals = array_fill(0, count($right), '');
        if ($me && $me[$i][1] !== '') {
            $sum += (int) $me[$i][1];
            $vals = $sets ? [$me[$i][1], $me[$i][2], $him[$i][2], $him[$i][1]] : [$me[$i][1], $sum];
        }
        eng_du_cells($pdf, $xR, $y, $h, $right, $vals);
    }

    // Barrage et totaux. Au cumul, une ligne de plus : le score adverse.
    $tb = function ($r) { return !$r || trim((string) $r['FinTiebreak']) === '' ? '' : (trim((string) $r['FinTbDecoded']) ?: implode(' ', DecodeFromString(trim($r['FinTiebreak']), false, true))); };
    $m = $b['me'];
    $o = $b['him'];
    $lines = $sets
        ? [['Barrage', [$tb($m), '', '', $tb($o)]], ['Total', ['', $m ? $m['FinSetScore'] : '', $o ? $o['FinSetScore'] : '', '']]]
        : [['Barrage', [$tb($m), '']], ['Total', ['', $m ? $m['FinScore'] : '']], ['Adversaire : barrage, total', [$tb($o), $o ? $o['FinScore'] : '']]];
    foreach ($lines as [$label, $vals]) {
        eng_fm_text($pdf, $x, $y, $xR - $x, 5.4, $label . ' ', 8.5, 'B', 'R', 1);
        eng_du_cells($pdf, $xR, $y, 5.4, $right, $vals, 'B');
        $y += 5.4;
    }
    $yEnd = $y + ($sets ? 14.2 : 8.8);
    foreach (['Signature de l\'archer', 'Signature de l\'adversaire'] as $i => $txt) {
        $pdf->Rect($x + $i * $w / 2, $y, $w / 2, $yEnd - $y);
        eng_fm_text($pdf, $x + $i * $w / 2, $y, $w / 2, 3.5, $txt, 6.5);
    }
    // Exempt : pas de match à tirer.
    if ($b['bye']) $pdf->Line($x, $yEnd, $x + $w, $yEnd - ($yEnd - $y) - 10.8 - ($sets ? 0 : 5.4) - 27.5);
}

/** Cases de droite d'une ligne. */
function eng_du_cells($pdf, $x, $y, $h, array $cols, array $vals, $style = '')
{
    foreach ($cols as $i => [$w]) {
        eng_fm_text($pdf, $x, $y, $w, $h, (string) $vals[$i], 9, $style, 'C', 1);
        $x += $w;
    }
}
