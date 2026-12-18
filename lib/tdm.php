<?php
/**
 * lib/tdm.php — mode TDM : sur une manche du Trophée des Mixtes (module TDM), on règle l'inscription d'une ÉQUIPE.
 *
 * Le module TDM n'est pas obligatoire. S'il est installé (Modules/Custom/TDM), on ne passe que par son interface
 * publique (TDM/lib/api.php, fonctions tdm_api_*, version 1 au moins), jamais par le reste de son code.
 *
 * Un compte d'équipe a la même forme qu'un compte d'archer (eng_build_accounts), pour que paiements, règlement
 * d'un club, annulation, régularisation, rapport et reçus servent tels quels :
 *   key       clé de l'équipe donnée par TDM (« T-CL-9900001-2 »), stockée dans EngagementPayments.EpAccount ;
 *   code      '' (pas de licence) ;
 *   name      nom de l'équipe (« Archers de Démoville 2 »), first '' ;
 *   entries   une seule inscription (départ et cible de l'équipe), n = 1 (0 : équipe disparue, paiement orphelin) ;
 *   cats      [code de la catégorie] ;
 *   price     eng_tdm_price ;
 *   team      cat, cat_name, sub, dep_label, members [id, code, name, first, sex].
 * Les archers d'une division TDM sans équipe ne sont pas facturés : la page des paiements les signale.
 */
require_once __DIR__ . '/pricing.php';

/** Interface du module TDM disponible (installé, version compatible) ? */
function eng_tdm_api()
{
    global $CFG;
    static $ok = null;
    if ($ok !== null) return $ok;
    $ok = false;
    $f = dirname(__DIR__, 2) . '/TDM/lib/api.php';
    if (is_file($f)) {
        require_once $f;
        $ok = function_exists('tdm_api_version') && tdm_api_version() >= 1;
    }
    return $ok;
}

/** La compétition est-elle une manche TDM (module présent et épreuves TDM créées) ? */
function eng_tdm_detected($tourId)
{
    static $cache = [];
    if (!isset($cache[$tourId])) $cache[$tourId] = eng_tdm_api() && tdm_api_active($tourId);
    return $cache[$tourId];
}

/** Mode TDM actif pour cette compétition (détectée et pas coupé dans les tarifs) ? */
function eng_tdm_mode($tourId, array $config)
{
    return eng_tdm_on($config, eng_tdm_detected($tourId));
}

/** Équipes et archers sans équipe (tdm_api_teams), une fois par requête. */
function eng_tdm_data($tourId)
{
    static $cache = [];
    if (!isset($cache[$tourId])) $cache[$tourId] = eng_tdm_api() ? tdm_api_teams($tourId) : ['teams' => [], 'unteamed' => []];
    return $cache[$tourId];
}

/** Catégories d'équipe du règlement (code => libellé), ou les quatre du règlement 2026 sans le module. */
function eng_tdm_categories()
{
    if (eng_tdm_api()) return tdm_api_categories();
    return ['NEO' => 'Néo-licenciés arc classique', 'CL' => 'Arc classique', 'CO' => 'Arc à poulies', 'BB' => 'Arc nu'];
}

/**
 * Comptes des équipes. Fonction pure (testée).
 *
 * @param array $teams    Équipes de tdm_api_teams()['teams'].
 * @param array $payments Paiement actif par clé (eng_fetch_active_payments).
 * @param array $config   Configuration normalisée.
 * @param array $catOrder Codes des catégories dans l'ordre du règlement (tri).
 * @return array Comptes indexés par clé, triés par club, catégorie, numéro ; équipes disparues à la fin.
 */
function eng_build_team_accounts(array $teams, array $payments, array $config, array $catOrder = [])
{
    $accounts = [];
    foreach ($teams as $t) {
        $key = (string) $t['key'];
        $price = eng_tdm_price($config, $t['cat'], $t['cat_name']);
        [$status, $diff] = eng_payment_status($price['total'], $payments[$key] ?? null, 1, 'yes');
        $accounts[$key] = [
            'key' => $key, 'code' => '', 'name' => (string) $t['name'], 'first' => '',
            'club_id' => (int) $t['club_id'], 'club_code' => (string) $t['club_code'], 'club_name' => (string) $t['club_name'],
            'entries' => [['EnId' => 0, 'QuSession' => (int) $t['dep'], 'Target' => (string) $t['target'],
                'EnDivision' => (string) $t['cat'], 'EnClass' => '', 'EnPays' => 1]],
            'n' => 1, 'sessions' => [(int) $t['dep']], 'cats' => [(string) $t['cat']], 'mixed' => false,
            'price' => $price, 'pays' => 'yes', 'due' => $price['total'], 'payment' => $payments[$key] ?? null,
            'status' => $status, 'diff' => $diff, 'waived' => $status === 'waived' ? $price['total'] : 0.0,
            'team' => ['cat' => (string) $t['cat'], 'cat_name' => (string) $t['cat_name'], 'sub' => (int) $t['sub'],
                'dep_label' => (string) ($t['dep_label'] ?? ''), 'members' => $t['members']],
        ];
    }
    // Paiement d'une équipe qui n'existe plus (retirée, renumérotée) : compte sans inscription, en écart.
    foreach ($payments as $key => $p) {
        $key = (string) $key;
        if (isset($accounts[$key]) || strncmp($key, 'T-', 2) !== 0) continue;
        [$status, $diff] = eng_payment_status(0.0, $p, 0, 'yes');
        $accounts[$key] = [
            'key' => $key, 'code' => '', 'name' => 'Équipe ' . substr($key, 2), 'first' => '',
            'club_id' => 0, 'club_code' => '', 'club_name' => '', 'entries' => [], 'n' => 0, 'sessions' => [], 'cats' => [],
            'mixed' => false, 'price' => ['total' => 0.0, 'source' => 'none', 'rule' => null, 'label' => '', 'short' => false],
            'pays' => 'yes', 'due' => 0.0, 'payment' => $p, 'status' => $status, 'diff' => $diff, 'waived' => 0.0,
            'team' => ['cat' => '', 'cat_name' => '', 'sub' => 0, 'dep_label' => '', 'members' => []],
        ];
    }
    $order = array_flip($catOrder);
    uasort($accounts, function ($a, $b) use ($order) {
        return ($a['n'] === 0) <=> ($b['n'] === 0)
            ?: strcasecmp($a['club_name'], $b['club_name']) ?: strcmp($a['club_code'], $b['club_code'])
            ?: ($order[$a['team']['cat']] ?? 99) <=> ($order[$b['team']['cat']] ?? 99)
            ?: $a['team']['sub'] <=> $b['team']['sub'] ?: strcmp($a['key'], $b['key']);
    });
    return $accounts;
}

/** Archers d'une équipe, en une ligne : « MOREAU Emma, GIRARD Lucas ». */
function eng_team_members_text(array $a)
{
    return implode(', ', array_map(function ($m) {
        return trim(mb_strtoupper($m['name']) . ' ' . $m['first']);
    }, $a['team']['members'] ?? []));
}
