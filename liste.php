<?php
/**
 * liste.php — GREFFE : liste papier des archers et de ce qu'ils doivent (PDF).
 *
 *   ?depart=all     une seule liste, tous départs confondus (défaut)
 *   ?depart=each    une liste par départ (une page par départ), puis les non placés
 *   ?depart=<n>     la liste d'un départ
 *   ?only=unpaid    seulement les archers qui ont encore quelque chose à régler (défaut : tous)
 *   ?sort=club      tri par club puis nom (défaut : nom)
 *
 * Par départ, un archer figure au départ où il règle, son premier départ ; ses départs suivants
 * le rappellent dans un encadré « déjà attendu » (lib/report.php, eng_greffe_list). Une colonne
 * par moyen de paiement, vide pour cocher le règlement à la main ; un paiement déjà enregistré y
 * porte sa date, dans la colonne de son moyen.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/accounts.php';
require_once __DIR__ . '/lib/report.php';
require_once __DIR__ . '/lib/pdf.php';

$tour     = eng_tournament();
$methods  = eng_methods();
$accounts = eng_load_accounts($ENG_TOUR, eng_load_config());

$depart = (string) ($_GET['depart'] ?? 'all');
$scope  = $depart === 'each' ? 'each' : (ctype_digit($depart) && (int) $depart >= 1 && (int) $depart <= $tour->Sessions ? (int) $depart : 'all');
$only   = ($_GET['only'] ?? '') === 'unpaid' ? 'unpaid' : 'all';
$sort   = ($_GET['sort'] ?? '') === 'club' ? 'club' : 'name';

// Noms des départs (« Samedi matin »…) quand ils sont saisis dans IANSEO.
$sesNames = [];
$rs = safe_r_sql("SELECT SesOrder, SesName FROM Session WHERE SesTournament = " . StrSafe_DB($ENG_TOUR) . " AND SesType = 'Q'");
while ($r = safe_fetch($rs)) $sesNames[intval($r->SesOrder)] = trim((string) $r->SesName);

/** Titre d'une section : « Tous les départs », « Départ 2 — Samedi après-midi », « Archers non placés ». */
function eng_list_title($session, array $names)
{
    if ($session === null) return 'Tous les départs';
    if ($session === 0) return 'Archers non placés';
    return 'Départ ' . $session . (($names[$session] ?? '') !== '' ? ' — ' . $names[$session] : '');
}

/** Ce qui reste à régler, en clair : montant, « Réglé », « Exonéré », ou « — » (rien de dû, rien payé). */
function eng_list_left(array $a)
{
    if (in_array($a['status'], ['waived', 'exempt'], true)) return 'Exonéré';
    $left = eng_account_amounts($a)['left'];
    if ($left > 0) return eng_pdf_money($left);
    return $a['payment'] ? 'Réglé' : '—';
}

/**
 * Cible(s) d'un archer, comme la colonne de la page Paiements : « 3B », « 3B, 12A » dans l'ordre des départs ;
 * sur la feuille d'un départ, seulement sa cible à ce départ. « — » : pas encore de cible.
 */
function eng_list_target(array $a, $session)
{
    if ($session) {
        foreach ($a['entries'] as $e) {
            if (intval($e['QuSession']) === $session) return ($e['Target'] ?? '') !== '' ? (string) $e['Target'] : '—';
        }
        return '—';
    }
    return str_replace('?', '—', eng_targets_text($a));
}

/**
 * Colonnes des moyens de paiement : vides si quelque chose reste dû (à cocher à la main), sinon la
 * date du paiement dans la colonne de son moyen.
 */
function eng_list_paid(array $a, array $methods)
{
    $cells = array_fill_keys(array_keys($methods), '');
    $p = $a['payment'];
    if ($p && eng_account_amounts($a)['left'] <= 0 && isset($cells[$p['EpMethod']])) {
        $cells[$p['EpMethod']] = eng_local_time($p['EpCreated'], 'd/m');
    }
    return array_values($cells);
}

$sections = eng_greffe_list($accounts, $scope, $only, $sort, $tour->Sessions);
$printed = eng_local_time(eng_db_now(), 'd/m/Y à H:i');

$pdf = eng_pdf_new('Greffe - Liste des archers');
foreach ($sections as $k => $sec) {
    if ($k > 0) {
        $pdf->startPageGroup();   // pagination propre à chaque départ
        $pdf->AddPage();
    }
    $pdf->SetFont($pdf->FontStd, 'B', 14);
    $pdf->Cell(eng_pdf_width($pdf), 8, 'Liste du greffe — ' . eng_list_title($sec['session'], $sesNames), 0, 1, 'L');
    $pdf->SetFont($pdf->FontStd, '', 8);
    $n = count($sec['rows']);
    $pdf->MultiCell(eng_pdf_width($pdf), 4, 'Édité le ' . $printed . ' · ' . $n . ' ' . eng_unit($n)
        . ($only === 'unpaid' ? ' ayant un reste à régler' : '') . ' · tri par ' . ($sort === 'club' ? 'club' : 'nom')
        . ($sec['session'] ? (eng_unit(1) === 'archer' ? ' · chaque archer figure à son premier départ, où il règle' : '') : '')
        . "\nÉtat à la date d'édition : les paiements enregistrés ensuite n'y figurent pas.", 0, 'L');
    $pdf->SetY($pdf->GetY() + 2);

    if (!$sec['rows']) {
        $pdf->SetFont($pdf->FontStd, 'I', 9);
        $pdf->Cell(eng_pdf_width($pdf), 8, (eng_unit(1) === 'archer' ? 'Aucun archer' : 'Aucune équipe') . ' à régler à ce départ.', 0, 1, 'L');
    } else {
        $rows = [];
        $team = eng_unit(1) === 'équipe';
        foreach ($sec['rows'] as $a) {
            if ($team) {
                // Équipe TDM : son nom (qui dit déjà le club), ses archers à la ligne, leurs licences.
                $rows[] = array_merge([
                    $a['n'] === 0 ? eng_account_label($a) : $a['name'] . "\n" . eng_team_members_text($a),
                    implode("\n", array_column($a['team']['members'] ?? [], 'code')),
                    eng_sessions_text($a),
                    eng_list_target($a, $sec['session']),
                    $a['team']['cat_name'] ?? '',
                    eng_pdf_money($a['due']),
                    eng_list_left($a),
                ], eng_list_paid($a, $methods));
                continue;
            }
            $rows[] = array_merge([
                eng_account_label($a),
                $a['code'],
                trim($a['club_name'] . ($a['club_code'] !== '' ? ' (' . $a['club_code'] . ')' : '')),
                eng_sessions_text($a),
                eng_list_target($a, $sec['session']),
                implode(' / ', $a['cats']),
                eng_pdf_money($a['due']),
                eng_list_left($a),
            ], eng_list_paid($a, $methods));
        }
        $cols = $team
            ? [['Équipe', 32, 'L'], ['Licence', 13, 'L'], ['Départ', 7, 'C'], ['Cible', 7, 'C'], ['Catégorie', 16, 'L'], ['Dû', 9, 'R'], ['Reste', 9, 'R']]
            : [['Archer', 21, 'L'], ['Licence', 10, 'L'], ['Club', 18, 'L'], ['Départ(s)', 8, 'C'],
               [$sec['session'] ? 'Cible' : 'Cible(s)', 8, 'C'], ['Catégorie', 11, 'L'], ['Dû', 9, 'R'], ['Reste', 9, 'R']];
        $short = ['cb' => 'CB'];   // « Carte bancaire » ne tient pas dans une colonne étroite
        foreach ($methods as $key => $label) $cols[] = [$short[$key] ?? $label, 8, 'C'];
        eng_pdf_table($pdf, $cols, $rows,
            array_merge(['Total : ' . $n . ' ' . eng_unit($n)], array_fill(0, count($cols) - 3 - count($methods), ''), [eng_pdf_money($sec['due']), eng_pdf_money($sec['left'])], array_fill(0, count($methods), '')), 'C');
    }

    if ($sec['also']) {
        eng_pdf_section($pdf, 'Aussi à ce départ, déjà attendus à un départ précédent', 12);
        $pdf->SetFont($pdf->FontStd, 'I', 8);
        $pdf->MultiCell(eng_pdf_width($pdf), 4, 'Ils règlent à leur premier départ : vérifier avant d\'encaisser, pour ne pas faire payer deux fois.', 0, 'L');
        $pdf->SetY($pdf->GetY() + 1);
        $rows = [];
        foreach ($sec['also'] as $x) {
            $a = $x['account'];
            $rows[] = [eng_account_label($a), $a['code'],
                       trim($a['club_name'] . ($a['club_code'] !== '' ? ' (' . $a['club_code'] . ')' : '')),
                       eng_list_target($a, $sec['session']), 'Départ ' . $x['first'], eng_list_left($a)];
        }
        eng_pdf_table($pdf, [['Archer', 25, 'L'], ['Licence', 10, 'L'], ['Club', 22, 'L'], ['Cible', 8, 'C'], ['Attendu au', 12, 'L'], ['Reste', 12, 'R']], $rows, null, 'C');
    }
}

$stamp = preg_replace('/\D/', '', substr(eng_db_now(), 0, 16));
$what = $scope === 'all' ? 'tous-departs' : ($scope === 'each' ? 'par-depart' : 'depart-' . $scope);
$pdf->Output('greffe_liste_' . $what . '_' . $stamp . '.pdf', 'I');
