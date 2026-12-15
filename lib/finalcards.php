<?php
/**
 * lib/finalcards.php — GREFFE : feuilles de marque complétées des phases finales (individuel et équipes).
 *
 * La feuille est celle d'IANSEO (Phases finales › Impression des feuilles de marque, « une feuille par match »,
 * Final/Individual/PDFScoreMatch.php et Final/Team/PDFScoreMatch.php) avec « Feuilles remplies » : feuilles-finales-pdf.php
 * l'appelle avec les épreuves et la phase choisies. Le module ajoute l'état de chaque phase et ne sort que les phases
 * terminées, comme il ne sort que les départs de qualification entièrement saisis.
 *
 * Lecture seule. Préfixe : eng_fc_.
 */

/**
 * État d'une phase d'une épreuve. Fonction pure.
 *
 * Un match compte quand ses deux adversaires sont connus (pas les exemptés, ni les matchs pas encore atteints). Une
 * phase dont tous les matchs ont un vainqueur est terminée ; si aucun n'a de flèche saisie, elle a été tirée sur
 * feuilles papier (vainqueurs ou totaux saisis à la main) : pas de feuille à sortir, comme un départ sur papier. Seules
 * les flèches des volées comptent : un barrage seul saisi flèche par flèche ne fait pas une feuille.
 *
 * @param int $matches Matchs aux deux adversaires connus.
 * @param int $decided Ceux qui ont un vainqueur.
 * @param int $withArrows Ceux qui ont au moins une flèche saisie.
 * @return string 'complete' (feuilles disponibles), 'paper', 'pending' (matchs en cours ou à tirer), 'empty' (aucun match).
 */
function eng_fc_phase_status($matches, $decided, $withArrows)
{
    if ($matches <= 0) return 'empty';
    if ($decided < $matches) return 'pending';
    return $withArrows > 0 ? 'complete' : 'paper';
}

/**
 * Épreuves retenues pour une impression : celles où chaque phase demandée est terminée (ou n'a aucun match) et
 * au moins une a ses feuilles. Fonction pure.
 *
 * @param array $events eng_fc_summary()['events'].
 * @param string[] $codes Épreuves demandées.
 * @param int[] $phases Phases demandées.
 * @return string[] Codes retenus, dans l'ordre de $events.
 */
function eng_fc_printable(array $events, array $codes, array $phases)
{
    $out = [];
    foreach ($events as $code => $ev) {
        if (!in_array((string) $code, array_map('strval', $codes), true)) continue;
        $any = false;
        $ok  = true;
        foreach ($phases as $p) {
            $st = $ev['phases'][(int) $p]['status'] ?? 'empty';
            if ($st === 'complete') $any = true;
            elseif ($st !== 'empty') $ok = false;
        }
        if ($ok && $any) $out[] = (string) $code;
    }
    return $out;
}

/**
 * Phases demandées par une requête : une phase (0 = finale or, 1 = petite finale, 2 = demi…), « 1,0 » pour les
 * deux finales ensemble, ou « all » pour toutes les phases de la compétition. Fonction pure.
 *
 * Toutes les phases : une épreuve n'est imprimée que si toutes ses phases jouées sont terminées
 * (eng_fc_printable()), sinon la feuille d'un match en cours se glisserait dans le lot.
 *
 * @param mixed $raw
 * @param int[] $known Phases de la compétition (pour « all »), de la première à la finale.
 * @return int[] Vide si la valeur n'est pas reconnue.
 */
function eng_fc_parse_phases($raw, array $known = [])
{
    $raw = is_scalar($raw) ? trim((string) $raw) : '';
    if ($raw === 'all') return array_values(array_map('intval', $known));
    if ($raw === '1,0') return [1, 0];
    return ctype_digit($raw) && (int) $raw <= 128 ? [(int) $raw] : [];
}

/**
 * Fichiers de l'archive ZIP : un par épreuve (toutes ses phases terminées), ou un par épreuve et par phase terminée.
 * Les phases en cours ou sur papier n'y sont pas. Fonction pure (eng_sc_ascii() de lib/scorecards.php).
 *
 * Un fichier ne porte qu'une épreuve : la feuille d'IANSEO croise épreuves × phases demandées, ici sans surprise.
 *
 * @param array $events eng_fc_summary()['events'].
 * @param string[] $codes Épreuves demandées.
 * @param string $mode 'event' ou 'phase'.
 * @return array nom de fichier (sans extension) => [event => code, phases => int[] de la première à la finale].
 */
function eng_fc_zip_files(array $events, array $codes, $mode)
{
    $codes = array_map('strval', $codes);
    $out = [];
    foreach ($events as $code => $ev) {
        if (!in_array((string) $code, $codes, true)) continue;
        $done = [];
        foreach ($ev['phases'] as $ph => $p) {
            if (($p['status'] ?? '') === 'complete') $done[(int) $ph] = (string) ($p['label'] ?? $ph);
        }
        if (!$done) continue;
        krsort($done);   // de la première phase à la finale
        $base = eng_sc_ascii($code) ?: 'epreuve';
        if ($mode === 'event') {
            $out[$base] = ['event' => (string) $code, 'phases' => array_keys($done)];
            continue;
        }
        $i = 0;
        foreach ($done as $ph => $label) {
            // Numéro d'ordre : les fichiers d'une épreuve se rangent de la première phase à la finale.
            $out[$base . '_' . (++$i) . '_' . (eng_sc_ascii(str_replace('/', '-', $label)) ?: $ph)] = ['event' => (string) $code, 'phases' => [$ph]];
        }
    }
    return $out;
}

/**
 * Peut-on lire les phases finales individuelles / par équipes ? (droits d'IANSEO sur ces impressions)
 *
 * @param bool $team
 * @return bool
 */
function eng_fc_allowed($team)
{
    return hasFullACL($team ? AclTeams : AclIndividuals, '', AclReadOnly);
}

/**
 * Épreuves à phases finales et état de chacune de leurs phases.
 *
 * @param bool $team Équipes (sinon individuel).
 * @return array [events => code => [name, phases => phase => [label, status, matches, decided, arrows]],
 *               phases => phase => libellé (toutes épreuves, de la première phase à la finale)].
 */
function eng_fc_summary($team)
{
    $tour = (int) $_SESSION['TourId'];
    if ($team) {
        $sql = "SELECT EvCode, EvEventName, EvFinalFirstPhase, GrPhase, f.TfMatchNo AS MatchNo,
                f.TfTeam AS A1, o.TfTeam AS A2, f.TfWinLose AS W1, o.TfWinLose AS W2,
                TRIM(CONCAT(f.TfArrowstring, o.TfArrowstring)) <> '' AS Arr
            FROM Events
            INNER JOIN TeamFinals f ON f.TfTournament = EvTournament AND f.TfEvent = EvCode AND f.TfMatchNo % 2 = 0
            INNER JOIN TeamFinals o ON o.TfTournament = f.TfTournament AND o.TfEvent = f.TfEvent AND o.TfMatchNo = f.TfMatchNo + 1
            INNER JOIN Grids ON GrMatchNo = f.TfMatchNo
            WHERE EvTournament = $tour AND EvTeamEvent != 0 AND EvFinalFirstPhase > 0
            ORDER BY EvProgr, EvCode, GrPhase DESC";
    } else {
        $sql = "SELECT EvCode, EvEventName, EvFinalFirstPhase, GrPhase, f.FinMatchNo AS MatchNo,
                f.FinAthlete AS A1, o.FinAthlete AS A2, f.FinWinLose AS W1, o.FinWinLose AS W2,
                TRIM(CONCAT(f.FinArrowstring, o.FinArrowstring)) <> '' AS Arr
            FROM Events
            INNER JOIN Finals f ON f.FinTournament = EvTournament AND f.FinEvent = EvCode AND f.FinMatchNo % 2 = 0
            INNER JOIN Finals o ON o.FinTournament = f.FinTournament AND o.FinEvent = f.FinEvent AND o.FinMatchNo = f.FinMatchNo + 1
            INNER JOIN Grids ON GrMatchNo = f.FinMatchNo
            WHERE EvTournament = $tour AND EvTeamEvent = 0 AND EvFinalFirstPhase > 0
            ORDER BY EvProgr, EvCode, GrPhase DESC";
    }
    $events = [];
    $labels = [];
    $rs = safe_r_sql($sql);
    while ($r = safe_fetch($rs)) {
        $code = (string) $r->EvCode;
        $ph   = (int) $r->GrPhase;
        if (!isset($events[$code])) $events[$code] = ['name' => get_text($r->EvEventName, '', '', true), 'phases' => []];
        if (!isset($events[$code]['phases'][$ph])) {
            $label = get_text(namePhase((int) $r->EvFinalFirstPhase, $ph) . '_Phase');
            $events[$code]['phases'][$ph] = ['label' => $label, 'matches' => 0, 'decided' => 0, 'arrows' => 0];
        }
        if ((int) $r->A1 <= 0 || (int) $r->A2 <= 0) continue;   // exempté, ou adversaire pas encore connu
        $p = &$events[$code]['phases'][$ph];
        $p['matches']++;
        if ((int) $r->W1 === 1 || (int) $r->W2 === 1) $p['decided']++;
        if ((int) $r->Arr) $p['arrows']++;
        unset($p);
    }
    safe_free_result($rs);

    foreach ($events as $code => $ev) {
        $seen = false;
        foreach ($ev['phases'] as $ph => $p) {
            $st = eng_fc_phase_status($p['matches'], $p['decided'], $p['arrows']);
            $events[$code]['phases'][$ph]['status'] = $st;
            if ($st !== 'empty') {
                $seen = true;
                $labels[$ph][$p['label']] = true;   // phases proposées : celles qui ont au moins un match
            }
        }
        // Épreuve dont aucun match n'est encore connu : rien à montrer.
        if (!$seen) unset($events[$code]);
    }
    krsort($labels);
    $phases = [];
    foreach ($labels as $ph => $names) $phases[$ph] = implode(' / ', array_keys($names));
    return ['events' => $events, 'phases' => $phases];
}
