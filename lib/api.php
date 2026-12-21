<?php
/**
 * lib/api.php — interface du module ENGAGEMENT pour les autres modules (TDM).
 *
 * Contrat stable, numéroté par ENG_API_VERSION : un autre module n'utilise que les fonctions eng_api_*, et vérifie
 * la version avant de s'en servir. Lecture seule.
 *
 * À inclure par une page qui a déjà chargé la configuration d'IANSEO et ouvert une compétition :
 *
 *     $f = $CFG->DOCUMENT_PATH . 'Modules/Custom/ENGAGEMENT/lib/api.php';
 *     if (is_file($f)) { require_once $f; if (eng_api_version() >= 1) { … } }
 *
 * Droits : ceux de lecture des participants (comme les pages de lecture du module).
 */
if (!defined('HTDOCS')) define('HTDOCS', dirname(__DIR__, 4));
if (!defined('ENG_ACCESS')) define('ENG_ACCESS', 'read');
// Inclus depuis une fonction d'un autre module : boot.php lit $CFG, qu'il faut alors aller chercher.
global $CFG;
require_once __DIR__ . '/boot.php';
require_once __DIR__ . '/accounts.php';

// 2 : eng_api_team_prices.
const ENG_API_VERSION = 2;

/** Version de l'interface. */
function eng_api_version()
{
    return ENG_API_VERSION;
}

/**
 * Prix d'inscription d'une équipe, par catégorie, saisis dans les tarifs (manche TDM). Depuis la version 2.
 *
 * @return array|null null si l'inscription par équipe n'est pas active (manche non détectée ou coupée dans les
 *   tarifs). Sinon code de la catégorie => prix (prix par défaut compris), ou null si aucun prix n'est saisi.
 */
function eng_api_team_prices($tourId)
{
    $GLOBALS['ENG_TOUR'] = (int) $tourId;
    $config = eng_load_config();
    if (!eng_tdm_mode($tourId, $config)) return null;
    $out = [];
    foreach (eng_tdm_categories() as $cat => $name) {
        $price = eng_tdm_price($config, $cat, $name);
        $out[$cat] = $price['source'] === 'none' ? null : (float) $price['total'];
    }
    return $out;
}

/**
 * Paiements des équipes d'une manche TDM, si ENGAGEMENT y gère l'inscription par équipe.
 *
 * @return array|null null si le mode TDM n'est pas actif dans ENGAGEMENT (manche non détectée ou coupé dans
 *   les tarifs), ou si le module ne sert pas à cette manche (aucun prix TDM saisi, aucun paiement). Sinon clé d'équipe (tdm_api_team_key) => [
 *     'status' => unpaid | paid | diff | waived,
 *     'method' => clé du moyen (especes, cheque, cb, virement, exonere) ou '',
 *     'date'   => date du paiement « 17/01 » ou '',
 *     'due'    => dû, 'left' => reste à encaisser (montants),
 *   ].
 */
function eng_api_team_payments($tourId)
{
    $GLOBALS['ENG_TOUR'] = (int) $tourId;
    $config = eng_load_config();
    if (!eng_tdm_mode($tourId, $config)) return null;
    $accounts = eng_load_accounts($tourId, $config);
    // Module installé mais pas utilisé pour cette manche (aucun prix TDM, aucun paiement) : TDM garde sa feuille
    // à cocher, sans colonnes vides.
    $used = eng_tdm_to_json($config['tdm'] ?? []) !== '';
    foreach ($accounts as $a) if ($a['payment']) $used = true;
    if (!$used) return null;
    $out = [];
    foreach ($accounts as $a) {
        if ($a['n'] === 0) continue;
        $p = $a['payment'];
        $out[$a['key']] = [
            'status' => $a['status'],
            'method' => $p ? (string) $p['EpMethod'] : '',
            'date'   => $p ? eng_local_time($p['EpCreated'], 'd/m') : '',
            'due'    => $a['due'],
            'left'   => eng_account_amounts($a)['left'],
        ];
    }
    return $out;
}
