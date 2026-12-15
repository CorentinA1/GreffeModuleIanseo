<?php
/**
 * lib/faces.php — blasons : code court, dessin d'après la table Targets d'IANSEO.
 *
 * Utilisé par plan.php (codes courts dans le plan de cible) et plan-illustre.php (dessin des buttes).
 */

/**
 * Code court d'un blason, d'après son type (table Targets) et son diamètre :
 * blason unique → diamètre seul (« 60 ») ; trispot → « T40 (CL) » ou « T40 (CO) » ;
 * blason extérieur poulies → « 80 (CO) » ; Vegas → « V40 (CL) » / « V40 (CO) » d'après la division de l'archer (un même
 * type de blason sert aux deux). Autre type ou diamètre inconnu : le libellé.
 *
 * @param string $div Division de l'archer (Vegas seulement).
 */
function eng_face_code($type, $diam, $name, $div = '')
{
    $type = intval($type);
    $diam = intval($diam);
    if ($diam <= 0) return $name;
    switch ($type) {
        case 1: case 3: case 5: case 7: return (string) $diam;   // TrgIndComplete, TrgCOIndComplete, TrgOutdoor, TrgHMOutComplete
        case 2: return 'T' . $diam . ' (CL)';                    // TrgIndSmall
        case 4: return 'T' . $diam . ' (CO)';                    // TrgCOIndSmall
        case 9: return $diam . ' (CO)';                          // TrgCOOutdoor
    }
    // Blason ajouté à la table Targets (numéro propre à l'installation) : reconnu par son nom, comme le Vegas.
    static $layouts = [];
    if (!array_key_exists($type, $layouts)) $layouts[$type] = eng_face_types([$type])[$type]['layout'] ?? '';
    if ($layouts[$type] === 'triangle') return 'V' . $diam . (trim($div) !== '' ? ' (' . trim($div) . ')' : '');   // Vegas
    return $name;
}

/**
 * Disposition des spots d'un type de blason, d'après son nom dans la table Targets. Fonction pure.
 *   'column'   : trispot vertical (« TrgIndSmall », « TrgCOIndSmall »…) ;
 *   'triangle' : Vegas, trois spots en triangle, un en haut, deux en bas : « TrgProAMIndVegasSmall » d'IANSEO et
 *                « TrgVegasFR » (module BlasonsMultiDeparts) ; « TrgProAMIndVegas » est un blason unique ;
 *   'single'   : un seul blason.
 *
 * @param string $descr TarDescr.
 * @return string
 */
function eng_face_layout($descr)
{
    if (stripos($descr, 'Vegas') !== false && (stripos($descr, 'Small') !== false || stripos($descr, 'FR') !== false)) return 'triangle';
    if (stripos($descr, 'Small') !== false) return 'column';
    return 'single';
}

/**
 * Zones des types de blason demandés, lues dans la table Targets d'IANSEO (taille relative et couleur de
 * chaque zone, colonnes A_size/A_color… et 1_size/1_color…).
 *
 * @param int[] $ids TarId.
 * @return array<int, array> TarId => ['descr' => TarDescr, 'spots' => 3 pour un trispot (« Small »), sinon 1,
 *               'zones' => [[taille relative 0…1, 'RRGGBB'], …] de la plus grande à la plus petite,
 *               'max' => taille relative de la plus grande zone (diamètre dessiné / diamètre du blason)].
 */
function eng_face_types(array $ids)
{
    $ids = array_filter(array_map('intval', $ids));
    if (!$ids) return [];
    $out = [];
    $rs = safe_r_sql("SELECT * FROM Targets WHERE TarId IN (" . implode(',', array_unique($ids)) . ")");
    while ($r = safe_fetch_assoc($rs)) {
        $full = max(1, floatval($r['TarFullSize']));
        $zones = [];
        foreach ($r as $col => $v) {
            if (!preg_match('/^([A-Z1-9])_size$/', $col, $m)) continue;
            $size = floatval($v);
            $color = strtoupper(trim((string) ($r[$m[1] . '_color'] ?? '')));
            if ($size <= 0 || !preg_match('/^[0-9A-F]{6}$/', $color)) continue;
            $zones[(string) $size] = [$size / $full, $color];   // une taille = une zone (l'X a sa propre taille)
        }
        krsort($zones, SORT_NUMERIC);
        $zones = array_values($zones);
        $layout = eng_face_layout((string) $r['TarDescr']);
        $out[intval($r['TarId'])] = [
            'id'    => intval($r['TarId']),
            'descr' => (string) $r['TarDescr'],
            'layout' => $layout,
            'spots' => $layout === 'single' ? 1 : 3,
            'zones' => $zones,
            'max'   => $zones ? $zones[0][0] : 1.0,
        ];
    }
    return $out;
}

/**
 * Nombre d'archers qui tirent sur un même blason posé sur la butte, comme le plan de cible visuel
 * (Modules/DragDropTarget) : 4 pour un grand blason (122, 80 complet, Beursault), 2 pour un 60 ou un
 * trispot de 60, 1 pour un 40, un trispot de 40 ou un 80 poulies (réduit).
 *
 * @param array $type Entrée d'eng_face_types().
 * @param int $diam Diamètre du blason (TfW1), en cm.
 */
function eng_face_share(array $type, $diam)
{
    if ($type['descr'] === 'TrgFrBeursault') return 4;
    $d = $diam * $type['max'];   // diamètre réellement imprimé (d'un spot pour un trispot)
    if ($type['spots'] > 1) return $d >= 25 ? 2 : 1;
    return $d >= 80 ? 4 : ($d >= 55 ? 2 : 1);
}

/**
 * Dessine un blason (ou un trispot vertical) centré en ($cx, $cy).
 *
 * @param TCPDF $pdf
 * @param array $type Entrée d'eng_face_types().
 * @param float $diam Diamètre du blason sur la page, en mm (celui de la zone la plus grande : × $type['max']).
 */
function eng_draw_face($pdf, $cx, $cy, array $type, $diam)
{
    $d = $diam * $type['max'];
    $pitch = $d * 1.08;
    $pdf->SetLineStyle(['width' => 0.05, 'color' => [90, 90, 90]]);
    foreach (eng_face_spots($type, $pitch) as [$dx, $dy]) {
        foreach ($type['zones'] as $z) {
            $c = $z[1];
            $pdf->SetFillColor(hexdec(substr($c, 0, 2)), hexdec(substr($c, 2, 2)), hexdec(substr($c, 4, 2)));
            $pdf->Circle($cx + $dx, $cy + $dy, $z[0] * $diam / 2, 0, 360, 'DF');
        }
    }
}

/**
 * Centres des spots d'un blason, relatifs à son centre. Fonction pure.
 *
 * @param array $type Entrée d'eng_face_types() (layout, spots).
 * @param float $pitch Écart entre deux spots voisins (diamètre d'un spot × 1,08).
 * @return array Liste de [dx, dy].
 */
function eng_face_spots(array $type, $pitch)
{
    $layout = $type['layout'] ?? ($type['spots'] > 1 ? 'column' : 'single');
    if ($layout === 'triangle') {
        $h = $pitch * sqrt(3) / 4;   // demi-hauteur du triangle
        return [[0, -$h], [-$pitch / 2, $h], [$pitch / 2, $h]];   // un en haut, deux en bas
    }
    $out = [];
    for ($s = 0; $s < $type['spots']; $s++) $out[] = [0, ($s - ($type['spots'] - 1) / 2) * $pitch];
    return $out;
}

/**
 * Plan de terrain simplifié : description d'un groupe écrite à la verticale (de bas en haut) dans son couloir, centrée.
 * Même taille pour tous les groupes (10 pt) : sur une colonne « Cibles 20 à 32 · 70 m · 122 », sinon sur deux colonnes
 * (« Cibles 20 à 32 » | « 70 m · 122 ») si le couloir est assez large, sinon plus petite (6 pt au moins).
 *
 * @param float $x Gauche du couloir (mm).
 * @param float $w Largeur du couloir.
 * @param float $yTop Haut de la zone de texte (sous la bande).
 * @param float $yBottom Bas de la zone de texte (au-dessus du pas de tir).
 */
function eng_terrain_vertical_label($pdf, $x, $w, $yTop, $yBottom, $line1, $line2)
{
    $h = $yBottom - $yTop;
    if ($h < 4 || $w < 1.5) return;
    $one = $line1 . ($line2 !== '' ? ' · ' . $line2 : '');
    $lh = function ($fs) { return $fs * 0.3528 * 1.15; };   // hauteur d'une ligne (mm) pour une taille en points
    $fits = function ($fs, array $cols) use ($pdf, $h, $w, $lh) {
        $pdf->SetFont($pdf->FontStd, 'B', $fs);
        foreach ($cols as $c) if ($pdf->GetStringWidth($c) > $h) return false;
        return count($cols) * $lh($fs) <= $w - 0.4;
    };
    $cols = [$one];
    $fs = 10;
    if (!$fits($fs, $cols)) {
        $two = array_values(array_filter([$line1, $line2], 'strlen'));
        if (count($two) === 2 && $fits($fs, $two)) {
            $cols = $two;
        } else {
            for ($fs = 9.5; $fs > 6 && !$fits($fs, $cols); $fs -= 0.5);
            if (!$fits($fs, $cols) && count($two) === 2) {   // toujours trop long : deux colonnes plus petites
                for ($fs = 9.5; $fs > 6 && !$fits($fs, $two); $fs -= 0.5);
                if ($fits($fs, $two)) $cols = $two;
            }
        }
    }
    $pdf->SetFont($pdf->FontStd, 'B', $fs);
    $l = $lh($fs);
    $cx = $x + $w / 2;
    $cy = ($yTop + $yBottom) / 2;
    foreach ($cols as $k => $txt) {
        $px = $cx + ($k - (count($cols) - 1) / 2) * $l;   // première ligne à gauche (lue tête penchée à gauche)
        // Rotation autour du bas de la colonne de texte : la cellule part de ($px, …), toujours positif. (Une cellule
        // partant de $px - $h / 2 pouvait être à gauche de la page : TCPDF lit un X négatif depuis le bord droit.)
        $pdf->StartTransform();
        $pdf->Rotate(90, $px, $yBottom);
        $pdf->SetXY($px, $yBottom - $l / 2);
        $pdf->Cell($h, $l, $txt, 0, 0, 'C', false, '', 1);
        $pdf->StopTransform();
    }
}

/** Hauteur d'un blason dessiné (trispot : trois spots ; Vegas : triangle), en mm, pour un diamètre $diam sur la page. */
function eng_face_height(array $type, $diam)
{
    $d = $diam * $type['max'];
    if (($type['layout'] ?? '') === 'triangle') return $d + $d * 1.08 * sqrt(3) / 2;
    return $type['spots'] > 1 ? $d + ($type['spots'] - 1) * $d * 1.08 : $d;
}

const ENG_BUTTE = 130;   // côté d'une butte, en cm
const ENG_PLAN_MAX = 18;  // cibles au plus par page du plan des blasons (6 × 3 en paysage), réglage de l'utilisateur
const ENG_TERRAIN_MAX = 25;   // cibles au plus par page du plan de terrain détaillé, réglage de l'utilisateur

/**
 * Blasons à poser sur une butte : [[type, diamètre cm, x cm, y cm, lettres, pâle], …], coordonnées depuis le
 * coin haut gauche de la butte. Colonne gauche : lettres A, C… ; droite : B, D… (ordre impair / pair).
 * Comme le plan de cible visuel : dans une colonne qui a au moins un archer, une place libre reçoit le blason
 * de cette colonne, « pâle » (à poser quand même) ; une colonne sans archer reste vide. Butte de blasons d'un
 * archer seulement : toutes les places du départ, en triangle à 3 archers.
 *
 * @param int $ath Archers par cible du départ (SesAth4Target) : places à dessiner.
 */
function eng_butte_faces(array $places, array $types, $ath = 4)
{
    $cols = [[], []];
    foreach ($places as $letter => $p) {
        if (!isset($types[intval($p->TfT1)]) || intval($p->TfW1) <= 0) continue;
        $n = ord(strtoupper($letter)) - 64;
        if ($n < 1) continue;
        $p->share = eng_face_share($types[intval($p->TfT1)], intval($p->TfW1));
        $cols[($n - 1) % 2][$n] = [$letter, $p];
    }
    $out = [];
    // Grand blason (4 archers) : un seul, au centre de la butte.
    foreach ($cols as $col) foreach ($col as $e) {
        if ($e[1]->share === 4) {
            $letters = [];
            foreach ($cols as $c) foreach ($c as $x) $letters[] = $x[0];
            sort($letters);
            return [[$types[intval($e[1]->TfT1)], intval($e[1]->TfW1), ENG_BUTTE / 2, ENG_BUTTE / 2, $letters, false]];
        }
    }
    // Que des blasons d'un archer, pleins (80 réduit poulies, 40…) : disposition d'après le nombre d'archers par
    // cible du départ, toutes les places dessinées, libres en pâle. 3 archers : en triangle, B en haut au centre,
    // A et C en bas (annexe 4 du règlement FFTA, plan de cible visuel) ; sinon A B en haut, C D en bas.
    $all = array_merge(...$cols);
    $single = $all && !array_filter($all, function ($e) use ($types) {
        return $e[1]->share !== 1 || $types[intval($e[1]->TfT1)]['layout'] === 'column';   // Vegas : posé comme un 40
    });
    $ath = intval($ath) ?: 4;
    if ($single && $ath <= 4) {
        $byN = [];
        foreach ($all as $e) $byN[ord(strtoupper($e[0])) - 64] = $e;
        $ref = reset($all)[1];
        $pos = $ath === 3
            ? [1 => [0.28, 0.72], 2 => [0.5, 0.28], 3 => [0.72, 0.72]]
            : [1 => [0.25, 0.25], 2 => [0.75, 0.25], 3 => [0.25, 0.75], 4 => [0.75, 0.75]];
        for ($n = 1; $n <= max($ath, max(array_keys($byN))); $n++) {
            if (!isset($pos[$n])) continue;
            $pale = !isset($byN[$n]);
            $e = $pale ? [chr(64 + $n), $ref] : $byN[$n];
            // Division (CL / CO sous un Vegas) : celle de l'archer ; place libre : aucune.
            $out[] = [$types[intval($e[1]->TfT1)], intval($e[1]->TfW1), ENG_BUTTE * $pos[$n][0], ENG_BUTTE * $pos[$n][1], [$e[0]], $pale, $pale ? '' : (string) ($e[1]->EnDiv ?? '')];
        }
        return $out;
    }

    $half = ENG_BUTTE / 2;
    foreach ($cols as $i => $col) {
        if (!$col) continue;
        ksort($col);
        $x0 = $i * $half;
        $shared = null;
        foreach ($col as $e) if ($e[1]->share === 2) { $shared = $e[1]; break; }
        if ($shared) {   // un blason pour la colonne
            $out[] = [$types[intval($shared->TfT1)], intval($shared->TfW1), $x0 + $half / 2, ENG_BUTTE / 2, array_column($col, 0), false, (string) ($shared->EnDiv ?? '')];
            continue;
        }
        // Un blason par place : rang 1 (A, B) puis rang 2 (C, D) ; place libre : blason de la colonne, pâle.
        $ref = reset($col)[1];
        for ($n = $i + 1; $n <= max(intval($ath) ?: 4, max(array_keys($col))); $n += 2) {
            $pale = !isset($col[$n]);
            $e = $pale ? [chr(64 + $n), $ref] : $col[$n];
            $t = $types[intval($e[1]->TfT1)];
            $row = intdiv($n - 1, 2);
            $div = $pale ? '' : (string) ($e[1]->EnDiv ?? '');   // place libre : pas de division
            if ($t['layout'] === 'column') $out[] = [$t, intval($e[1]->TfW1), $x0 + $half * ($row ? 0.72 : 0.28), ENG_BUTTE / 2, [$e[0]], $pale, $div];
            else $out[] = [$t, intval($e[1]->TfW1), $x0 + $half / 2, ENG_BUTTE * ($row ? 0.75 : 0.25), [$e[0]], $pale, $div];
        }
    }
    return $out;
}

/**
 * Dessine les blasons d'une butte (eng_butte_faces) dans le carré ($x, $y, côté $side, en mm) : place libre en pâle,
 * lettre de l'archer au-dessus d'un blason à lui seul, CL / CO en gras sous un trispot.
 *
 * @param float $fs Taille du texte, en points.
 * @return string Légende : blasons et leurs archers (« 122 : A B C D · T40 (CL) : A C »), places libres exclues.
 */
function eng_draw_butte($pdf, $x, $y, $side, array $faces, $fs)
{
    $k = $side / ENG_BUTTE;
    $captions = [];
    foreach ($faces as $face) {
        [$type, $diam, $fx, $fy, $letters, $pale] = $face;
        $div = (string) ($face[6] ?? '');
        if ($pale) $pdf->setAlpha(0.3);   // place libre : blason à poser, effacé
        eng_draw_face($pdf, $x + $fx * $k, $y + $fy * $k, $type, $diam * $k);
        $lh = $fs * 0.42;
        $pdf->SetFont($pdf->FontStd, 'B', $fs * 0.9);
        $pdf->SetTextColor(0);
        // Blason d'un seul archer : sa lettre au-dessus. Blason partagé : les lettres sont dans la légende.
        if (count($letters) === 1 && eng_face_share($type, $diam) === 1) {
            $pdf->SetXY($x + $fx * $k - $lh, $y + $fy * $k - eng_face_height($type, $diam * $k) / 2 - $lh);
            $pdf->Cell(2 * $lh, $lh, $letters[0], 0, 0, 'C');
        }
        // Trispot : classique ou poulie en gras sous le blason (spots identiques à l'œil).
        $arme = ['TrgIndSmall' => 'CL', 'TrgCOIndSmall' => 'CO'][$type['descr']] ?? ($type['layout'] === 'triangle' ? $div : '');   // Vegas : division
        if ($arme !== '') {
            $pdf->SetXY($x + $fx * $k - 2 * $lh, $y + $fy * $k + eng_face_height($type, $diam * $k) / 2);
            $pdf->Cell(4 * $lh, $lh, $arme, 0, 0, 'C');
        }
        if ($pale) {
            $pdf->setAlpha(1);
            continue;   // pas dans la légende : aucun archer
        }
        $code = eng_face_code($type['id'], $diam, '', $div);
        $captions[$code !== '' ? $code : $diam . ' cm'] = array_merge($captions[$code !== '' ? $code : $diam . ' cm'] ?? [], $letters);
    }
    $cap = [];
    foreach ($captions as $code => $letters) { sort($letters); $cap[] = $code . ' : ' . implode(' ', array_unique($letters)); }
    return implode(' · ', $cap);
}

/**
 * Pages d'un départ du plan des blasons (plan-illustre.php) : titre, puis une butte par cible, en grille ajustée à la page.
 * Au-delà de ENG_PLAN_MAX cibles, le départ continue sur d'autres pages, avec des buttes de même taille.
 *
 * @param TCPDF $pdf Page déjà ouverte, en paysage.
 * @param int $order Numéro du départ.
 * @param array $ses ['name', 'first', 'last' (cibles du départ), 'ath' (archers par cible), 'start' (« AAAA-MM-JJ HH:MM:SS » ou ''),
 *                   'targets' => [cible => [lettre => place (TfT1, TfW1, Dist : distances en m, [] en parcours)]]].
 * @param array $types eng_face_types().
 * @param float $breakMargin Hauteur réservée au pied de page, en mm.
 */
function eng_plan_page($pdf, $order, array $ses, array $types, $breakMargin)
{
    $last = $ses['targets'] ? max($ses['last'], max(array_keys($ses['targets']))) : $ses['last'];
    $nums = $last >= $ses['first'] ? range($ses['first'], $last) : [];
    $nArch = array_sum(array_map('count', $ses['targets']));

    if (!$nums) return;

    // Pages : au plus ENG_PLAN_MAX cibles, réparties également (38 cibles → 10, 10, 9, 9).
    $pages = array_chunk($nums, (int) ceil(count($nums) / ceil(count($nums) / ENG_PLAN_MAX)));
    $left = $pdf->getSideMargin();
    $width = $pdf->getPageWidth() - 2 * $left;
    $gap = 3; $headH = 5.5; $capH = 6;
    $side = $cols = $cellW = $fs = 0;

    foreach ($pages as $p => $page) {
        if ($p > 0) $pdf->AddPage();

        // Titre du départ.
        $pdf->SetTextColor(0);
        $pdf->SetFont($pdf->FontStd, 'B', 13);
        $title = 'Plan des blasons — Départ ' . $order . ($ses['name'] !== '' ? ' · ' . $ses['name'] : '');
        if ($ses['start'] !== '' && substr($ses['start'], 0, 4) !== '0000') {
            $title .= ' · ' . date('d/m/Y H:i', strtotime($ses['start']));
        }
        $info = count($nums) . ' cibles · ' . $nArch . ' archer' . ($nArch > 1 ? 's' : '');
        if (count($pages) > 1) $info = 'cibles ' . reset($page) . ' à ' . end($page) . ' (page ' . ($p + 1) . '/' . count($pages) . ') · ' . $info;
        $pdf->Cell($width * 0.6, 7, $title, 0, 0, 'L');
        $pdf->SetFont($pdf->FontStd, '', 9);
        $pdf->Cell($width * 0.4, 7, $info, 0, 1, 'R');
        $top = $pdf->GetY() + 2;

        // Grille, calculée sur la première page (la plus remplie) et gardée pour les suivantes : le nombre de
        // colonnes qui donne les plus grandes buttes.
        if ($p === 0) {
            $bottom = $pdf->getPageHeight() - $breakMargin - 2;
            $best = [1, 0];
            for ($c = 1; $c <= count($page); $c++) {
                $rows = (int) ceil(count($page) / $c);
                $sd = min(($width - ($c - 1) * $gap) / $c, ($bottom - $top - ($rows - 1) * $gap) / $rows - $headH - $capH);
                if ($sd > $best[1]) $best = [$c, $sd];
            }
            [$cols, $side] = $best;
            $cellW = ($width - ($cols - 1) * $gap) / $cols;
            $fs = max(7, min(10, $side / 5));   // taille du texte, en points
        }

        foreach ($page as $i => $num) {
            $x = $left + ($i % $cols) * ($cellW + $gap) + ($cellW - $side) / 2;
            $y = $top + intdiv($i, $cols) * ($side + $headH + $capH + $gap);
            $places = $ses['targets'][$num] ?? [];

            // En-tête : numéro et distance(s).
            // Distances des archers de la butte (vide en parcours) : « 18 m », « 70 m », « 50 / 30 m ».
            $dists = array_unique(array_merge([], ...array_values(array_map(function ($p) { return (array) $p->Dist; }, $places))));
            rsort($dists);
            $pdf->SetFillColor(230, 230, 230);
            $pdf->SetLineStyle(['width' => 0.2, 'color' => [0, 0, 0]]);
            $pdf->SetXY($x, $y);
            $pdf->SetFont($pdf->FontStd, 'B', $fs);
            $pdf->Cell($side * 0.55, $headH, 'Cible ' . $num, 'LTB', 0, 'L', true);
            $pdf->SetFont($pdf->FontStd, 'B', $fs);
            $pdf->Cell($side * 0.45, $headH, $dists ? implode(' / ', $dists) . ' m' : '', 'RTB', 0, 'R', true);

            // Butte : carré ; blasons s'il y a des archers.
            $by = $y + $headH;
            $faces = eng_butte_faces($places, $types, $ses['ath'] ?? 4);
            if ($faces) $pdf->SetFillColor(250, 246, 232);
            $pdf->Rect($x, $by, $side, $side, $faces ? 'DF' : 'D');
            $cap = eng_draw_butte($pdf, $x, $by, $side, $faces, $fs);
            $pdf->SetFont($pdf->FontStd, 'B', $fs * 1.05);
            $pdf->SetXY($x, $by + $side);
            $pdf->Cell($side, $capH, $cap, 0, 0, 'C', false, '', 1);
        }
    }
}

/**
 * Départs et archers placés, pour les plans des blasons et de terrain.
 *
 * Distances de chaque catégorie (Participants › Distances) : toutes celles du concours (deux pour un TAE
 * 2 × 70 m ou un 50 + 30 m), en mètres (TdDist), sinon tirées du libellé (Td « 15m-1 », niveaux FFTA) ; la
 * règle de classes la plus précise l'emporte. Disciplines de parcours (campagne, nature, 3D : ToElabTeam 1 ou 2) :
 * pas de distance, elle change à chaque cible.
 *
 * @param int $tourId Compétition.
 * @param int $scope Un départ, ou 0 pour tous ceux qui ont au moins un archer placé.
 * @return array [départs, types de blason (eng_face_types)] ; départ : voir eng_plan_page().
 */
function eng_plan_load($tourId, $scope)
{
    $sessions = [];
    $rs = safe_r_sql("SELECT SesOrder, SesName, SesTar4Session, SesFirstTarget, SesAth4Target,
            (SELECT MIN(CONCAT(DiDay, ' ', DiStart)) FROM DistanceInformation
                WHERE DiTournament = SesTournament AND DiSession = SesOrder AND DiType = 'Q' AND DiDay > 0) AS Start
        FROM Session WHERE SesTournament = " . StrSafe_DB($tourId) . " AND SesType = 'Q'"
        . ($scope ? " AND SesOrder = " . intval($scope) : '') . " ORDER BY SesOrder");
    while ($r = safe_fetch($rs)) {
        $first = max(1, intval($r->SesFirstTarget));
        $sessions[intval($r->SesOrder)] = ['name' => (string) $r->SesName, 'first' => $first,
            'last' => $first + max(0, intval($r->SesTar4Session)) - 1, 'ath' => intval($r->SesAth4Target) ?: 4, 'start' => (string) $r->Start, 'targets' => []];
    }

    $to = safe_fetch(safe_r_sql("SELECT ToType, ToNumDist, ToElabTeam FROM Tournament WHERE ToId = " . StrSafe_DB($tourId)));
    $distRules = [];
    if ($to && !in_array(intval($to->ToElabTeam), [1, 2], true)) {
        $rs = safe_r_sql("SELECT * FROM TournamentDistances WHERE TdTournament = " . StrSafe_DB($tourId)
            . " AND TdType = " . intval($to->ToType) . " ORDER BY LENGTH(TdClasses) DESC");
        while ($r = safe_fetch_assoc($rs)) {
            $d = [];
            for ($i = 1; $i <= max(1, min(8, intval($to->ToNumDist))); $i++) {
                $m = intval($r['TdDist' . $i]) ?: intval($r['Td' . $i]);
                if ($m > 0 && !in_array($m, $d, true)) $d[] = $m;
            }
            $like = '/^' . strtr(preg_quote($r['TdClasses'], '/'), ['%' => '.*', '_' => '.']) . '$/i';
            $distRules[] = [$like, $d];
        }
    }

    // Archers placés : blason (type, diamètre) et distances de chaque place.
    $typeIds = [];
    $rs = safe_r_sql("SELECT QuSession, QuTarget, QuLetter, TfT1, TfW1, TfName, TRIM(EnDivision) AS EnDiv, CONCAT(TRIM(EnDivision), TRIM(EnClass)) AS Cat
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        LEFT JOIN TargetFaces ON TfTournament = EnTournament AND TfId = EnTargetFace
        WHERE EnTournament = " . StrSafe_DB($tourId) . " AND EnAthlete = 1 AND QuSession > 0 AND QuTarget > 0"
        . ($scope ? " AND QuSession = " . intval($scope) : ''));
    while ($r = safe_fetch($rs)) {
        $s = intval($r->QuSession);
        if (!isset($sessions[$s])) continue;
        $r->Dist = [];
        foreach ($distRules as [$like, $d]) {
            if (preg_match($like, $r->Cat)) { $r->Dist = $d; break; }
        }
        $sessions[$s]['targets'][intval($r->QuTarget)][$r->QuLetter] = $r;
        if ($r->TfT1) $typeIds[] = intval($r->TfT1);
    }
    $types = eng_face_types($typeIds);

    if (!$scope) $sessions = array_filter($sessions, function ($s) { return $s['targets']; });
    return [$sessions, $types];
}

/**
 * Pages d'un départ du plan de terrain : vue de dessus, pas de tir en bas, chaque cible à sa distance
 * (graduations tous les 10 m, plus une ligne à chaque autre distance utilisée : 18 m…), cibles réparties
 * régulièrement sur la largeur, numéro sous le pas de tir, au plus ENG_TERRAIN_MAX cibles par page (le départ continue
 * sur d'autres pages, même échelle). Version simplifiée, sur une page : les cibles consécutives à la même distance et
 * aux mêmes blasons forment une bande (« Cibles 1 à 30 · 70 m »). Cible sans archer : grisée, à la distance de la cible qui la précède sur le pas
 * de tir (de la suivante pour les premières). Plan détaillé : lettres des archers, CL / CO, blasons de chaque butte
 * en légende. En bas, le nombre de buttes par distance. Une butte = une distance : la plus longue de ses archers (première distance du concours).
 *
 * @param TCPDF $pdf Page déjà ouverte, en paysage.
 * @param int $order Numéro du départ.
 * @param array $ses Départ (eng_plan_load).
 * @param array $types eng_face_types().
 * @param float $breakMargin Hauteur réservée au pied de page, en mm.
 * @param bool $simple Version simplifiée (cibles regroupées) ; sinon une butte par cible.
 */
function eng_terrain_page($pdf, $order, array $ses, array $types, $breakMargin, $simple = false)
{
    $last = $ses['targets'] ? max($ses['last'], max(array_keys($ses['targets']))) : $ses['last'];
    $nums = $last >= $ses['first'] ? range($ses['first'], $last) : [];
    $nArch = array_sum(array_map('count', $ses['targets']));
    $left = $pdf->getSideMargin();
    $width = $pdf->getPageWidth() - 2 * $left;

    // Distance de chaque butte (0 : sans distance connue), puis celle où dessiner une cible vide : la précédente
    // sur le pas de tir, sinon la suivante.
    $dist = $at = [];
    foreach ($nums as $num) {
        $d = 0;
        foreach ($ses['targets'][$num] ?? [] as $p) $d = max($d, intval(((array) $p->Dist)[0] ?? 0));
        $dist[$num] = $d;
    }
    $prev = null;
    foreach ($nums as $num) {
        if (!empty($ses['targets'][$num])) $prev = $dist[$num];
        $at[$num] = !empty($ses['targets'][$num]) ? $dist[$num] : $prev;
    }
    $next = 0;
    foreach (array_reverse($nums) as $num) {
        if (!empty($ses['targets'][$num])) $next = $dist[$num];
        elseif ($at[$num] === null) $at[$num] = $next;
    }
    // Graduations : tous les 10 m jusqu'à la distance la plus longue, et chaque distance utilisée (tout à 18 m :
    // 10 et 18 m seulement). Sans distance connue : 30 m.
    $dmax = max($dist ?: [0]) ?: 30;
    $lines = [];
    for ($m = 10; $m <= $dmax; $m += 10) $lines[] = $m;
    foreach ($dist as $d) if ($d > 0 && !in_array($d, $lines, true)) $lines[] = $d;

    // Récapitulatif du départ : buttes par distance, de la plus loin à la plus près.
    $count = [];
    foreach ($dist as $num => $d) if (!empty($ses['targets'][$num])) $count[$d] = ($count[$d] ?? 0) + 1;
    krsort($count);
    $parts = [];
    foreach ($count as $d => $n) $parts[] = ($d > 0 ? $d . ' m' : 'distance inconnue') . ' : ' . $n . ' butte' . ($n > 1 ? 's' : '');
    $free = count($nums) - array_sum($count);
    if ($free) $parts[] = 'libre' . ($free > 1 ? 's' : '') . ' : ' . $free;

    // Version simplifiée : groupes de cibles semblables, sur une page. Sinon une butte par cible, au plus
    // ENG_TERRAIN_MAX par page, réparties également (45 cibles → 23, 22).
    $pages = $simple || !$nums ? [$nums] : array_chunk($nums, (int) ceil(count($nums) / ceil(count($nums) / ENG_TERRAIN_MAX)));
    $per = count($pages[0]);
    foreach ($pages as $pg => $page) {
        if ($pg > 0) $pdf->AddPage();

        // Titre du départ.
        $pdf->SetTextColor(0);
        $pdf->SetFont($pdf->FontStd, 'B', 13);
        $title = 'Plan de terrain — Départ ' . $order . ($ses['name'] !== '' ? ' · ' . $ses['name'] : '');
        if ($ses['start'] !== '' && substr($ses['start'], 0, 4) !== '0000') {
            $title .= ' · ' . date('d/m/Y H:i', strtotime($ses['start']));
        }
        $info = count($nums) . ' cibles · ' . $nArch . ' archer' . ($nArch > 1 ? 's' : '');
        if (count($pages) > 1) $info = 'cibles ' . reset($page) . ' à ' . end($page) . ' (page ' . ($pg + 1) . '/' . count($pages) . ') · ' . $info;
        $pdf->Cell($width * 0.6, 7, $title, 0, 0, 'L');
        $pdf->SetFont($pdf->FontStd, '', 9);
        $pdf->Cell($width * 0.4, 7, $info, 0, 1, 'R');
        if (!$page) return;

        // Zone du terrain : échelle à gauche, numéros et récapitulatif sous le pas de tir. Largeur d'une cible
        // calculée sur la première page (la plus remplie), gardée pour les suivantes ; au-dessus de la cible la plus
        // loin, la place de sa butte et de ses lettres.
        $scaleW = 14;
        $x0 = $left + $scaleW;
        $plotW = $width - $scaleW;
        $yTop = $pdf->GetY() + 8;
        $yBottom = $pdf->getPageHeight() - $breakMargin - 10;   // récapitulatif
        $yBase = $yBottom - 6;                                   // pas de tir, numéros dessous
        $sw = $plotW / $per;                                     // largeur d'une cible
        $sq = min($sw * 0.82, 26, ($yBase - $yTop) / 4);         // côté d'une butte
        $ppm = ($yBase - $yTop - $sq / 2 - 4) / $dmax;           // mm par mètre
        $fs = max(6, min(9, $sw * 1.6));
        $fl = max(6, min(10, $sq / 2));                           // lettres et légende des buttes

        // Graduations.
        $pdf->SetTextColor(0);
        foreach ($lines as $m) {
            $y = $yBase - $m * $ppm;
            $round = $m % 10 === 0;
            $pdf->SetLineStyle(['width' => $round ? 0.15 : 0.25, 'color' => $round ? [190, 190, 190] : [120, 120, 120], 'dash' => '1,1.5']);
            $pdf->Line($x0, $y, $x0 + $plotW, $y);
            $pdf->SetFont($pdf->FontStd, $round ? '' : 'B', 8);
            $pdf->SetXY($left, $y - 2);
            $pdf->Cell($scaleW - 1.5, 4, $m . ' m', 0, 0, 'R');
        }
        // Pas de tir.
        $pdf->SetLineStyle(['width' => 0.6, 'color' => [0, 0, 0], 'dash' => 0]);
        $pdf->Line($x0, $yBase, $x0 + $plotW, $yBase);
        $pdf->SetFont($pdf->FontStd, 'B', 7);
        $pdf->SetXY($left, $yBase - 2);
        $pdf->Cell($scaleW - 1.5, 4, 'pas de tir', 0, 0, 'R', false, '', 1);

        if ($simple) {
            // Version simplifiée : les cibles consécutives à la même distance, avec les mêmes blasons (ou toutes
            // libres), forment un groupe : une bande à sa distance (« Cibles 1 à 30 · 70 m · 122 ») avec un seul
            // dessin de butte, un couloir teinté jusqu'au pas de tir et une accolade « 1 – 30 » sous le pas de tir.
            $groups = [];
            foreach ($page as $i => $num) {
                $places = $ses['targets'][$num] ?? [];
                // Blasons à poser, places libres comprises (un blason pâle se pose aussi) : une butte à 3 archers et
                // une à 2 archers sur les mêmes blasons font partie du même groupe.
                // Places libres dessinées pleines ; 8e élément : place libre d'origine, pour ne pas mettre son blason dans la description.
                $faces = $places ? array_map(function ($f) { $f[7] = $f[5]; $f[5] = false; $f[6] = $f[6] ?? ''; return $f; }, eng_butte_faces($places, $types, $ses['ath'] ?? 4)) : [];
                // Même groupe : même distance et mêmes blasons des archers (« 80 (CO) », « V40 (CL) »…), même s'il manque
                // des archers sur une cible (demande de l'utilisateur : pas de coupure pour une place vide). Dessin du
                // groupe : la butte la plus remplie.
                $codes = [];
                foreach ($faces as $f) if (empty($f[7])) $codes[eng_face_code($f[0]['id'], $f[1], $f[1] . ' cm', $f[6] ?? '')] = true;
                ksort($codes);
                $filled = count(array_filter($faces, function ($f) { return empty($f[7]); }));
                $sig = $places ? 'o|' . $dist[$num] . '|' . implode('/', array_keys($codes)) : 'v|' . $at[$num];
                $g = count($groups) - 1;
                if ($g >= 0 && $groups[$g]['sig'] === $sig) {
                    $groups[$g]['nums'][] = $num;
                    $groups[$g]['i2'] = $i;
                    if ($filled > $groups[$g]['filled']) { $groups[$g]['faces'] = $faces; $groups[$g]['filled'] = $filled; }
                    continue;
                }
                $groups[] = ['sig' => $sig, 'nums' => [$num], 'i1' => $i, 'i2' => $i, 'faces' => $faces, 'filled' => $filled, 'd' => $at[$num]];
            }
            $bh = min(7 * $ppm, 14);   // hauteur d'une bande
            foreach ($groups as $g) {
                $full = (bool) $g['faces'];
                $gx1 = $x0 + $g['i1'] * $sw + 0.4;
                $gw = ($g['i2'] - $g['i1'] + 1) * $sw - 0.8;
                $y = $g['d'] > 0 ? $yBase - $g['d'] * $ppm : $yBase - $bh / 2 - 0.3;
                $a = reset($g['nums']); $b = end($g['nums']);
                if ($g['d'] > 0) {   // couloir teinté du pas de tir à la bande
                    $pdf->setAlpha(0.13);
                    $pdf->SetFillColor(...($full ? [0, 90, 170] : [150, 150, 150]));
                    $pdf->Rect($gx1, $y + $bh / 2, $gw, $yBase - $y - $bh / 2, 'F');
                    $pdf->setAlpha(1);
                }
                $pdf->SetLineStyle(['width' => $full ? 0.3 : 0.2, 'color' => $full ? [0, 0, 0] : [150, 150, 150], 'dash' => 0]);
                $pdf->SetFillColor(...($full ? [250, 246, 232] : [225, 225, 225]));
                $pdf->Rect($gx1, $y - $bh / 2, $gw, $bh, 'DF');
                // Description : « Cibles 15 à 17 · 60 m · 122 », dans la bande à droite de la butte quand elle y tient
                // (lisible) ; sinon, pour un groupe à une distance, À LA VERTICALE dans son couloir (de bas en haut,
                // centrée), butte seule au centre de la bande (demande de l'utilisateur : une cible seule restait
                // illisible). Sans distance et trop longue : sous la bande, comme avant.
                $codes = [];
                foreach ($g['faces'] as $f) if (!$f[5] && empty($f[7])) $codes[eng_face_code($f[0]['id'], $f[1], $f[1] . ' cm', $f[6] ?? '')] = true;
                $line1 = ($full ? (count($g['nums']) > 1 ? 'Cibles ' : 'Cible ') : (count($g['nums']) > 1 ? 'Libres ' : 'Libre '))
                    . (count($g['nums']) > 1 ? $a . ' à ' . $b : $a);
                $line2 = implode(' · ', array_filter([$g['d'] > 0 && $full ? $g['d'] . ' m' : '', implode(' / ', array_keys($codes))]));
                $label = $line1 . ($line2 !== '' ? ' · ' . $line2 : '');
                $s = min($bh - 1, $gw - 1);
                $fsz = min(10, max(6, $bh * 0.75));
                $pdf->SetFont($pdf->FontStd, 'B', $fsz);
                $tx = $full ? $gx1 + $s + 2 : $gx1 + 1;
                $inside = $pdf->GetStringWidth($label) <= $gx1 + $gw - $tx - 1;
                $vertical = !$inside && $g['d'] > 0;
                if ($vertical) {
                    $pdf->SetTextColor(...($full ? [0, 0, 0] : [110, 110, 110]));
                    eng_terrain_vertical_label($pdf, $gx1, $gw, $y + $bh / 2 + 1, $yBase - 1, $line1, $line2);
                }
                if ($full) {
                    $bx = $inside ? $gx1 + 0.5 : $gx1 + ($gw - $s) / 2;
                    $kk = $s / ENG_BUTTE;
                    foreach ($g['faces'] as [$type, $diam, $fx, $fy, $letters, $pale]) {
                        if ($pale) $pdf->setAlpha(0.3);
                        eng_draw_face($pdf, $bx + $fx * $kk, $y - $s / 2 + $fy * $kk, $type, $diam * $kk);
                        if ($pale) $pdf->setAlpha(1);
                    }
                }
                $pdf->SetTextColor(...($full ? [0, 0, 0] : [110, 110, 110]));
                if ($inside) {
                    $pdf->SetXY($tx, $y - $bh / 2);
                    $pdf->Cell($gx1 + $gw - $tx - 1, $bh, $label, 0, 0, $full ? 'L' : 'C');
                } elseif (!$vertical && ($full || $g['d'] > 0)) {
                    // Pas plus large que la bande (les voisines ont leur texte) : ligne trop longue coupée à chaque « · ».
                    $pdf->SetFont($pdf->FontStd, 'B', 7.5);
                    $rows = [];
                    foreach (array_filter([$line1, $line2]) as $txt) {
                        $rows = array_merge($rows, $pdf->GetStringWidth($txt) <= $gw ? [$txt] : explode(' · ', $txt));
                    }
                    foreach ($rows as $l => $txt) {
                        $pdf->SetXY($gx1, $y + $bh / 2 + 0.6 + $l * 3.3);
                        $pdf->Cell($gw, 3.3, $txt, 0, 0, 'C', false, '', 1);
                    }
                }
                $pdf->SetTextColor(0);
                // Sous le pas de tir : accolade et « 1 – 30 », ou le numéro seul.
                $pdf->SetFont($pdf->FontStd, 'B', 8);
                if (count($g['nums']) > 1) {
                    $yb = $yBase + 1.2;
                    $pdf->SetLineStyle(['width' => 0.3, 'color' => [0, 0, 0], 'dash' => 0]);
                    $pdf->Line($gx1 + 0.3, $yb, $gx1 + $gw - 0.3, $yb);
                    $pdf->Line($gx1 + 0.3, $yb - 0.8, $gx1 + 0.3, $yb);
                    $pdf->Line($gx1 + $gw - 0.3, $yb - 0.8, $gx1 + $gw - 0.3, $yb);
                    $pdf->SetXY($gx1, $yb + 0.3);
                    $pdf->Cell($gw, 3.5, $a . ' – ' . $b, 0, 0, 'C', false, '', 1);
                } else {
                    $pdf->SetXY($gx1, $yBase + 0.8);
                    $pdf->Cell($gw, 3.5, (string) $a, 0, 0, 'C', false, '', 1);
                }
            }
        } else foreach ($page as $i => $num) {
            $cx = $x0 + ($i + 0.5) * $sw;
            $places = $ses['targets'][$num] ?? [];
            // Numéro sous le pas de tir.
            $pdf->SetTextColor(0);
            $pdf->SetFont($pdf->FontStd, 'B', $fs);
            $pdf->SetXY($cx - $sw / 2, $yBase + 0.8);
            $pdf->Cell($sw, $fs * 0.45, (string) $num, 0, 0, 'C', false, '', 1);
            // Centre de la butte à sa distance ; sans distance : posée sur le pas de tir.
            $y = $at[$num] > 0 ? $yBase - $at[$num] * $ppm : $yBase - $sq / 2 - 0.3;
            if ($at[$num] > 0) {   // couloir de tir : du pas de tir à la butte
                $pdf->SetLineStyle(['width' => 0.15, 'color' => $places ? [120, 120, 120] : [200, 200, 200], 'dash' => '0.6,1']);
                $pdf->Line($cx, $yBase, $cx, $y + $sq / 2);
            }
            if (!$places) {   // sans archer : grisée
                $pdf->SetFillColor(225, 225, 225);
                $pdf->SetLineStyle(['width' => 0.2, 'color' => [150, 150, 150], 'dash' => 0]);
                $pdf->Rect($cx - $sq / 2, $y - $sq / 2, $sq, $sq, 'DF');
                continue;
            }
            $pdf->SetLineStyle(['width' => 0.25, 'color' => [0, 0, 0], 'dash' => 0]);
            $pdf->SetFillColor(250, 246, 232);
            $pdf->Rect($cx - $sq / 2, $y - $sq / 2, $sq, $sq, 'DF');
            // Blasons, lettres, CL / CO ; sous la butte, sur fond blanc (le couloir passe derrière) : « 40 : A B C ».
            $cap = eng_draw_butte($pdf, $cx - $sq / 2, $y - $sq / 2, $sq, eng_butte_faces($places, $types, $ses['ath'] ?? 4), $fl);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont($pdf->FontStd, 'B', $fl);
            $pdf->SetXY($cx - $sw / 2, $y + $sq / 2 + 0.3);
            $pdf->Cell($sw, $fl * 0.45, $cap, 0, 0, 'C', true, '', 1);
        }
        $pdf->SetLineStyle(['width' => 0.2, 'color' => [0, 0, 0], 'dash' => 0]);

        // Récapitulatif du départ entier, sur chaque page.
        $pdf->SetTextColor(0);
        $pdf->SetFont($pdf->FontStd, 'B', 10);
        $pdf->SetXY($left, $yBottom + 1);
        $pdf->Cell($width, 6, implode('   ·   ', $parts), 0, 0, 'C');
    }
}
