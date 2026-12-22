<?php
/**
 * tarifs.php — GREFFE : configuration des frais d'inscription.
 *
 * Règles (libellé, divisions, classes, clubs, grille de prix TOTAL par nombre
 * de départs), grille par défaut, tarif de base par départ, mention en pied de
 * reçu. La grille a une case par session de la compétition.
 *
 * Mode championnat (départemental ou régional) : les archers dont le code club
 * commence par le code du territoire paient un prix unique jeune ou adulte ;
 * les autres suivent les règles.
 *
 * L'aperçu en direct envoie le formulaire en cours (non enregistré) à cette
 * même page (action=preview) : le calcul reste celui de lib/pricing.php, sans
 * copie en JavaScript.
 */
define('ENG_ACCESS', 'write');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/accounts.php';   // eng_methods() : mode de paiement par défaut

$tour     = eng_tournament();
$sessions = $tour->Sessions;
$divs     = eng_codes('div');
$clss     = eng_codes('cls');
$clubs    = eng_codes('club');
$org      = eng_org_code();
$action   = $_POST['action'] ?? '';

/** Mention habituelle d'une association non assujettie à la TVA (proposée, jamais imposée). */
const ENG_NOTE_SUGGESTION = "Association loi 1901 — TVA non applicable, article 293 B du Code général des impôts.";

// ── Aperçu en direct (JSON) ──────────────────────────────────────────────────
if ($action === 'preview') {
    eng_check_token();
    $config = eng_config_from_post($_POST, $sessions, $org);
    $n = max(1, min($sessions, intval($_POST['p_n'] ?? 1)));
    $p = eng_price($config, (string) ($_POST['p_div'] ?? ''), (string) ($_POST['p_cls'] ?? ''), $n, (string) ($_POST['p_club'] ?? ''));
    $keys = array_keys(eng_posted_rules($_POST));   // indice de règle → clé dans le formulaire
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'total' => eng_money($p['total']),
        'label' => $p['label'],
        'key'   => $p['source'] === 'rule' ? (string) $keys[$p['rule']] : null,
        'short' => $p['short'],
    ]);
    exit;
}

// ── Enregistrement ───────────────────────────────────────────────────────────
$errors = $warnings = [];
if ($action === 'save') {
    eng_check_token();
    $config = eng_config_from_post($_POST, $sessions, $org);
    $check  = eng_validate_config($config, $_POST);
    if (!$check['errors']) {
        eng_save_config($config);
        $_SESSION['ENG_FLASH'] = ['ok' => 'Tarifs enregistrés.', 'warnings' => $check['warnings']];
        header('Location: ' . $ENG_ROOT . 'tarifs.php');
        exit;
    }
    // Erreur : on réaffiche la saisie telle quelle, rien n'est enregistré.
    $errors = $check['errors'];
    $warnings = $check['warnings'];
    $form = [
        'base'    => (string) ($_POST['base'] ?? ''),
        'default' => is_array($_POST['default'] ?? null) ? $_POST['default'] : [],
        'rules'   => eng_posted_rules($_POST),
        'note'    => (string) ($_POST['note'] ?? ''),
        'method'  => eng_clean_method($_POST['method'] ?? ''),
        'champ'   => is_array($_POST['champ'] ?? null) ? $_POST['champ'] + ['on' => '', 'youngCls' => []] : ['on' => '', 'youngCls' => []],
        'tdm'     => eng_tdm_form(eng_clean_tdm($_POST['tdm'] ?? [])),
    ];
} else {
    $config = eng_load_config();
    $form = [
        'base'    => eng_amount_input($config['base'] ?: null),
        'default' => array_map('eng_amount_input', $config['default']),
        'rules'   => array_map(function ($r) {
            $r['grid'] = array_map('eng_amount_input', $r['grid']);
            return $r;
        }, $config['rules']),
        'note'    => $config['note'],
        'method'  => $config['method'],
        'champ'   => eng_champ_form($config['champ'], $org, array_keys($clss)),
        'tdm'     => eng_tdm_form($config['tdm']),
    ];
    if (!empty($config['rules']) || !eng_grid_is_empty($config['default'])) {
        $warnings = eng_validate_config($config)['warnings'];
    }
}

$flash = $_SESSION['ENG_FLASH'] ?? null;
unset($_SESSION['ENG_FLASH']);
if ($flash) $warnings = $flash['warnings'];

// Manche TDM (module TDM présent, épreuves TDM) : bloc des prix par équipe, en tête de page.
$tdmDetected = eng_tdm_detected($ENG_TOUR);
$tdmOn = $tdmDetected && $form['tdm']['on'] !== false;
$tdmCats = $tdmDetected ? eng_tdm_categories() : [];
if ($tdmOn) {
    $missing = [];
    foreach ($tdmCats as $c => $l) if (trim((string) ($form['tdm']['prices'][$c] ?? '')) === '') $missing[] = $l;
    if ($missing && trim((string) $form['tdm']['default']) === '') {
        $warnings[] = 'Manche TDM : aucun prix pour ' . implode(', ', $missing) . ' (ni prix par défaut) : ces équipes ne doivent rien.';
    }
}

/** Saisie du bloc TDM à partir de la configuration (montants au format de saisie). */
function eng_tdm_form(array $tdm)
{
    return ['on' => $tdm['on'], 'prices' => array_map('eng_amount_input', $tdm['prices']), 'default' => eng_amount_input($tdm['default'])];
}

/**
 * Saisie du mode championnat à partir de la configuration enregistrée. Jamais
 * configuré : code territoire tiré de l'organisateur et classes U.. cochées.
 */
function eng_champ_form(array $ch, $org, array $classes)
{
    $fresh = eng_champ_to_json($ch) === '';
    return [
        'on'       => $ch['on'] ? '1' : '',
        'level'    => $ch['level'],
        'prefix'   => $fresh ? eng_champ_prefix_from_org($org, $ch['level']) : $ch['prefix'],
        'young'    => eng_amount_input($ch['young']),
        'adult'    => eng_amount_input($ch['adult']),
        'youngCls' => $fresh ? eng_champ_default_young($classes) : $ch['youngCls'],
    ];
}

/**
 * Cases à cocher d'une liste de codes. Un code enregistré mais absent de la
 * compétition (division supprimée depuis) reste affiché, coché, et signalé.
 */
function eng_chips($name, array $known, array $checked)
{
    $all = $known;
    foreach ($checked as $c) {
        if (!isset($all[$c])) $all[$c] = null;
    }
    $html = '';
    foreach ($all as $code => $descr) {
        $code = (string) $code;   // un code club tout en chiffres (1099197) devient une clé entière en PHP
        $on = in_array($code, $checked, true);
        $title = $descr === null ? 'Code absent de cette compétition' : $descr;
        $html .= '<label class="chip' . ($descr === null ? ' unknown' : '') . '" title="' . eng_h($title) . '">'
            . '<input type="checkbox" name="' . eng_h($name) . '[]" value="' . eng_h($code) . '"' . ($on ? ' checked' : '') . '>'
            . eng_h($code) . '</label>';
    }
    return $html;
}

/** Ligne de saisie d'une grille : une case par nombre de départs. */
function eng_grid_inputs($name, array $values, $sessions)
{
    $html = '<div class="grid">';
    for ($n = 1; $n <= $sessions; $n++) {
        $html .= '<label><span>' . $n . ' départ' . ($n > 1 ? 's' : '') . '</span>'
            . '<input type="text" inputmode="decimal" name="' . eng_h($name) . '[' . $n . ']" value="'
            . eng_h($values[$n] ?? '') . '" placeholder="—"></label>';
    }
    return $html . '</div>';
}

/**
 * Critère de club d'une règle : liste du mode, puis les clubs à cocher (visibles
 * pour « Clubs choisis » seulement).
 */
function eng_club_field($p, array $r, array $clubs, $org)
{
    $mode = (string) ($r['club'] ?? 'all');
    if (!isset(eng_club_modes()[$mode])) $mode = 'all';
    $checked = is_array($r['clubs'] ?? null) ? array_map('strtoupper', $r['clubs']) : [];
    $orgText = $org !== '' ? $org . (($clubs[$org] ?? '') !== '' ? ' — ' . $clubs[$org] : '') : 'non renseigné';
    $html = '<div class="field"><b>Clubs</b> <small>club organisateur : ' . eng_h($orgText) . '</small><div>'
        . '<select class="club-mode" name="' . eng_h($p) . '[club]">';
    foreach (eng_club_modes() as $k => $l) {
        $html .= '<option value="' . eng_h($k) . '"' . ($k === $mode ? ' selected' : '') . '>' . eng_h($l) . '</option>';
    }
    return $html . '</select></div><div class="chips club-list"' . ($mode === 'list' ? '' : ' hidden') . '>'
        . eng_chips($p . '[clubs]', $clubs, $checked) . '</div></div>';
}

/** Bloc d'une règle. $i vaut « __I__ » dans le modèle utilisé pour en ajouter. */
function eng_rule_block($i, array $r, array $divs, array $clss, array $clubs, $org, $sessions)
{
    $p = 'rules[' . $i . ']';
    $div = is_array($r['div'] ?? null) ? array_map('strtoupper', $r['div']) : [];
    $cls = is_array($r['cls'] ?? null) ? array_map('strtoupper', $r['cls']) : [];
    return '<div class="rule" data-i="' . eng_h($i) . '">'
        . '<div class="rule-head"><span class="num"></span>'
        . '<input type="text" class="label" name="' . $p . '[label]" maxlength="60" placeholder="Libellé (ex. Jeunes)" value="' . eng_h($r['label'] ?? '') . '">'
        . '<span class="tools">'
        . '<button type="button" data-move="-1" title="Monter">▲</button>'
        . '<button type="button" data-move="1" title="Descendre">▼</button>'
        . '<button type="button" data-del title="Supprimer la règle">✕</button>'
        . '</span></div>'
        . '<div class="field"><b>Divisions</b> <small>aucune cochée = toutes</small><div class="chips">'
        . eng_chips($p . '[div]', $divs, $div) . '</div></div>'
        . '<div class="field"><b>Classes</b> <small>aucune cochée = toutes</small><div class="chips">'
        . eng_chips($p . '[cls]', $clss, $cls) . '</div></div>'
        . eng_club_field($p, $r, $clubs, $org)
        . '<label class="field prio"><input type="checkbox" name="' . $p . '[prio]" value="1"' . (!empty($r['prio']) ? ' checked' : '') . '> '
        . '<b>Prioritaire sur le tarif championnat</b> <small>s\'applique aussi aux archers du territoire, avant le prix jeune / adulte '
        . '(ex. club hôte moins cher).<br>Dans « Clubs » ci-dessus, choisissez soit <b>« Club organisateur »</b> si l\'organisateur '
        . 'de la compétition est le club hôte, soit <b>« Clubs choisis »</b> en cochant le club hôte si l\'organisateur est un comité'
        . (preg_match('/^\d+000$/', (string) $org) ? ' (c\'est le cas ici : ' . eng_h($org) . ', utilisez « Clubs choisis »)' : '')
        . '.</small></label>'
        . '<div class="field"><b>Prix total selon le nombre de départs</b>'
        . eng_grid_inputs($p . '[grid]', is_array($r['grid'] ?? null) ? $r['grid'] : [], $sessions) . '</div>'
        . '</div>';
}

$PAGE_TITLE = 'Greffe - Tarifs';
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
#eng {
    /* Couleurs : variables d'IANSEO (Common/Styles/colors.css), redéfinies par le module THEME pour chaque palette
       et pour le mode sombre. États : --text-success / --text-danger / --text-warning mêlées à --black (texte) ou à
       --row-background (fonds), lisibles dans les deux modes. */
    --bleu:var(--header-td, var(--header-dark)); --bandeau:var(--header-background, var(--header-dark));
    --teinte:color-mix(in srgb, var(--thm-link, var(--header-dark)) 9%, var(--row-background)); --sur-bleu:var(--row-main-text); --bleu-fonce:var(--main-text); --bleu-clair:var(--table-background);
    --lien:var(--thm-link, var(--header-dark));
    --gris:var(--text-dark); --sous:color-mix(in srgb, var(--text-muted) 65%, var(--black)); --bord:var(--input-border); --fond:var(--header-light);
    --carte:var(--row-background); --champ:var(--row-background); --champ-texte:var(--black);
    --vert:color-mix(in srgb, var(--text-success) 60%, var(--black)); --ok-fond:color-mix(in srgb, var(--text-success) 14%, var(--row-background)); --ok-bord:color-mix(in srgb, var(--text-success) 45%, var(--row-background));
    --rouge:color-mix(in srgb, var(--text-danger) 70%, var(--black)); --err-fond:color-mix(in srgb, var(--text-danger) 14%, var(--row-background)); --err-bord:color-mix(in srgb, var(--text-danger) 45%, var(--row-background));
    --orange:color-mix(in srgb, var(--text-warning) 50%, var(--black)); --warn-fond:color-mix(in srgb, var(--text-warning) 16%, var(--row-background)); --warn-bord:color-mix(in srgb, var(--text-warning) 55%, var(--row-background));
       max-width:980px; margin:0 auto;
       color:var(--gris); font-size:13px; }
#eng .card { border:1px solid var(--bord); border-radius:12px; background:var(--carte); margin-bottom:16px; }
#eng .card > h3 { margin:0; padding:10px 14px; font-size:14px; color:var(--bleu-fonce);
                  background:var(--teinte); border-bottom:1px solid var(--bord); border-radius:11px 11px 0 0; }
#eng .card > div { padding:14px; }
#eng .banner { background:var(--teinte); border-left:4px solid var(--lien);
               border-radius:8px; padding:10px 14px; margin-bottom:16px; }
#eng .banner b { color:var(--bleu-fonce); }
#eng .msg { border-radius:8px; padding:10px 14px; margin-bottom:12px; }
#eng .msg ul { margin:4px 0 0 18px; padding:0; }
#eng .msg.ok   { background:var(--ok-fond); border:1px solid var(--ok-bord); color:var(--vert); }
#eng .msg.err  { background:var(--err-fond); border:1px solid var(--err-bord); color:var(--rouge); }
#eng .msg.warn { background:var(--warn-fond); border:1px solid var(--warn-bord); color:var(--orange); }
#eng .rule { border:1px solid var(--bord); border-radius:6px; padding:10px 12px; margin-bottom:10px; background:var(--fond); }
#eng .rule.hit { border-color:var(--lien); box-shadow:0 0 0 2px var(--bleu-clair); }
#eng .rule-head { display:flex; align-items:center; gap:8px; margin-bottom:6px; }
#eng .rule-head .num { font-weight:bold; color:var(--bleu-fonce); min-width:22px; }
#eng .rule-head .label { flex:1; font-weight:600; }
#eng .tools button { border:1px solid var(--bord); background:var(--carte); border-radius:4px; cursor:pointer; padding:2px 7px; }
#eng .tools button:hover { background:var(--bleu-clair); }
#eng .field { margin:8px 0 0; }
#eng .field small { color:var(--sous); }
#eng .chips { display:flex; flex-wrap:wrap; gap:4px; margin-top:4px; }
#eng .chip { display:inline-flex; align-items:center; gap:3px; border:1px solid var(--bord); background:var(--carte);
             border-radius:12px; padding:1px 8px 1px 4px; cursor:pointer; font-size:12px; }
#eng .chip:has(input:checked) { background:var(--bandeau); border-color:var(--bleu); color:var(--sur-bleu); }
#eng .chip.unknown { border-style:dashed; border-color:var(--rouge); }
#eng .grid { display:flex; flex-wrap:wrap; gap:8px; margin-top:4px; }
#eng .grid label { display:flex; flex-direction:column; font-size:11px; color:var(--sous); }
#eng input[type=text] { background:var(--champ); color:var(--champ-texte); padding:5px 7px; border:2px solid var(--bord); border-radius:8px; font-size:13px; }
#eng .grid input { width:78px; text-align:right; }
#eng textarea { display:block; width:100%; box-sizing:border-box; margin:4px 0 6px; background:var(--champ); color:var(--champ-texte);
                padding:5px 7px; border:2px solid var(--bord); border-radius:8px; font:inherit; }
#eng button.small { padding:3px 10px; font-size:12px; }
#eng .chips[hidden] { display:none; }
#eng select { background:var(--champ); color:var(--champ-texte); padding:5px 7px; border:2px solid var(--bord); border-radius:8px; font-size:13px; }
#eng button.primary { background:var(--bandeau); border:1px solid var(--bleu); color:var(--sur-bleu); font-weight:700;
                      padding:9px 20px; font-size:14px; border-radius:10px; cursor:pointer; }
#eng button.primary:hover { opacity:.85; }
#eng button.secondary { background:var(--carte); border:1px solid var(--lien); color:var(--lien); font-weight:700;
                        padding:6px 14px; border-radius:10px; cursor:pointer; }
#eng .layout { display:flex; gap:16px; align-items:flex-start; }
#eng .layout > .main { flex:1; min-width:0; }
#eng .layout > .side { width:270px; position:sticky; top:10px; }
#eng .preview .total { font-size:26px; font-weight:bold; color:var(--bleu-fonce); margin:10px 0 2px; }
#eng .preview .rule-name { font-weight:600; }
#eng .preview .short { color:var(--orange); margin-top:6px; display:none; }
#eng .preview label { display:block; margin-bottom:8px; }
#eng .preview select { width:100%; margin-top:2px; }
#eng .help { color:var(--sous); font-size:12px; margin:0 0 10px; }
#eng .savebar { display:flex; align-items:center; gap:12px; }
#eng .dirty { color:var(--orange); display:none; }
#eng .champ-row { display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end; margin-top:8px; }
#eng .champ-row label { display:flex; flex-direction:column; font-size:11px; color:var(--sous); }
#eng .champ-row input[type=text] { width:90px; }
#eng .champ-row input.amount { text-align:right; }
#eng .switch { font-weight:600; cursor:pointer; }
#eng .champ-body[hidden], #eng .champ-note[hidden] { display:none; }
#eng label.prio { display:block; cursor:pointer; }
#eng:not(.champ-mode) label.prio { display:none; }
#eng .champ-note { background:var(--bleu-clair); border-radius:5px; padding:6px 10px; margin:0 0 10px; }
#eng .card.champ-on { border-color:var(--lien); box-shadow:0 0 0 2px var(--bleu-clair); }
@media (max-width: 860px) { #eng .layout { flex-direction:column; } #eng .layout > .side { width:auto; position:static; } }
</style>

<div id="eng"<?= !empty($form['champ']['on']) ? ' class="champ-mode"' : '' ?>>
    <?= eng_nav('tarifs') ?>

    <div class="banner">
        <b><?= eng_h($tour->ToName ?? '') ?></b><br>
        <?= $sessions ?> session<?= $sessions > 1 ? 's' : '' ?> : chaque grille a <?= $sessions ?> case<?= $sessions > 1 ? 's' : '' ?>,
        une par nombre de départs. Les prix sont des <b>totaux</b> (ex. 2 départs = 17 €), pas des prix par départ.
    </div>

    <?php if ($flash): ?>
        <div class="msg ok"><?= eng_h($flash['ok']) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="msg err"><b>Rien n'a été enregistré.</b> Corrigez :
            <ul><?php foreach ($errors as $e): ?><li><?= eng_h($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($warnings): ?>
        <div class="msg warn"><b>À vérifier :</b>
            <ul><?php foreach ($warnings as $w): ?><li><?= eng_h($w) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form id="eng-form" method="post" action="<?= eng_h($ENG_ROOT . 'tarifs.php') ?>">
        <?= eng_token_field() ?>
        <input type="hidden" name="action" value="save">

        <div class="layout">
            <div class="main">
                <?php if ($tdmDetected): ?>
                <div class="card<?= $tdmOn ? ' champ-on' : '' ?>" id="tdm">
                    <h3>Manche du Trophée des Mixtes (TDM)</h3>
                    <div>
                        <input type="hidden" name="tdm[seen]" value="1">
                        <label class="switch"><input type="checkbox" name="tdm[on]" value="1"<?= $tdmOn ? ' checked' : '' ?>>
                            Inscription par équipe</label>
                        <p class="help" style="margin:4px 0 0">Cette compétition est une manche TDM (module TDM). L'inscription se règle
                            <b>par équipe</b> : un prix par catégorie, quel que soit le départ. Les pages Paiements, Rapport et les reçus
                            listent alors les équipes ; les archers sans équipe ne doivent rien. Décochez pour revenir aux règles par archer
                            ci-dessous.</p>
                        <div class="champ-body"<?= $tdmOn ? '' : ' hidden' ?>>
                            <div class="champ-row">
                                <?php foreach ($tdmCats as $c => $l): ?>
                                <label><?= eng_h($l) ?>
                                    <input type="text" class="amount" inputmode="decimal" name="tdm[prices][<?= eng_h($c) ?>]"
                                        value="<?= eng_h($form['tdm']['prices'][$c] ?? '') ?>" placeholder="défaut"></label>
                                <?php endforeach; ?>
                                <label>Prix par défaut
                                    <input type="text" class="amount" inputmode="decimal" name="tdm[default]" value="<?= eng_h($form['tdm']['default'] ?? '') ?>"></label>
                            </div>
                            <p class="help" style="margin:6px 0 0">Prix <b>par équipe</b> (pour ses deux archers). Le prix par défaut sert aux
                                catégories laissées vides.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php $ch = $form['champ']; $chOn = !empty($ch['on']); ?>
                <div class="card<?= $chOn ? ' champ-on' : '' ?>" id="champ">
                    <h3>Mode championnat</h3>
                    <div>
                        <label class="switch"><input type="checkbox" name="champ[on]" value="1"<?= $chOn ? ' checked' : '' ?>>
                            Championnat départemental ou régional</label>
                        <p class="help" style="margin:4px 0 0">Un prix unique jeune ou adulte pour les archers du territoire, quel
                            que soit le nombre de départs. Les archers des autres départements ou régions suivent les règles ci-dessous.</p>
                        <div class="champ-body"<?= $chOn ? '' : ' hidden' ?>>
                            <div class="champ-row">
                                <label>Niveau
                                    <select name="champ[level]" id="champ-level">
                                        <?php foreach (eng_champ_levels() as $k => $l): ?><option value="<?= eng_h($k) ?>"<?= $k === ($ch['level'] ?? 'dep') ? ' selected' : '' ?>><?= eng_h($l) ?></option><?php endforeach; ?>
                                    </select></label>
                                <label>Code du territoire
                                    <input type="text" inputmode="numeric" name="champ[prefix]" id="champ-prefix" maxlength="4"
                                        value="<?= eng_h($ch['prefix'] ?? '') ?>" placeholder="1099"
                                        data-dep="<?= eng_h(eng_champ_prefix_from_org($org, 'dep')) ?>" data-reg="<?= eng_h(eng_champ_prefix_from_org($org, 'reg')) ?>"></label>
                                <label>Tarif jeune
                                    <input type="text" class="amount" inputmode="decimal" name="champ[young]" value="<?= eng_h($ch['young'] ?? '') ?>" placeholder="7"></label>
                                <label>Tarif adulte
                                    <input type="text" class="amount" inputmode="decimal" name="champ[adult]" value="<?= eng_h($ch['adult'] ?? '') ?>" placeholder="10"></label>
                            </div>
                            <p class="help" style="margin:6px 0 0">Le code du territoire est le début du code club FFTA : 4 chiffres pour un
                                département (1099), 2 pour une région (10). Organisateur de la compétition :
                                <b><?= eng_h($org !== '' ? $org : 'non renseigné') ?></b>.
                                <span id="champ-count" data-clubs="<?= eng_h(json_encode(array_map('strval', array_keys($clubs)))) ?>"></span></p>
                            <div class="field"><b>Classes jeunes</b> <small>les autres classes paient le tarif adulte</small><div class="chips">
                                <?= eng_chips('champ[youngCls]', $clss, is_array($ch['youngCls'] ?? null) ? array_map('strtoupper', $ch['youngCls']) : []) ?></div></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3>Règles tarifaires</h3>
                    <div>
                        <p class="champ-note" id="champ-note"<?= $chOn ? '' : ' hidden' ?>>Mode championnat actif : ces règles et la
                            grille par défaut ne s'appliquent qu'aux archers <b>hors territoire</b>, sauf les règles cochées
                            « Prioritaire sur le tarif championnat », qui passent aussi avant le prix jeune / adulte.</p>
                        <p class="help">Pour chaque archer, <b>la première règle qui correspond</b> à sa division, sa
                            classe et son club s'applique. L'ordre compte : placez les règles les plus précises en haut
                            (par exemple « Jeunes du club organisateur » avant « Jeunes »).</p>
                        <div id="rules">
                            <?php foreach (array_values($form['rules']) as $i => $r) echo eng_rule_block($i, $r, $divs, $clss, $clubs, $org, $sessions); ?>
                        </div>
                        <button type="button" class="secondary" id="add-rule">+ Ajouter une règle</button>
                    </div>
                </div>

                <div class="card">
                    <h3>Si aucune règle ne correspond</h3>
                    <div>
                        <div class="field"><b>Grille par défaut</b> <small>facultative : toute la grille, ou rien</small>
                            <?= eng_grid_inputs('default', $form['default'], $sessions) ?></div>
                        <div class="field"><b>Tarif de base, par départ</b>
                            <small>utilisé seulement si la grille par défaut est vide : total = tarif × nombre de départs</small>
                            <div class="grid"><label><span>&nbsp;</span>
                                <input type="text" inputmode="decimal" name="base" value="<?= eng_h($form['base']) ?>" placeholder="0"></label></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3>Paiements</h3>
                    <div>
                        <div class="field"><b>Mode de paiement par défaut</b>
                            <small>proposé sur chaque ligne de la page Paiements et pour le règlement d'un club ; il se change archer par archer</small>
                            <select name="method">
                                <?php foreach (eng_methods() as $k => $l): ?><option value="<?= eng_h($k) ?>"<?= $k === $form['method'] ? ' selected' : '' ?>><?= eng_h($l) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3>Reçus</h3>
                    <div>
                        <div class="field"><b>Mention en pied de reçu</b>
                            <small>facultative, imprimée sur les reçus et récapitulatifs ; vide = aucune mention</small>
                            <textarea name="note" rows="3" maxlength="<?= ENG_NOTE_MAX ?>"
                                placeholder="Ex. : <?= eng_h(ENG_NOTE_SUGGESTION) ?>"><?= eng_h($form['note']) ?></textarea>
                            <button type="button" class="secondary small" id="note-suggest"
                                data-text="<?= eng_h(ENG_NOTE_SUGGESTION) ?>">Insérer la mention habituelle des associations</button>
                            <p class="help" style="margin-top:6px">À n'utiliser que si elle s'applique à votre club : renseignez-vous
                                auprès de votre trésorier.</p>
                        </div>
                    </div>
                </div>

                <div class="savebar">
                    <button class="primary" type="submit">Enregistrer les tarifs</button>
                    <span class="dirty" id="dirty">Modifications non enregistrées</span>
                </div>
            </div>

            <div class="side">
                <div class="card preview">
                    <h3>Aperçu</h3>
                    <div>
                        <p class="help">Calculé sur la saisie en cours, même non enregistrée.</p>
                        <label>Division
                            <select name="p_div"><?php foreach ($divs as $c => $d): ?>
                                <option value="<?= eng_h($c) ?>"><?= eng_h($c . ($d !== '' ? ' — ' . $d : '')) ?></option>
                            <?php endforeach; ?></select></label>
                        <label>Classe
                            <select name="p_cls"><?php foreach ($clss as $c => $d): ?>
                                <option value="<?= eng_h($c) ?>"><?= eng_h($c . ($d !== '' ? ' — ' . $d : '')) ?></option>
                            <?php endforeach; ?></select></label>
                        <label>Club
                            <select name="p_club">
                                <?php if ($org !== ''): ?><option value="<?= eng_h($org) ?>">Club organisateur (<?= eng_h($org) ?>)</option><?php endif; ?>
                                <option value="">Un autre club</option>
                                <?php foreach ($clubs as $c => $d): if ((string) $c === $org) continue; ?>
                                <option value="<?= eng_h($c) ?>"><?= eng_h($c . ($d !== '' ? ' — ' . $d : '')) ?></option>
                                <?php endforeach; ?></select></label>
                        <label>Nombre de départs
                            <select name="p_n"><?php for ($n = 1; $n <= $sessions; $n++): ?>
                                <option value="<?= $n ?>"><?= $n ?></option>
                            <?php endfor; ?></select></label>
                        <div class="total" id="pv-total">—</div>
                        <div>Règle : <span class="rule-name" id="pv-label">—</span></div>
                        <div class="short" id="pv-short">Grille incomplète : dernier total saisi appliqué.</div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <template id="rule-template"><?= eng_rule_block('__I__', [], $divs, $clss, $clubs, $org, $sessions) ?></template>
    <?= eng_footer() ?>
</div>

<script>
(function () {
    var form = document.getElementById('eng-form');
    var rules = document.getElementById('rules');
    var tpl = document.getElementById('rule-template');
    var next = rules.querySelectorAll('.rule').length;
    var dirty = false;

    function renumber() {
        rules.querySelectorAll('.rule').forEach(function (el, k) {
            el.querySelector('.num').textContent = (k + 1) + '.';
        });
    }

    function markDirty() {
        dirty = true;
        document.getElementById('dirty').style.display = 'inline';
    }

    document.getElementById('add-rule').addEventListener('click', function () {
        var holder = document.createElement('div');
        holder.innerHTML = tpl.innerHTML.replace(/__I__/g, 'n' + (next++));
        var el = holder.firstElementChild;
        rules.appendChild(el);
        renumber();
        el.querySelector('.label').focus();
        markDirty();
        preview();
    });

    // Critère de club : les clubs à cocher n'apparaissent que pour « Clubs choisis ».
    rules.addEventListener('change', function (e) {
        if (!e.target.classList.contains('club-mode')) return;
        e.target.closest('.field').querySelector('.club-list').hidden = e.target.value !== 'list';
    });

    // Mode championnat : bloc replié quand il est coupé, code territoire proposé selon le niveau.
    // Manche TDM : prix par équipe repliés quand l'inscription par équipe est décochée.
    var tdm = document.getElementById('tdm');
    if (tdm) {
        var tdmOn = form.elements['tdm[on]'];
        tdmOn.addEventListener('change', function () {
            tdm.querySelector('.champ-body').hidden = !tdmOn.checked;
            tdm.classList.toggle('champ-on', tdmOn.checked);
        });
    }
    var champ = document.getElementById('champ');
    var chOn = form.elements['champ[on]'];
    var chPrefix = document.getElementById('champ-prefix');
    var chCount = document.getElementById('champ-count');
    var chClubs = JSON.parse(chCount.dataset.clubs || '[]');
    function champUi() {
        champ.querySelector('.champ-body').hidden = !chOn.checked;
        document.getElementById('champ-note').hidden = !chOn.checked;
        champ.classList.toggle('champ-on', chOn.checked);
        document.getElementById('eng').classList.toggle('champ-mode', chOn.checked);
        var p = chPrefix.value.replace(/\D/g, '');
        var n = p === '' ? 0 : chClubs.filter(function (c) { return c.indexOf(p) === 0; }).length;
        chCount.textContent = p === '' ? '' : n + ' club' + (n > 1 ? 's' : '') + ' de la compétition sur ' + chClubs.length
            + (n > 1 ? ' commencent' : ' commence') + ' par ' + p + '.';
    }
    chOn.addEventListener('change', champUi);
    chPrefix.addEventListener('input', champUi);
    document.getElementById('champ-level').addEventListener('change', function (e) {
        var other = e.target.value === 'reg' ? 'dep' : 'reg';
        if (chPrefix.value === '' || chPrefix.value === chPrefix.dataset[other]) chPrefix.value = chPrefix.dataset[e.target.value] || '';
        chPrefix.maxLength = e.target.value === 'reg' ? 2 : 4;
        champUi();
    });
    chPrefix.maxLength = document.getElementById('champ-level').value === 'reg' ? 2 : 4;
    champUi();

    var suggest = document.getElementById('note-suggest');
    suggest.addEventListener('click', function () {
        var note = form.elements['note'];
        var text = suggest.dataset.text;
        if (note.value.indexOf(text) !== -1) return;
        note.value = note.value.trim() === '' ? text : note.value.replace(/\s+$/, '') + '\n' + text;
        markDirty();
    });

    rules.addEventListener('click', function (e) {
        var btn = e.target.closest('button');
        if (!btn) return;
        var rule = btn.closest('.rule');
        if (btn.hasAttribute('data-del')) {
            var name = rule.querySelector('.label').value || 'cette règle';
            if (!confirm('Supprimer ' + name + ' ?')) return;
            rule.remove();
        } else if (btn.dataset.move === '-1' && rule.previousElementSibling) {
            rules.insertBefore(rule, rule.previousElementSibling);
        } else if (btn.dataset.move === '1' && rule.nextElementSibling) {
            rules.insertBefore(rule.nextElementSibling, rule);
        } else {
            return;
        }
        renumber();
        markDirty();
        preview();
    });

    // Aperçu : le formulaire courant part au moteur PHP, au plus une requête à la fois.
    var timer = null, pending = false, running = false;
    function preview() {
        clearTimeout(timer);
        timer = setTimeout(run, 200);
    }
    function run() {
        if (running) { pending = true; return; }
        running = true;
        var data = new FormData(form);
        data.set('action', 'preview');
        // getAttribute : form.action désignerait le champ caché name="action".
        fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                document.getElementById('pv-total').textContent = j.total;
                document.getElementById('pv-label').textContent = j.label;
                document.getElementById('pv-short').style.display = j.short ? 'block' : 'none';
                rules.querySelectorAll('.rule').forEach(function (el) {
                    el.classList.toggle('hit', j.key === el.dataset.i);
                });
            })
            .catch(function () { document.getElementById('pv-total').textContent = '?'; })
            .finally(function () {
                running = false;
                if (pending) { pending = false; run(); }
            });
    }

    form.addEventListener('input', function (e) {
        if (!/^p_/.test(e.target.name)) markDirty();
        preview();
    });
    form.addEventListener('change', function (e) {
        if (e.target.type === 'checkbox') markDirty();
        preview();
    });
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });

    renumber();
    preview();
<?php if ($errors): ?>
    markDirty();
<?php endif; ?>
})();
</script>
<?php include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php'); ?>
