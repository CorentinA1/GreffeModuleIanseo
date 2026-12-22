<?php
/**
 * editions.php — GREFFE : toutes les éditions PDF du module sur une page.
 *
 * Un seul choix de départ en haut de page (recopié à l'envoi dans les listes et les plans), puis quatre sections par
 * usage, en cartes compactes (options repliées) : listes des participants (liste papier, par clubs, par catégories, par
 * ordre alphabétique), plans de cible (liste par cible, plan des blasons, plan de terrain), clubs et remise des prix
 * (récapitulatif d'un club, de tous les clubs, médailles), trésorier (bilan, état des chèques, état complet). La page ne fait que des liens vers les PDF existants (liste.php, plan.php, plan-illustre.php, plan-terrain.php,
 * clubs.php, categories.php, alphabetique.php, medailles.php, recu.php, reporting.php) ; lecture seule, comme eux. Le reçu d'un archer reste sur sa ligne,
 * dans Paiements ; les PDF et CSV restent aussi dans Rapport - Bilan.
 */
define('ENG_ACCESS', 'read');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/accounts.php';
require_once __DIR__ . '/lib/report.php';

$tour     = eng_tournament();
$accounts = eng_load_accounts($ENG_TOUR, eng_load_config());
$report   = eng_report($accounts);
$rep      = $ENG_ROOT . 'reporting.php';

// Clubs ayant au moins un archer inscrit (récapitulatif d'un club).
$clubs = [];
foreach ($accounts as $a) {
    if ($a['n'] > 0) $clubs[$a['club_id']] = trim($a['club_code'] . ' — ' . $a['club_name'], ' —');
}
asort($clubs, SORT_FLAG_CASE | SORT_STRING);
$hasCheques = isset($report['methods']['cheque']);
$ses = intval($_GET['depart'] ?? 0);   // départ filtré dans Paiements, présélectionné

$PAGE_TITLE = 'Greffe - Éditions';
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
#eng {
    /* Couleurs : variables d'IANSEO (Common/Styles/colors.css), redéfinies par le module THEME pour chaque palette
       et pour le mode sombre. */
    --bleu:var(--header-td, var(--header-dark)); --bandeau:var(--header-background, var(--header-dark));
    --teinte:color-mix(in srgb, var(--thm-link, var(--header-dark)) 9%, var(--row-background)); --sur-bleu:var(--row-main-text); --bleu-fonce:var(--main-text); --bleu-clair:var(--table-background);
    --lien:var(--thm-link, var(--header-dark));
    --gris:var(--text-dark); --sous:color-mix(in srgb, var(--text-muted) 65%, var(--black)); --bord:var(--input-border);
    --carte:var(--row-background); --champ:var(--row-background); --champ-texte:var(--black);
    max-width:980px; margin:0 auto; color:var(--gris); font-size:13px; }
#eng .depart { display:flex; flex-wrap:wrap; gap:8px 12px; align-items:center; margin:0 0 16px; padding:9px 14px;
               background:var(--bleu-clair); border:1px solid var(--bord); border-radius:6px; }
#eng .depart b { color:var(--bleu-fonce); font-size:14px; }
#eng .group { margin:0 0 16px; }
#eng .group h3 { margin:0 0 8px; font-size:14px; color:var(--bleu-fonce); border-bottom:2px solid var(--bleu-clair); padding-bottom:4px; }
#eng .group h3 small { font-weight:400; color:var(--sous); font-size:12px; margin-left:6px; }
#eng .cards { display:grid; grid-template-columns:repeat(auto-fill, minmax(225px, 1fr)); gap:10px; }
#eng .card { border:1px solid var(--bord); border-radius:12px; background:var(--carte); padding:10px 12px; margin:0;
             display:flex; flex-direction:column; gap:6px; min-width:0; }
#eng .card > h3:first-of-type { margin:-10px -12px 12px; padding:9px 12px; border-bottom:1px solid var(--bord); border-radius:11px 11px 0 0; background:var(--teinte); }
#eng .card b { color:var(--bleu-fonce); }
#eng .card p { margin:0; color:var(--sous); font-size:12px; }
#eng .card .row { display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin-top:auto; padding-top:2px; }
#eng .card details { font-size:12px; }
#eng .card details summary { cursor:pointer; color:var(--lien); }
#eng .card details > div { display:flex; flex-direction:column; gap:4px; margin-top:4px; }
#eng .sub { color:var(--sous); font-size:11px; }
#eng .scope { font-size:11px; color:var(--sous); }
#eng select { padding:4px 7px; border:2px solid var(--bord); background:var(--champ); color:var(--champ-texte);
              border-radius:8px; font-size:13px; max-width:100%; }
#eng button { border-radius:10px; cursor:pointer; padding:4px 12px; font-size:12px; font-weight:700;
              background:var(--bandeau); border:1px solid var(--bleu); color:var(--sur-bleu); }
#eng button:hover { opacity:.85; }
#eng button:disabled { opacity:.5; cursor:default; }
</style>

<div id="eng">
    <?= eng_nav('editions') ?>

    <div class="depart">
        <label for="eng-depart"><b>Départ</b></label>
        <select id="eng-depart">
            <option value="">Tous les départs</option>
            <?php for ($s = 1; $s <= $tour->Sessions; $s++): ?><option value="<?= $s ?>"<?= $ses === $s ? ' selected' : '' ?>>Départ <?= $s ?></option><?php endfor; ?>
        </select>
        <span class="sub">vaut pour les listes des participants et les plans de cible</span>
    </div>

    <div class="group">
        <h3>Listes des participants <small>pour la table de greffe et l'affichage</small></h3>
        <div class="cards">
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'liste.php') ?>" target="_blank" data-depart="liste">
                <input type="hidden" name="depart" value="all">
                <b>Liste papier du greffe</b>
                <p>Ce que doit chaque <?= eng_h(eng_unit(1)) ?>, une colonne par moyen de paiement, à pointer à la main.</p>
                <details><summary>Options</summary><div>
                    <select name="only">
                        <option value="all"><?= eng_unit(1) === 'équipe' ? 'Toutes les équipes' : 'Tous les archers' ?></option>
                        <option value="unpaid">Seulement ceux qui doivent encore</option>
                    </select>
                    <select name="sort">
                        <option value="name">Tri par nom</option>
                        <option value="club">Tri par club</option>
                    </select>
                    <label><input type="checkbox" class="each" value="1"> Une page par départ (tous les départs)</label>
                    <span class="sub">Chaque archer figure au départ où il règle (son premier) ; ses départs suivants le
                        rappellent, pour ne pas le faire payer deux fois.</span>
                </div></details>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'clubs.php') ?>" target="_blank" data-depart="1">
                <input type="hidden" name="depart" value="">
                <b>Par clubs</b>
                <p>Logo et nombre d'archers de chaque club ; catégorie, cible et blason.</p>
                <details><summary>Options</summary><div>
                    <label><input type="checkbox" name="page" value="1"> Une page par club (à remettre à chaque club)</label>
                </div></details>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'categories.php') ?>" target="_blank" data-depart="1">
                <input type="hidden" name="depart" value="">
                <b>Par catégories</b>
                <p>Nombre d'archers de chaque catégorie ; club, cible et blason.</p>
                <details><summary>Options</summary><div>
                    <label><input type="checkbox" name="page" value="1"> Une page par catégorie (à afficher)</label>
                </div></details>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'alphabetique.php') ?>" target="_blank" data-depart="1">
                <input type="hidden" name="depart" value="">
                <b>Par ordre alphabétique</b>
                <p>Un groupe par initiale ; club, catégorie, cible et blason.</p>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
        </div>
    </div>

    <div class="group">
        <h3>Plans de cible <small>pour la table de greffe, l'équipe terrain et la pose des blasons</small></h3>
        <div class="cards">
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'plan.php') ?>" target="_blank" data-depart="1">
                <input type="hidden" name="depart" value="">
                <b>Liste par cible</b>
                <p>Archer par archer, blason en code court (« 60 », « T40 (CL) », « V40 (CO) »).</p>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'plan-illustre.php') ?>" target="_blank" data-depart="1">
                <input type="hidden" name="depart" value="">
                <b>Plan des blasons — Salle 18 m / 25 m</b>
                <p>Chaque butte dessinée avec ses blasons à poser, sans nom d'archer.</p>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'plan-terrain.php') ?>" target="_blank" data-depart="1">
                <input type="hidden" name="depart" value="">
                <b>Plan de terrain — TAE</b>
                <p>Vue de dessus : chaque cible à sa distance, nombre de buttes par distance.</p>
                <details><summary>Options</summary><div>
                    <label><input type="checkbox" name="simple" value="1"> Version simplifiée : cibles semblables regroupées, une page par départ</label>
                </div></details>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
        </div>
    </div>

    <div class="group">
        <h3>Clubs et remise des prix <small>tous les départs</small></h3>
        <div class="cards">
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'recu.php') ?>" target="_blank">
                <b>Récapitulatif d'un club</b>
                <p>Ses <?= eng_h(eng_unit(null)) ?>, ce qu'<?= eng_unit(1) === 'équipe' ? 'elles' : 'ils' ?> doivent et ce qui est réglé.</p>
                <select name="club"<?= $clubs ? '' : ' disabled' ?>>
                    <?php foreach ($clubs as $id => $l): ?><option value="<?= $id ?>"><?= eng_h($l) ?></option><?php endforeach; ?>
                    <?php if (!$clubs): ?><option>Aucun archer inscrit</option><?php endif; ?>
                </select>
                <div class="row"><button type="submit"<?= $clubs ? '' : ' disabled' ?>>Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'recu.php') ?>" target="_blank">
                <input type="hidden" name="club" value="all">
                <b>Récapitulatifs de tous les clubs</b>
                <p>Un récapitulatif par club, à la suite, dans un seul PDF.</p>
                <div class="row"><button type="submit"<?= $clubs ? '' : ' disabled' ?>>Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($ENG_ROOT . 'medailles.php') ?>" target="_blank">
                <b>Médailles à prévoir</b>
                <p>Or, argent et bronze à commander d'après le nombre d'archers de chaque catégorie.</p>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
        </div>
    </div>

    <div class="group">
        <h3>Trésorier <small>après le concours, tous les départs</small></h3>
        <div class="cards">
            <form class="card" method="get" action="<?= eng_h($rep) ?>" target="_blank">
                <input type="hidden" name="bilan" value="1">
                <b>Bilan financier</b>
                <p>Résumé, totaux par moyen de paiement, impayés par départ.</p>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($rep) ?>" target="_blank">
                <input type="hidden" name="cheques" value="1">
                <b>État des chèques</b>
                <p>Bordereau de remise en banque.</p>
                <div class="row"><button type="submit"<?= $hasCheques ? '' : ' disabled' ?>>Éditer</button>
                    <?php if (!$hasCheques): ?><span class="sub">Aucun chèque enregistré.</span><?php endif; ?></div>
            </form>
            <form class="card" method="get" action="<?= eng_h($rep) ?>" target="_blank">
                <input type="hidden" name="pdf" value="1">
                <b>État complet</b>
                <p>Synthèse, ventilations par moyen, club, règle et départ, listes de contrôle.</p>
                <div class="row"><button type="submit">Éditer</button></div>
            </form>
        </div>
    </div>

    <?= eng_footer() ?>
</div>

<script>
// Un seul choix de départ : recopié au moment de l'envoi dans chaque édition qui en dépend. Liste papier : « all »
// (tous) ou « each » (une page par départ) quand tous les départs sont choisis.
(function () {
    var sel = document.getElementById('eng-depart');
    document.querySelectorAll('#eng form[data-depart]').forEach(function (f) {
        f.addEventListener('submit', function () {
            var v = sel.value, h = f.elements.depart;
            if (f.getAttribute('data-depart') === 'liste') {
                var each = f.querySelector('input.each');
                h.value = v !== '' ? v : (each && each.checked ? 'each' : 'all');
            } else {
                h.value = v;
            }
        });
    });
})();
</script>
<?php include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php'); ?>
