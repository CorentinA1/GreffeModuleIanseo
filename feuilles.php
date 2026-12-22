<?php
/**
 * feuilles.php — GREFFE : toutes les feuilles de marque, à qui peut lire les qualifications. Deux volets :
 *
 * « Avant le tir » : feuilles à remplir à la main, modèle Résult'Arc (salle et TAE), qualification (marque.php) et duels
 * individuels (duels.php), aux noms des archers ou vierges.
 *
 * « Après le tir » : feuilles remplies, quand ScoreKeeper (NG, NG PRO ou NG Live) est activé sur la compétition. Deux
 * modèles à égalité, Résult'Arc et IANSEO (« toutes les distances sur une seule page », lib/scorecards.php). Le tableau n'apparaît que quand toutes les flèches de la compétition sont saisies ;
 * avant, la page dit combien de feuilles sont complètes et lesquelles manquent.
 *
 * Deux blocs : Qualification (ci-dessus) et Phases finales (individuel et équipes, lib/finalcards.php) : la feuille de
 * match d'IANSEO remplie, par épreuve et par phase, pour les phases dont tous les matchs sont joués.
 *
 * Inspiré du module « Feuilles de marque par club ou archer » de Steph. Lecture seule.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/scorecards.php';
require_once __DIR__ . '/lib/finalcards.php';
require_once __DIR__ . '/lib/participants.php';
require_once __DIR__ . '/lib/marque.php';
require_once __DIR__ . '/lib/duels.php';
require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Phases.inc.php';

/** Texte des fichiers de langue d'IANSEO, échappé (les entités déjà écrites restent telles quelles). */
function eng_sc_core_t($key, $module = 'Common')
{
    return htmlspecialchars(get_text($key, $module), ENT_QUOTES, 'UTF-8', false);
}

if (!eng_scorecards_tab()) checkFullACL(AclQualification, '', AclReadOnly);   // page d'IANSEO « droits insuffisants »
$isk       = eng_scorekeeper_on();
$format    = eng_fm_format($ENG_TOUR);
$allSessions = eng_sc_sessions();
$duels     = $format['butts'] && eng_fc_allowed(false) ? eng_du_events($ENG_TOUR) : [];
$available = eng_sc_available();
$comp      = eng_sc_competition();
$sessions  = $available ? $allSessions : [];
$summary   = ($available && !$comp['field']) ? eng_sc_summary($sessions, $comp['distances']) : null;
$pdfUrl    = $ENG_ROOT . 'feuilles-pdf.php';
$placed    = $summary ? array_filter($summary['sessions'], function ($x) { return $x['status'] !== 'empty'; }) : [];
$ready     = $summary ? array_intersect_key($sessions, array_flip($summary['scoring']['ready'])) : [];

// Phases finales : individuel et équipes, selon les droits d'IANSEO ; seulement les types qui ont des matchs.
$finals = [];
if ($available) {
    foreach (['ind' => false, 'team' => true] as $fk => $isTeam) {
        if (!eng_fc_allowed($isTeam)) continue;
        $fs = eng_fc_summary($isTeam);
        if ($fs['events']) $finals[$fk] = $fs + ['team' => $isTeam];
    }
}

/**
 * Choix de phase du formulaire des finales : une phase, ou les deux finales ensemble.
 *
 * @param array $phases eng_fc_summary()['phases'].
 * @return array valeur => libellé.
 */
function eng_fc_phase_options(array $phases)
{
    $out = count($phases) > 1 ? ['all' => 'Toutes les phases'] : [];
    foreach ($phases as $ph => $label) {
        if ($ph === 0 && isset($phases[1])) $out['1,0'] = $phases[1] . ' et ' . $phases[0];
        $out[(string) $ph] = $label;
    }
    return $out;
}

/** Tableau épreuves × phases : état de chaque phase, PDF de celles qui sont terminées. */
function eng_fc_grid_html(array $fs)
{
    $icons = ['paper' => ['✎', 'saisie sur papier (vainqueurs sans flèches) : pas de feuille'], 'empty' => ['', '']];
    $h = '<table class="lst fc-grid"><thead><tr><th>Épreuve</th>';
    foreach ($fs['phases'] as $label) $h .= '<th class="ctr">' . eng_h($label) . '</th>';
    $h .= '</tr></thead><tbody>';
    foreach ($fs['events'] as $code => $ev) {
        $h .= '<tr><td><b>' . eng_h($code) . '</b> <span class="sub">' . eng_h($ev['name']) . '</span></td>';
        foreach (array_keys($fs['phases']) as $ph) {
            $p = $ev['phases'][$ph] ?? ['status' => 'empty'];
            $h .= '<td class="ctr">';
            if ($p['status'] === 'complete') {
                $h .= '<a class="btn small fc-pdf" href="#" target="_blank" data-event="' . eng_h($code) . '" data-phase="' . $ph . '"'
                    . ' title="' . $p['matches'] . ' match' . ($p['matches'] > 1 ? 's' : '') . '">📄 PDF</a>';
            } elseif ($p['status'] === 'pending') {
                $h .= '<span class="pending" title="matchs joués / matchs de la phase">… ' . $p['decided'] . ' / ' . $p['matches'] . '</span>';
            } elseif ($p['status'] === 'paper') {
                $h .= '<span class="sub" title="' . $icons['paper'][1] . '">' . $icons['paper'][0] . '</span>';
            }
            $h .= '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table>';
}

/** État de la saisie de chaque départ, en liste (départs sans archer attendu omis). */
function eng_sc_sessions_state(array $sessions, array $states)
{
    $labels = [
        'complete' => ['✔', 'flèches saisies : feuilles disponibles'],
        'paper'    => ['✎', 'saisi sur papier (totaux sans flèches) : pas de feuille'],
        'pending'  => ['…', 'saisie des flèches en cours'],
    ];
    $h = '<ul class="states">';
    foreach ($states as $o => $st) {
        if (!isset($labels[$st['status']])) continue;
        [$icon, $text] = $labels[$st['status']];
        $h .= '<li class="' . $st['status'] . '"><b>' . $icon . ' ' . eng_h($sessions[$o] ?? ('Départ ' . $o)) . '</b> — ' . $text
            . ($st['status'] === 'pending' ? ' (' . $st['complete'] . ' sur ' . $st['archers'] . ' archers complets)' : '') . '</li>';
    }
    return $h . '</ul>';
}

/** Liste repliée des archers des départs en cours à qui il manque des flèches ('' s'il n'y en a pas). */
function eng_sc_missing_html(array $missing)
{
    if (!$missing) return '';
    $h = '<details><summary>Archers à compléter (' . count($missing) . ')</summary><table class="lst"><thead><tr>'
        . '<th>Club</th><th>Archer</th><th class="num">Départ</th><th class="num">Cible</th><th class="num">Flèches saisies</th>'
        . '</tr></thead><tbody>';
    foreach ($missing as $m) {
        $h .= '<tr><td>' . eng_h($m['club']) . '</td><td>' . eng_h($m['name']) . '</td><td class="num">' . (int) $m['session'] . '</td>'
            . '<td class="num">' . eng_h($m['target']) . '</td><td class="num">' . (int) $m['shot'] . ' / ' . ($m['expected'] ?: '?') . '</td></tr>';
    }
    return $h . '</tbody></table></details>';
}

$PAGE_TITLE = 'Greffe - Feuilles de marque';
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
#eng {
    --bleu:var(--header-td, var(--header-dark)); --bandeau:var(--header-background, var(--header-dark));
    --teinte:color-mix(in srgb, var(--thm-link, var(--header-dark)) 9%, var(--row-background)); --sur-bleu:var(--row-main-text); --bleu-fonce:var(--main-text); --bleu-clair:var(--table-background);
    --lien:var(--thm-link, var(--header-dark));
    --gris:var(--text-dark); --sous:color-mix(in srgb, var(--text-muted) 65%, var(--black)); --bord:var(--input-border); --carte:var(--row-background);
    max-width:980px; margin:0 auto; color:var(--gris); font-size:13px; }
#eng .card { border:1px solid var(--bord); border-radius:12px; background:var(--carte); padding:10px 14px; margin:0 0 12px; }
#eng .card > h3:first-of-type { margin:-10px -14px 12px; padding:9px 14px; border-bottom:1px solid var(--bord); border-radius:11px 11px 0 0; background:var(--teinte); }
#eng .card h3 { margin:0 0 8px; font-size:14px; color:var(--bleu-fonce); }
#eng .opts { display:flex; flex-wrap:wrap; gap:6px 22px; align-items:center; margin:0 0 6px; }
#eng .opts b { color:var(--bleu-fonce); }
#eng .sub { color:var(--sous); font-size:11px; }
#eng .cols { display:grid; grid-template-columns:repeat(auto-fit, minmax(330px, 1fr)); gap:12px; align-items:start; }
#eng .cols .card { margin:0; }
#eng .model { display:inline-block; padding:1px 8px; border-radius:10px; background:var(--bleu-clair); border:1px solid var(--bord);
              color:var(--bleu-fonce); font-size:11px; font-weight:600; vertical-align:middle; }
#eng .when { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin:0 0 6px; }
#eng .when button { padding:9px 14px; border:1px solid var(--lien); border-radius:10px; background:var(--carte); color:var(--lien);
                    font-size:15px; font-weight:700; cursor:pointer; text-align:left; }
#eng .when button span { display:block; font-size:12px; font-weight:400; }
#eng .when button[aria-selected="true"] { background:var(--bandeau); color:var(--sur-bleu); }
#eng input[type=number] { width:5em; }
#eng button.btn { border-radius:10px; padding:5px 12px; font-size:12px; font-weight:700; cursor:pointer;
                  background:var(--bandeau); border:1px solid var(--bleu); color:var(--sur-bleu); }
#eng a.btn { border-radius:10px; padding:4px 10px; font-size:12px; font-weight:700; text-decoration:none; display:inline-block;
             background:var(--bandeau); border:1px solid var(--bleu); color:var(--sur-bleu); white-space:nowrap; }
#eng a.btn:hover { opacity:.85; }
#eng a.btn.small { padding:2px 8px; font-size:11px; }
#eng .msg { border-left:4px solid var(--text-warning, #ffc107); background:var(--carte); padding:6px 10px; margin:0 0 8px; }
#eng table.lst { width:100%; border-collapse:separate; border-spacing:0; border:1px solid var(--bord); border-radius:10px; }
#eng table.lst tr:first-child > th:first-child { border-top-left-radius:9px; } #eng table.lst tr:first-child > th:last-child { border-top-right-radius:9px; }
#eng table.lst tr:last-child > td { border-bottom:none; }
#eng table.lst th, #eng table.lst td { border-bottom:1px solid var(--bord); padding:4px 6px; text-align:left; }
#eng table.lst th { background:var(--bleu-clair); color:var(--bleu-fonce); }
#eng table.lst .num { text-align:right; white-space:nowrap; }
#eng table.lst tr.club td { background:var(--bleu-clair); font-weight:700; color:var(--bleu-fonce); }
#eng table.lst td.pdf { text-align:right; width:1%; white-space:nowrap; }
#eng details summary { cursor:pointer; color:var(--lien); }
#eng ul.states { list-style:none; margin:4px 0 8px; padding:0; }
#eng ul.states li { padding:2px 0; }
#eng ul.states li.complete b { color:var(--text-success, #198754); }
#eng ul.states li.paper b { color:var(--sous); }
#eng h3.part { margin:18px 0 8px; padding-bottom:4px; border-bottom:2px solid var(--lien); color:var(--bleu-fonce); font-size:15px; }
#eng table.lst .ctr { text-align:center; white-space:nowrap; }
#eng .fc-grid { margin-top:8px; }
#eng .pending { color:var(--sous); }
#eng a.btn.off { opacity:.45; pointer-events:none; }
</style>

<div id="eng">
    <?= eng_nav('feuilles') ?>

    <nav class="when" role="tablist">
        <button type="button" role="tab" data-pane="avant">Avant le tir <span>feuilles à remplir à la main</span></button>
        <button type="button" role="tab" data-pane="apres">Après le tir <span>feuilles remplies avec les flèches saisies</span></button>
    </nav>

<section id="avant">
<?php if (!$format['butts']): ?>
    <div class="msg">Les feuilles à remplir sont prévues pour la salle et le TAE. Pour un parcours ou un Beursault, utilisez
        celles d'IANSEO (Qualification › Impression des feuilles de marque).</div>
<?php else: ?>
    <h3 class="part">Qualification <span class="model">modèle Résult'Arc</span></h3>
    <div class="cols">
        <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'marque.php') ?>" target="_blank">
            <h3>Feuilles des archers <span class="sub">une page par archer, dans l'ordre des cibles</span></h3>
            <div class="opts">
                <label>Départ <select name="depart"><option value="">Tous</option>
                    <?php foreach ($allSessions as $o => $label): ?><option value="<?= $o ?>"><?= eng_h($label) ?></option><?php endforeach; ?></select></label>
                <label>Cibles <input type="text" name="cibles" size="6" placeholder="toutes" title="Une cible (5) ou une plage (3-8)"></label>
            </div>
            <div class="opts">
                <?php if ($isk && getModuleParameter('ISK-NG', 'ServerUrl', '') !== ''): ?>
                    <label><input type="checkbox" name="qr" value="1"> QR code ScoreKeeper sous chaque distance</label>
                <?php endif; ?>
                <label><input type="checkbox" name="logos" value="0"> Sans logos</label>
            </div>
            <button type="submit" class="btn">📄 Éditer</button>
        </form>
        <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'marque.php') ?>" target="_blank">
            <h3>Feuilles vierges <span class="sub">sans nom</span></h3>
            <div class="opts">
                <label>Nombre <input type="number" name="vierges" value="4" min="1" max="100"></label>
                <label>Départ <select name="depart"><option value="">Non précisé</option>
                    <?php foreach ($allSessions as $o => $label): ?><option value="<?= $o ?>"><?= eng_h($label) ?></option><?php endforeach; ?></select></label>
            </div>
            <div class="opts"><label><input type="checkbox" name="logos" value="0"> Sans logos</label></div>
            <button type="submit" class="btn">📄 Éditer</button>
        </form>
    </div>

    <h3 class="part">Duels individuels <span class="model">modèle Résult'Arc</span></h3>
<?php if (!eng_fc_allowed(false)): ?>
    <div class="msg">Pas de droit de lecture sur les phases finales.</div>
<?php else: ?>
    <div class="cols">
        <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'duels.php') ?>" target="_blank">
            <h3>Feuilles des archers <span class="sub">une page par archer, une case par phase</span></h3>
            <?php if ($duels): ?>
                <div class="opts">
                    <?php foreach ($duels as $code => $ev): ?>
                        <label title="<?= eng_h($ev['name']) ?>"><input type="checkbox" name="Event[]" value="<?= eng_h($code) ?>" checked>
                            <?= eng_h($code) ?> <span class="sub"><?= $ev['sets'] ? 'sets' : 'cumul' ?></span></label>
                    <?php endforeach; ?>
                </div>
                <div class="opts"><label><input type="checkbox" name="logos" value="0"> Sans logos</label></div>
                <button type="submit" class="btn">📄 Éditer</button>
            <?php else: ?>
                <p>Les noms sont connus une fois les duels créés dans IANSEO, après la qualification. En attendant, sortez
                    des feuilles vierges.</p>
            <?php endif; ?>
        </form>
        <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'duels.php') ?>" target="_blank">
            <h3>Feuilles vierges <span class="sub">sans nom</span></h3>
            <div class="opts">
                <label>Nombre <input type="number" name="vierges" value="4" min="1" max="100"></label>
                <label>À partir des <select name="phase"><option value="32">1/32</option><option value="16">1/16</option>
                    <option value="8" selected>1/8</option><option value="4">quarts</option><option value="2">demi-finales</option></select></label>
            </div>
            <div class="opts">
                <label><input type="radio" name="mode" value="sets" checked> en sets (classique, arc nu)</label>
                <label><input type="radio" name="mode" value="cumul"> au cumul (poulies)</label>
            </div>
            <div class="opts"><label><input type="checkbox" name="logos" value="0"> Sans logos</label></div>
            <button type="submit" class="btn">📄 Éditer</button>
        </form>
    </div>
    <p class="sub">Duels par équipes : feuilles d'IANSEO (Phases finales › Équipes › Impression des feuilles de marque).</p>
<?php endif; ?>
<?php endif; ?>
</section>

<section id="apres" hidden>
<?php if (!$available): ?>
    <div class="msg">Les feuilles remplies demandent <b>Ianseo ScoreKeeper</b> (NG, NG PRO ou NG Live), activé dans la fiche de la
        compétition (« Activer Ianseo ScoreKeeper ») : ce sont ses flèches qui les remplissent.</div>
<?php else: ?>
    <h3 class="part">Qualification</h3>
<?php if ($comp['field']): ?>
    <div class="msg">Les parcours (campagne, nature, 3D) ont leurs propres feuilles de marque : elles ne se sortent pas ici.</div>
<?php elseif (!$placed): ?>
    <div class="msg">Aucun archer placé sur une cible.</div>
<?php elseif (!$summary['scoring']['complete']): $sc = $summary['scoring']; ?>
    <div class="card">
        <h3>Feuilles de marque complétées</h3>
        <p>Les feuilles d'un départ apparaissent dès que <b>toutes ses flèches</b> sont remontées, sans attendre les autres
            départs. Un départ tiré sur feuilles papier (totaux saisis, aucune flèche) n'a pas de feuille.</p>
        <?= eng_sc_sessions_state($sessions, $summary['sessions']) ?>
        <?php if (!$sc['missing']): ?>
            <p class="sub">Aucun départ n'a de flèches saisies : pas de feuille à sortir.</p>
        <?php endif; ?>
        <?= eng_sc_missing_html($sc['missing']) ?>
        <p class="sub">Un archer marqué non partant, abandon ou disqualifié (IRM) n'est pas attendu.</p>
    </div>
<?php else: ?>
    <form id="sc-form" class="card" autocomplete="off" onsubmit="return false">
        <h3>Feuilles de marque complétées <span class="sub">une page par archer, toutes ses distances, scores remplis ; deux modèles au choix, Résult'Arc ou IANSEO</span></h3>
        <?php if (count($summary['sessions']) > 1): ?><?= eng_sc_sessions_state($sessions, $summary['sessions']) ?><?php endif; ?>
        <?= eng_sc_missing_html($summary['scoring']['missing']) ?>
        <?php if (count($ready) > 1): ?>
            <div class="opts"><b>Départs</b>
                <?php foreach ($ready as $o => $label): ?>
                    <label><input type="checkbox" name="Sessions[]" value="<?= $o ?>" checked> <?= eng_h($label) ?></label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($format['butts']): ?>
        <div class="opts"><span class="model">modèle Résult'Arc</span>
            <label><input type="checkbox" name="logos" value="1" checked> Logos</label>
        </div>
        <?php endif; ?>
        <div class="opts"><span class="model">modèle IANSEO</span>
            <label><input type="checkbox" name="ScorePageHeaderFooter" value="1" checked> <?= eng_sc_core_t('ScorePageHeaderFooter', 'Tournament') ?></label>
            <label><input type="checkbox" name="ScoreHeader" value="1"> <?= eng_sc_core_t('ScoreTournament', 'Tournament') ?></label>
            <label><input type="checkbox" name="ScoreLogos" value="1"> <?= eng_sc_core_t('ScoreLogos', 'Tournament') ?></label>
            <label><input type="checkbox" name="ScoreFlags" value="1" checked> <?= eng_sc_core_t('ScoreFlags', 'Tournament') ?></label>
        </div>
        <div class="opts"><b>Archive ZIP</b>
            <label><input type="radio" name="Mode" value="club" checked> un PDF par club</label>
            <label><input type="radio" name="Mode" value="archer"> un PDF par archer</label>
            <?php if (class_exists('ZipArchive')): ?>
                <?php if ($format['butts']): ?><a class="btn sc-zip" href="#" data-ra="1">⬇ Résult'Arc</a><?php endif; ?>
                <a class="btn sc-zip" href="#">⬇ IANSEO</a>
                <progress id="sc-progress" max="1" value="0" hidden></progress>
                <span id="sc-status" role="status"></span>
            <?php else: ?>
                <span class="sub">Indisponible : l'extension « zip » de PHP manque sur ce serveur.</span>
            <?php endif; ?>
            <?= eng_token_field() ?>
        </div>
        <div class="opts"><b>Affichage</b>
            <label><input type="radio" name="sc-view" value="club" checked> par club</label>
            <label><input type="radio" name="sc-view" value="archer"> par archer (regroupés par club)</label>
            <b>Toutes les feuilles</b>
            <?php if ($format['butts']): ?><a class="btn sc-pdf" href="#" target="_blank" data-ra="1" data-all="1">📄 Résult'Arc</a><?php endif; ?>
            <a class="btn sc-pdf" href="#" target="_blank" data-all="1">📄 IANSEO</a>
        </div>

        <table class="lst" id="sc-clubs"><thead><tr><th>Code</th><th>Club</th><th class="num">Archers</th><th></th></tr></thead><tbody>
        <?php foreach ($summary['clubs'] as $club): ?>
            <tr><td><?= eng_h($club['code']) ?></td><td><?= $club['code'] === '' ? '<i>Sans club</i>' : eng_h($club['name']) ?></td>
                <td class="num"><?= count($club['archers']) ?></td>
                <td class="pdf"><?php if ($format['butts']): ?><a class="btn small sc-pdf" href="#" target="_blank" data-ra="1" data-club="<?= eng_h($club['code']) ?>">📄 Résult'Arc</a> <?php endif; ?><a class="btn small sc-pdf" href="#" target="_blank" data-club="<?= eng_h($club['code']) ?>">📄 IANSEO</a></td></tr>
        <?php endforeach; ?>
        </tbody><tfoot><tr><th></th><th>Total</th><th class="num"><?= $summary['archers'] ?></th><th></th></tr></tfoot></table>

        <table class="lst" id="sc-archers" hidden><thead><tr><th>Archer</th><th>Licence</th><th>Catégorie</th><th class="num">Départ</th>
            <th class="num">Cible</th><th class="num">Score</th><th></th></tr></thead><tbody>
        <?php foreach ($summary['clubs'] as $club): $n = count($club['archers']); ?>
            <tr class="club"><td colspan="6"><?= $club['code'] === '' ? 'Sans club' : eng_h($club['code'] . ' — ' . $club['name']) ?>
                <span class="sub">(<?= $n ?> archer<?= $n > 1 ? 's' : '' ?>)</span></td>
                <td class="pdf"><?php if ($format['butts']): ?><a class="btn small sc-pdf" href="#" target="_blank" data-ra="1" data-club="<?= eng_h($club['code']) ?>">📄 Résult'Arc</a> <?php endif; ?><a class="btn small sc-pdf" href="#" target="_blank" data-club="<?= eng_h($club['code']) ?>">📄 IANSEO</a></td></tr>
            <?php foreach ($club['archers'] as $a): ?>
                <tr><td><?= eng_h($a['name']) ?></td><td><?= eng_h($a['licence']) ?></td><td><?= eng_h($a['cat']) ?></td>
                    <td class="num"><?= $a['session'] ?></td><td class="num"><?= eng_h($a['target']) ?></td>
                    <td class="num"><?= $a['irm'] ? '<span class="sub">IRM</span>' : $a['score'] ?></td>
                    <td class="pdf"><?php if ($format['butts']): ?><a class="btn small sc-pdf" href="#" target="_blank" data-ra="1" data-archer="<?= $a['id'] ?>">📄 Résult'Arc</a> <?php endif; ?><a class="btn small sc-pdf" href="#" target="_blank" data-archer="<?= $a['id'] ?>">📄 IANSEO</a></td></tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody></table>
    </form>
<?php endif; ?>

    <h3 class="part">Phases finales</h3>
<?php if (!$finals): ?>
    <div class="msg">Aucun match de phase finale (individuel ou équipes) dont les adversaires sont connus<?=
        (!eng_fc_allowed(false) || !eng_fc_allowed(true)) ? ', ou pas de droit de lecture sur les phases finales' : '' ?>.</div>
<?php else: ?>
    <?php if ($format['butts'] && isset($finals['ind'])): $duReady = array_filter($finals['ind']['events'], 'eng_du_ready'); ?>
    <form class="card fc-form" data-ra="1" autocomplete="off" onsubmit="return false">
        <h3>Une page par archer, toutes ses phases <span class="model">modèle Résult'Arc</span> <span class="sub">individuel</span></h3>
        <p>Les feuilles d'une épreuve apparaissent quand elle est <b>terminée</b>, finale comprise.</p>
        <input type="hidden" name="team" value="0"><input type="hidden" name="Mode" value="event">
        <div class="opts"><b>Épreuves</b>
            <?php foreach ($finals['ind']['events'] as $code => $ev): $ok = isset($duReady[$code]); ?>
                <label title="<?= eng_h($ev['name'] . ($ok ? '' : ' : épreuve en cours, ou jouée sur papier')) ?>"<?= $ok ? '' : ' style="opacity:.45"' ?>><input type="checkbox"
                    name="Event[]" value="<?= eng_h($code) ?>"<?= $ok ? ' checked' : ' disabled' ?>> <?= eng_h($code) ?></label>
            <?php endforeach; ?>
        </div>
        <?php if ($duReady): ?>
        <div class="opts">
            <label><input type="checkbox" name="logos" value="1" checked> Logos</label>
            <a class="btn du-pdf" href="#" target="_blank">📄 Feuilles des épreuves cochées</a>
            <?php if (class_exists('ZipArchive')): ?>
                <a class="btn fc-zip" href="#">⬇ Archive ZIP, un PDF par épreuve</a>
                <progress class="fc-progress" max="1" value="0" hidden></progress>
                <span class="fc-status" role="status"></span>
            <?php endif; ?>
            <?= eng_token_field() ?>
        </div>
        <?php else: ?><p class="sub">Aucune épreuve terminée avec des flèches saisies pour l'instant.</p><?php endif; ?>
    </form>
    <?php endif; ?>
    <div class="card" id="fc">
        <h3>Une page par match <span class="model">modèle IANSEO</span> <span class="sub">individuel et équipes</span></h3>
        <p>Les feuilles d'une phase apparaissent dès que <b>tous ses matchs ont un vainqueur</b>, sans attendre les autres
            phases ni les autres épreuves. Une phase jouée sur feuilles papier (vainqueurs saisis, aucune flèche) n'a pas de feuille.</p>
        <?php if (count($finals) > 1): ?>
            <div class="opts"><b>Matchs</b>
                <label><input type="radio" name="fc-type" value="ind" checked> individuels</label>
                <label><input type="radio" name="fc-type" value="team"> par équipes</label>
            </div>
        <?php endif; ?>
        <?php $first = true; foreach ($finals as $fk => $fs): ?>
        <form class="fc-form" data-type="<?= $fk ?>" autocomplete="off" onsubmit="return false"<?= $first ? '' : ' hidden' ?>>
            <input type="hidden" name="team" value="<?= $fs['team'] ? 1 : 0 ?>">
            <?php if (count($finals) === 1): ?><p><b><?= $fs['team'] ? 'Matchs par équipes' : 'Matchs individuels' ?></b></p><?php endif; ?>
            <div class="opts"><b>Phase</b>
                <select name="phase">
                    <?php foreach (eng_fc_phase_options($fs['phases']) as $v => $label): ?>
                        <option value="<?= eng_h($v) ?>"><?= eng_h($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <b>Épreuves</b>
                <?php foreach ($fs['events'] as $code => $ev):
                    $ok = [];
                    foreach (array_keys(eng_fc_phase_options($fs['phases'])) as $v) {
                        if (eng_fc_printable([$code => $ev], [$code], eng_fc_parse_phases($v, array_keys($fs['phases'])))) $ok[] = $v;
                    } ?>
                    <label title="<?= eng_h($ev['name']) ?>"><input type="checkbox" name="Event[]" value="<?= eng_h($code) ?>" checked
                        data-ok="<?= eng_h(implode(';', $ok)) ?>"> <?= eng_h($code) ?></label>
                <?php endforeach; ?>
            </div>
            <div class="opts"><b>Mise en page</b>
                <label><input type="checkbox" name="ScoreFlags" value="1" checked> <?= eng_sc_core_t('ScoreFlags', 'Tournament') ?></label>
                <?php if ($fs['team']): ?>
                    <label><input type="checkbox" name="TeamComponents" value="1" checked> <?= eng_sc_core_t('ViewTeamComponents', 'Tournament') ?></label>
                <?php endif; ?>
                <a class="btn fc-pdf" href="#" target="_blank">📄 Feuilles de la phase</a>
                <span class="sub fc-none" hidden>aucune épreuve cochée n'a cette phase terminée</span>
            </div>
            <div class="opts"><b>Archive ZIP</b>
                <label><input type="radio" name="Mode" value="phase" checked> un PDF par épreuve et par phase</label>
                <label><input type="radio" name="Mode" value="event"> un PDF par épreuve</label>
                <?php if (class_exists('ZipArchive')): ?>
                    <a class="btn fc-zip" href="#">⬇ Télécharger l'archive</a>
                    <progress class="fc-progress" max="1" value="0" hidden></progress>
                    <span class="fc-status" role="status"></span>
                <?php else: ?>
                    <span class="sub">Indisponible : l'extension « zip » de PHP manque sur ce serveur.</span>
                <?php endif; ?>
                <?= eng_token_field() ?>
            </div>
            <p class="sub">L'archive prend les épreuves cochées et toutes leurs <b>phases terminées</b>, quelle que soit la
                phase choisie ci-dessus.</p>
            <?= eng_fc_grid_html($fs) ?>
        </form>
        <?php $first = false; endforeach; ?>
        <p class="sub">✎ phase saisie sur papier · « … 1 / 2 » : matchs joués sur matchs de la phase · case vide : pas de match
            (exempts, ou phase pas encore atteinte).</p>
    </div>
<?php endif; ?>

    <p class="sub">Fonctionnalité inspirée du module « Feuilles de marque par club ou archer » de Steph
        (<a href="https://github.com/Steph-Krs/IanseoModules" target="_blank" rel="noopener">IanseoModules</a>).</p>
<?php endif; ?>
</section>

    <?= eng_footer() ?>
</div>

<script>
// Volets « Avant le tir » / « Après le tir » : le choix reste dans l'adresse (#apres).
(function () {
    var tabs = document.querySelectorAll('#eng .when button');
    function show(id) {
        tabs.forEach(function (b) {
            var on = b.getAttribute('data-pane') === id;
            b.setAttribute('aria-selected', on ? 'true' : 'false');
            document.getElementById(b.getAttribute('data-pane')).hidden = !on;
        });
    }
    tabs.forEach(function (b) {
        b.addEventListener('click', function () { show(b.getAttribute('data-pane')); history.replaceState(null, '', '#' + b.getAttribute('data-pane')); });
    });
    show(location.hash === '#apres' ? 'apres' : 'avant');
})();
// Phases finales : individuel ou équipes ; épreuves proposées selon la phase choisie ; PDF avec les options du moment.
(function () {
    var all = document.querySelectorAll('form.fc-form'), forms = document.querySelectorAll('form.fc-form:not([data-ra])');
    if (!all.length) return;
    var api = <?= json_encode($ENG_ROOT . 'feuilles-finales-pdf.php') ?>;
    document.querySelectorAll('input[name="fc-type"]').forEach(function (r) {
        r.addEventListener('change', function () {
            forms.forEach(function (f) { f.hidden = f.getAttribute('data-type') !== r.value; });
        });
    });
    all.forEach(function (form) {
        var ra = form.hasAttribute('data-ra');
        if (ra) setupRa(form); else setup(form);
        setupZip(form, ra);
    });
    // Duels, modèle Résult'Arc : les épreuves cochées dans un seul PDF.
    function setupRa(form) {
        var a = form.querySelector('a.du-pdf');
        if (!a) return;
        a.addEventListener('click', function (ev) {
            var p = new URLSearchParams({remplies: '1', logos: form.elements.logos.checked ? '1' : '0'}), n = 0;
            form.querySelectorAll('input[name="Event[]"]').forEach(function (c) { if (c.checked && !c.disabled) { p.append('Event[]', c.value); n++; } });
            if (!n) { ev.preventDefault(); return; }
            a.href = <?= json_encode($ENG_ROOT . 'duels.php') ?> + '?' + p.toString();
        });
    }
    function setup(form) {
        var phase = form.elements.phase, btn = form.querySelector('.opts a.fc-pdf'), none = form.querySelector('.fc-none');
        function refresh() {
            var any = false;
            form.querySelectorAll('input[name="Event[]"]').forEach(function (c) {
                var ok = c.getAttribute('data-ok').split(';').indexOf(phase.value) >= 0;
                c.disabled = !ok;
                c.parentNode.style.opacity = ok ? '' : '.45';
                if (ok && c.checked) any = true;
            });
            btn.classList.toggle('off', !any);
            none.hidden = any;
        }
        phase.addEventListener('change', refresh);
        form.addEventListener('change', function (ev) { if (ev.target.name === 'Event[]') refresh(); });
        refresh();
        form.addEventListener('click', function (ev) {
            var a = ev.target.closest('a.fc-pdf');
            if (!a) return;
            var p = new URLSearchParams();
            p.set('team', form.elements.team.value);
            ['ScoreFlags', 'TeamComponents'].forEach(function (n) { if (form.elements[n] && form.elements[n].checked) p.set(n, '1'); });
            if (a.hasAttribute('data-event')) {
                p.set('phase', a.getAttribute('data-phase'));
                p.append('Event[]', a.getAttribute('data-event'));
            } else {
                p.set('phase', phase.value);
                form.querySelectorAll('input[name="Event[]"]').forEach(function (c) { if (c.checked && !c.disabled) p.append('Event[]', c.value); });
            }
            a.href = api + '?' + p.toString();
        });
    }

    // Archive : un appel pour démarrer, un par fichier (barre de progression), un pour l'archive.
    function setupZip(form, ra) {
        var zip = form.querySelector('a.fc-zip');
        if (!zip) return;
        var zipApi = <?= json_encode($ENG_ROOT . 'feuilles-finales-zip.php') ?>, busy = false;
        var bar = form.querySelector('.fc-progress'), status = form.querySelector('.fc-status');
        function say(t, err) { status.textContent = t; status.style.color = err ? 'var(--text-danger, #dc3545)' : ''; }
        function call(body) {
            return fetch(zipApi, {method: 'POST', body: body, credentials: 'same-origin'}).then(function (res) {
                return res.text().then(function (t) {
                    var d;
                    try { d = JSON.parse(t); } catch (e) { throw new Error(t && t.length < 200 ? t : 'Erreur du serveur (' + res.status + ').'); }
                    if (d.error) throw new Error(d.msg || 'Erreur du serveur.');
                    return d;
                });
            });
        }
        zip.addEventListener('click', function (ev) {
            ev.preventDefault();
            if (busy) return;
            var token = form.elements.eng_token.value;
            function step(job, done, total) {
                bar.max = total; bar.value = done;
                say(done + ' fichier' + (done > 1 ? 's' : '') + ' sur ' + total + '…');
                if (done < total) {
                    return call(new URLSearchParams({do: 'step', job: job, eng_token: token}))
                        .then(function (r) { return step(job, r.done, r.total); });
                }
                say('Archive en cours…');
                return call(new URLSearchParams({do: 'finish', job: job, eng_token: token}))
                    .then(function (r) { say('Archive prête.'); window.location.href = r.url; });
            }
            var body = new URLSearchParams({do: 'start', team: form.elements.team.value, eng_token: token,
                Mode: ra ? 'event' : form.querySelector('input[name="Mode"]:checked').value});
            if (ra) { body.set('modele', 'ra'); body.set('logos', form.elements.logos.checked ? '1' : '0'); }
            ['ScoreFlags', 'TeamComponents'].forEach(function (n) { if (form.elements[n] && form.elements[n].checked) body.set(n, '1'); });
            // Toutes les épreuves cochées, même grisées pour la phase choisie : l'archive prend leurs phases terminées.
            form.querySelectorAll('input[name="Event[]"]').forEach(function (c) { if (c.checked && !(ra && c.disabled)) body.append('Event[]', c.value); });
            busy = true; bar.hidden = false; bar.removeAttribute('value');
            say('Préparation…');
            call(body)
                .then(function (r) { return step(r.job, r.done, r.total); })
                .catch(function (e) { say(e.message, true); })
                .then(function () { busy = false; bar.hidden = true; });
        });
    }
})();

(function () {
    var form = document.getElementById('sc-form');
    if (!form) return;
    // Affichage par club ou par archer.
    form.querySelectorAll('input[name="sc-view"]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.getElementById('sc-clubs').hidden = r.value !== 'club';
            document.getElementById('sc-archers').hidden = r.value !== 'archer';
        });
    });
    // L'en-tête de page remplace l'en-tête et les logos de la compétition, comme dans l'impression d'IANSEO.
    form.addEventListener('change', function (ev) {
        var n = ev.target.name;
        if (n === 'ScorePageHeaderFooter' && ev.target.checked) { form.elements.ScoreHeader.checked = false; form.elements.ScoreLogos.checked = false; }
        if ((n === 'ScoreHeader' || n === 'ScoreLogos') && ev.target.checked) form.elements.ScorePageHeaderFooter.checked = false;
    });
    // Modèle Résult'Arc : avec ou sans logos.
    function model(p) { p.set('modele', 'ra'); p.set('logos', form.elements.logos.checked ? '1' : '0'); }
    // PDF d'un archer, d'un club ou de tous, avec les options du moment du clic.
    form.addEventListener('click', function (ev) {
        var a = ev.target.closest('a.sc-pdf');
        if (!a) return;
        var p = new URLSearchParams();
        new FormData(form).forEach(function (v, k) { if (k !== 'sc-view' && k !== 'Mode' && k !== 'eng_token' && k !== 'logos') p.append(k, v); });
        if (a.hasAttribute('data-ra')) model(p);
        if (a.hasAttribute('data-archer')) p.set('archer', a.getAttribute('data-archer'));
        else if (a.hasAttribute('data-club')) p.set('club', a.getAttribute('data-club'));
        a.href = <?= json_encode($pdfUrl) ?> + '?' + p.toString();
    });

    // Archive : un appel pour démarrer, un par lot de fichiers (barre de progression), un pour l'archive.
    var btns = form.querySelectorAll('a.sc-zip');
    if (!btns.length) return;
    var api = <?= json_encode($ENG_ROOT . 'feuilles-zip.php') ?>, busy = false;
    var bar = document.getElementById('sc-progress'), status = document.getElementById('sc-status');
    function say(t, err) { status.textContent = t; status.style.color = err ? 'var(--text-danger, #dc3545)' : ''; }
    function call(body) {
        return fetch(api, {method: 'POST', body: body, credentials: 'same-origin'}).then(function (res) {
            return res.text().then(function (t) {
                var d;
                try { d = JSON.parse(t); } catch (e) { throw new Error(t && t.length < 200 ? t : 'Erreur du serveur (' + res.status + ').'); }
                if (d.error) throw new Error(d.msg || 'Erreur du serveur.');
                return d;
            });
        });
    }
    btns.forEach(function (btn) { btn.addEventListener('click', function (ev) {
        ev.preventDefault();
        if (busy) return;
        var token = form.elements.eng_token.value;
        function step(job, done, total) {
            bar.max = total; bar.value = done;
            say(done + ' fichier' + (done > 1 ? 's' : '') + ' sur ' + total + '…');
            if (done < total) {
                return call(new URLSearchParams({do: 'step', job: job, eng_token: token}))
                    .then(function (r) { return step(job, r.done, r.total); });
            }
            say('Archive en cours…');
            return call(new URLSearchParams({do: 'finish', job: job, eng_token: token}))
                .then(function (r) { say('Archive prête.'); window.location.href = r.url; });
        }
        var body = new URLSearchParams();
        new FormData(form).forEach(function (v, k) { if (k !== 'sc-view' && k !== 'logos') body.append(k, v); });
        if (btn.hasAttribute('data-ra')) model(body);
        body.set('do', 'start');
        busy = true; bar.hidden = false; bar.removeAttribute('value');
        say('Préparation…');
        call(body)
            .then(function (r) { return step(r.job, r.done, r.total); })
            .catch(function (e) { say(e.message, true); })
            .then(function () { busy = false; bar.hidden = true; });
    }); });
})();
</script>
<?php include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php'); ?>
