<?php
/**
 * lib/pricing.php — moteur de calcul des frais d'inscription.
 *
 * Fonctions pures : ni base de données, ni session, ni sortie. Elles se testent
 * seules (tests/test_pricing.php) et servent aussi bien au calcul des comptes
 * qu'à l'aperçu en direct de la page des tarifs.
 *
 * Configuration normalisée (tableau PHP) :
 *
 *     [
 *       'sessions' => 3,                        // taille des grilles = ToNumSession
 *       'org'      => 'C86012',                 // code du club organisateur (ToCommitee), '' si inconnu
 *       'base'     => 8.0,                      // tarif de base, PAR départ
 *       'default'  => [1 => 10.0, 2 => 17.0, 3 => null],   // grille par défaut
 *       'rules'    => [
 *         ['label' => 'Jeunes',
 *          'div'   => ['CL', 'CO'],            // vide = toutes les divisions
 *          'cls'   => ['U11H', 'U11F'],        // vide = toutes les classes
 *          'club'  => 'all',                   // 'all' | 'org' | 'other' | 'list'
 *          'clubs' => [],                      // codes de club, pour 'list'
 *          'grid'  => [1 => 7.0, 2 => 12.0, 3 => 15.0]],
 *       ],
 *       'note'     => '',                       // mention en pied de reçu
 *       'method'   => 'especes',                // mode de paiement proposé par défaut (clé de eng_methods)
 *       'champ'    => ['on' => true, 'level' => 'dep', 'prefix' => '1099',   // mode championnat
 *                      'young' => 7.0, 'adult' => 10.0, 'youngCls' => ['U11H', …]],
 *       'tdm'      => ['on' => null,             // manche TDM : null = jamais réglé (actif si TDM détecté)
 *                      'prices' => ['CL' => 30.0, 'NEO' => null],   // prix PAR ÉQUIPE, par catégorie
 *                      'default' => 30.0],       // catégorie sans prix
 *     ]
 *
 * Mode TDM (lib/tdm.php) : sur une manche du Trophée des Mixtes, le compte est une équipe et son prix celui de sa
 * catégorie (eng_tdm_price) ; les règles ci-dessus ne servent pas.
 *
 * Une grille donne le prix TOTAL selon le nombre de départs (pas un prix par
 * départ). Une case vide vaut null.
 *
 * Critère de club d'une règle : tous les clubs, le club organisateur (code
 * ToCommitee de la compétition), les autres clubs, ou une liste de codes.
 * Sans club organisateur renseigné, « organisateur » ne retient personne et
 * « autres clubs » retient tout le monde.
 *
 * Ordre de résolution pour un archer :
 *   0. mode championnat actif et club de l'archer dans le territoire (début du
 *      code club = préfixe) : d'abord les règles marquées « prioritaires »
 *      ('prio'), puis le prix unique jeune ou adulte, quel que soit le nombre
 *      de départs ;
 *   1. la première règle qui correspond à sa division, sa classe et son club,
 *      si sa grille sait tarifer ce nombre de départs ;
 *   2. sinon la grille par défaut, si elle est saisie ;
 *   3. sinon le tarif de base × nombre de départs.
 *
 * Grille trop courte (le nombre de sessions a augmenté après la saisie, ou une
 * case est restée vide) : on applique le dernier total saisi en dessous du
 * nombre de départs et on lève le drapeau 'short' pour signaler l'archer.
 */

/**
 * Lit un montant saisi par un humain : « 7,50 », « 7.5 », « 10 € ».
 *
 * @param mixed $value Saisie brute.
 * @return float|null Montant arrondi au centime ; null si vide, illisible ou négatif.
 */
function eng_parse_amount($value)
{
    if ($value === null || is_bool($value)) return null;
    if (is_int($value) || is_float($value)) {
        return ($value >= 0 && is_finite((float) $value)) ? round((float) $value, 2) : null;
    }
    $s = str_replace(["\xC2\xA0", ' ', '€'], '', trim((string) $value));
    $s = str_replace(',', '.', $s);
    if ($s === '' || !preg_match('/^\d{1,6}(\.\d{1,2})?$/', $s)) return null;
    return round((float) $s, 2);
}

/**
 * Ramène une grille à exactement $size cases numérotées de 1 à $size.
 *
 * Les cases au-delà de $size sont abandonnées : la grille suit le nombre de
 * sessions de la compétition.
 *
 * @param mixed $grid Tableau ou objet décodé du JSON ({"1":10,"2":17}).
 * @param int $size Nombre de sessions de la compétition (au moins 1).
 * @return array<int, float|null>
 */
function eng_clean_grid($grid, $size)
{
    $size = max(1, (int) $size);
    $grid = is_array($grid) ? $grid : (is_object($grid) ? (array) $grid : []);
    $out = [];
    for ($i = 1; $i <= $size; $i++) {
        // PHP convertit déjà la clé "1" en entier 1 : un seul test suffit.
        $out[$i] = array_key_exists($i, $grid) ? eng_parse_amount($grid[$i]) : null;
    }
    return $out;
}

/** Une grille sans aucune case saisie ne sait rien tarifer. */
function eng_grid_is_empty(array $grid)
{
    foreach ($grid as $v) {
        if ($v !== null) return false;
    }
    return true;
}

/**
 * Normalise une liste de codes (divisions ou classes) : sans espaces, en
 * majuscules, sans doublons ni chaînes vides.
 *
 * @param mixed $codes
 * @return string[]
 */
function eng_clean_codes($codes)
{
    if (!is_array($codes)) return [];
    $out = [];
    foreach ($codes as $c) {
        if (!is_scalar($c)) continue;
        $c = strtoupper(trim((string) $c));
        if ($c !== '' && !in_array($c, $out, true)) $out[] = $c;
    }
    return $out;
}

/** Critères de club d'une règle : code => libellé. */
function eng_club_modes()
{
    return [
        'all'   => 'Tous les clubs',
        'org'   => 'Club organisateur',
        'other' => 'Autres clubs que l\'organisateur',
        'list'  => 'Clubs choisis',
    ];
}

/** Longueur maximale de la mention en pied de reçu. */
if (!defined('ENG_NOTE_MAX')) define('ENG_NOTE_MAX', 500);

/**
 * Mention en pied de reçu : texte libre, retours à la ligne conservés (au plus
 * trois lignes consécutives), espaces superflus retirés.
 */
function eng_clean_note($note)
{
    $s = str_replace(["\r\n", "\r"], "\n", is_scalar($note) ? (string) $note : '');
    $s = preg_replace('/[ \t]+/', ' ', $s);
    $s = preg_replace("/\n{3,}/", "\n\n", trim(implode("\n", array_map('trim', explode("\n", $s)))));
    return mb_substr($s, 0, ENG_NOTE_MAX);
}

/**
 * Mode de paiement par défaut : une clé de eng_methods() (lib/accounts.php), sinon espèces. La liste est rappelée
 * ici pour que ce fichier reste sans dépendance.
 */
function eng_clean_method($method)
{
    $method = is_scalar($method) ? (string) $method : '';
    return in_array($method, ['especes', 'cheque', 'cb', 'virement', 'exonere'], true) ? $method : 'especes';
}

/**
 * Normalise une configuration, quelle que soit sa provenance (formulaire,
 * JSON décodé, ligne de base, fichier de sauvegarde).
 *
 * @param array $raw Clés 'base', 'default', 'rules', 'note', 'method', 'org' ; toutes facultatives.
 * @param int $sessions Nombre de sessions de la compétition (ToNumSession).
 * @return array Configuration normalisée (voir en tête de fichier).
 */
function eng_normalize_config(array $raw, $sessions)
{
    $sessions = max(1, (int) $sessions);
    $base = eng_parse_amount($raw['base'] ?? null);

    $rules = [];
    foreach ((is_array($raw['rules'] ?? null) ? $raw['rules'] : []) as $r) {
        if (is_object($r)) $r = (array) $r;
        if (!is_array($r)) continue;
        $club = (string) ($r['club'] ?? 'all');
        $clubs = eng_clean_codes($r['clubs'] ?? []);
        if (!isset(eng_club_modes()[$club])) $club = 'all';
        if ($club !== 'list') $clubs = [];
        $rules[] = [
            'label' => trim((string) ($r['label'] ?? '')),
            'div'   => eng_clean_codes($r['div'] ?? []),
            'cls'   => eng_clean_codes($r['cls'] ?? []),
            'club'  => $club,
            'clubs' => $clubs,
            'grid'  => eng_clean_grid($r['grid'] ?? [], $sessions),
            'prio'  => !empty($r['prio']),
        ];
    }

    return [
        'sessions' => $sessions,
        'org'      => strtoupper(trim((string) ($raw['org'] ?? ''))),
        'base'     => $base === null ? 0.0 : $base,
        'default'  => eng_clean_grid($raw['default'] ?? [], $sessions),
        'rules'    => $rules,
        'note'     => eng_clean_note($raw['note'] ?? ''),
        'method'   => eng_clean_method($raw['method'] ?? ''),
        'champ'    => eng_clean_champ($raw['champ'] ?? []),
        'tdm'      => eng_clean_tdm($raw['tdm'] ?? []),
    ];
}

/**
 * Configuration à partir d'une ligne EngagementConfig (ou null si la
 * compétition n'a encore rien saisi).
 *
 * @param array|object|null $row Colonnes EcBase, EcDefault, EcRules, EcReceiptNote, EcPayMethod, EcChamp.
 * @param int $sessions Nombre de sessions de la compétition.
 * @param string $org Code du club organisateur de la compétition (ToCommitee).
 * @return array Configuration normalisée.
 */
function eng_config_from_row($row, $sessions, $org = '')
{
    if (is_object($row)) $row = (array) $row;
    if (!is_array($row)) $row = [];
    $rules = json_decode((string) ($row['EcRules'] ?? ''), true);
    $default = json_decode((string) ($row['EcDefault'] ?? ''), true);
    return eng_normalize_config([
        'base'    => $row['EcBase'] ?? 0,
        'default' => is_array($default) ? $default : [],
        'rules'   => is_array($rules) ? $rules : [],
        'note'    => $row['EcReceiptNote'] ?? '',
        'method'  => $row['EcPayMethod'] ?? '',
        'champ'   => json_decode((string) ($row['EcChamp'] ?? ''), true) ?: [],
        'tdm'     => json_decode((string) ($row['EcTdm'] ?? ''), true) ?: [],
        'org'     => $org,
    ], $sessions);
}

/**
 * JSON à stocker pour une grille : seules les cases saisies, clés en texte.
 *
 * @param array $grid Grille normalisée.
 * @return string Par exemple {"1":10,"2":17.5}.
 */
function eng_grid_to_json(array $grid)
{
    $out = [];
    foreach ($grid as $n => $v) {
        if ($v !== null) $out[(string) $n] = $v;
    }
    return json_encode((object) $out);
}

/**
 * JSON à stocker pour la liste des règles.
 *
 * @param array $rules Règles normalisées.
 * @return string
 */
function eng_rules_to_json(array $rules)
{
    $out = [];
    foreach ($rules as $r) {
        $out[] = [
            'label' => $r['label'],
            'div'   => array_values($r['div']),
            'cls'   => array_values($r['cls']),
            'club'  => $r['club'] ?? 'all',
            'clubs' => array_values($r['clubs'] ?? []),
            'grid'  => json_decode(eng_grid_to_json($r['grid'])),
            'prio'  => !empty($r['prio']),
        ];
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE);
}

/**
 * La règle s'applique-t-elle à cette division, cette classe et ce club ?
 * Une liste vide accepte tout.
 *
 * @param string $club Code du club de l'archer (CoCode), '' si aucun.
 * @param string $org Code du club organisateur, '' si non renseigné.
 */
function eng_rule_matches(array $rule, $division, $class, $club = '', $org = '')
{
    $d = strtoupper(trim((string) $division));
    $c = strtoupper(trim((string) $class));
    if (!empty($rule['div']) && !in_array($d, $rule['div'], true)) return false;
    if (!empty($rule['cls']) && !in_array($c, $rule['cls'], true)) return false;
    return eng_club_matches($rule, $club, $org);
}

/** Le club de l'archer satisfait-il le critère de club de la règle ? */
function eng_club_matches(array $rule, $club, $org)
{
    $k = strtoupper(trim((string) $club));
    $o = strtoupper(trim((string) $org));
    $isOrg = $k !== '' && $o !== '' && $k === $o;
    switch ($rule['club'] ?? 'all') {
        case 'org':   return $isOrg;
        case 'other': return !$isOrg;
        case 'list':  return $k !== '' && in_array($k, $rule['clubs'] ?? [], true);
        default:      return true;
    }
}

/**
 * Total d'une grille pour $n départs.
 *
 * @param array $grid Grille normalisée.
 * @param int $n Nombre de départs (au moins 1).
 * @return array|null ['total' => float, 'short' => bool], ou null si aucune
 *                    case n'est saisie entre 1 et $n.
 */
function eng_grid_total(array $grid, $n)
{
    $n = (int) $n;
    if (isset($grid[$n])) return ['total' => $grid[$n], 'short' => false];
    for ($i = $n - 1; $i >= 1; $i--) {
        if (isset($grid[$i])) return ['total' => $grid[$i], 'short' => true];
    }
    return null;
}

/**
 * Montant dû pour une inscription.
 *
 * @param array $config Configuration normalisée.
 * @param string $division Division (arme), ex. « CL ».
 * @param string $class Classe (catégorie), ex. « U18H ».
 * @param int $n Nombre de départs.
 * @param string $club Code du club de l'archer (CoCode), pour le critère de club des règles.
 * @return array [
 *     'total'  => float,       // montant dû
 *     'source' => string,      // 'champ' | 'rule' | 'default' | 'base' | 'none' (0 départ)
 *     'rule'   => int|string|null, // indice de la règle appliquée ; 'jeune' | 'adulte' pour 'champ'
 *     'label'  => string,      // libellé à afficher
 *     'short'  => bool,        // grille trop courte : dernier total appliqué
 * ]
 */
function eng_price(array $config, $division, $class, $n, $club = '')
{
    $n = (int) $n;
    if ($n <= 0) {
        return ['total' => 0.0, 'source' => 'none', 'rule' => null, 'label' => '', 'short' => false];
    }

    // Mode championnat : seules les règles « prioritaires » passent devant le tarif du territoire
    // (ex. club hôte moins cher que le prix du championnat).
    $champ = eng_champ_price($config, $class, $club);
    if ($champ !== null) {
        foreach ($config['rules'] as $i => $rule) {
            if (empty($rule['prio']) || !eng_rule_matches($rule, $division, $class, $club, $config['org'] ?? '')) continue;
            $t = eng_grid_total($rule['grid'], $n);
            if ($t === null) continue;
            $label = $rule['label'] !== '' ? $rule['label'] : 'Règle ' . ($i + 1);
            return ['total' => $t['total'], 'source' => 'rule', 'rule' => $i, 'label' => $label, 'short' => $t['short']];
        }
        return $champ;
    }

    foreach ($config['rules'] as $i => $rule) {
        if (!eng_rule_matches($rule, $division, $class, $club, $config['org'] ?? '')) continue;
        $t = eng_grid_total($rule['grid'], $n);
        if ($t === null) continue;   // règle sans prix pour ce nombre de départs
        $label = $rule['label'] !== '' ? $rule['label'] : 'Règle ' . ($i + 1);
        return ['total' => $t['total'], 'source' => 'rule', 'rule' => $i, 'label' => $label, 'short' => $t['short']];
    }

    $t = eng_grid_total($config['default'], $n);
    if ($t !== null) {
        return ['total' => $t['total'], 'source' => 'default', 'rule' => null, 'label' => 'Grille par défaut', 'short' => $t['short']];
    }

    return ['total' => round($config['base'] * $n, 2), 'source' => 'base', 'rule' => null, 'label' => 'Tarif de base', 'short' => false];
}

/**
 * Configuration à partir du formulaire de la page des tarifs.
 *
 * Les règles laissées entièrement vides (ni libellé, ni case cochée, ni prix)
 * sont ignorées : c'est le cas d'une règle ajoutée puis abandonnée. L'ordre
 * des règles est celui du formulaire.
 *
 * @param array $post $_POST : 'base', 'default'[n], 'note',
 *                    'rules'[i]['label'|'div'|'cls'|'club'|'clubs'|'grid'].
 * @param int $sessions Nombre de sessions de la compétition.
 * @param string $org Code du club organisateur de la compétition.
 * @return array Configuration normalisée.
 */
function eng_config_from_post(array $post, $sessions, $org = '')
{
    return eng_normalize_config([
        'base'    => $post['base'] ?? '',
        'default' => $post['default'] ?? [],
        'rules'   => eng_posted_rules($post),
        'note'    => $post['note'] ?? '',
        'method'  => $post['method'] ?? '',
        'champ'   => $post['champ'] ?? [],
        'tdm'     => $post['tdm'] ?? [],
        'org'     => $org,
    ], $sessions);
}

/**
 * Règles saisies dans le formulaire, sans celles laissées entièrement vides.
 *
 * @param array $post $_POST de la page des tarifs.
 * @return array Règles brutes, avec leurs clés d'origine : l'aperçu s'en sert
 *               pour désigner la règle appliquée dans la page.
 */
function eng_posted_rules(array $post)
{
    $rules = [];
    foreach ((is_array($post['rules'] ?? null) ? $post['rules'] : []) as $k => $r) {
        if (!is_array($r)) continue;
        $grid = is_array($r['grid'] ?? null) ? $r['grid'] : [];
        $blank = trim((string) ($r['label'] ?? '')) === ''
              && empty($r['div']) && empty($r['cls'])
              && in_array((string) ($r['club'] ?? 'all'), ['', 'all'], true)
              && trim(implode('', array_map('strval', $grid))) === '';
        if (!$blank) $rules[$k] = $r;
    }
    return $rules;
}

/**
 * Contrôle d'une configuration avant enregistrement.
 *
 * Erreurs (bloquantes) : une grille de règle doit être remplie dans toutes ses
 * cases ; la grille par défaut est soit vide, soit complète. Une saisie
 * illisible est aussi une erreur : eng_normalize_config la réduit à une case
 * vide, d'où la comparaison avec la saisie brute ($raw).
 *
 * Avertissements : règle qui accepte tout placée avant d'autres (celles-ci ne
 * s'appliqueront jamais), total qui baisse quand le nombre de départs monte.
 *
 * @param array $config Configuration normalisée.
 * @param array $raw Saisie brute correspondante (même forme que $_POST), facultative.
 * @return array ['errors' => string[], 'warnings' => string[]]
 */
function eng_validate_config(array $config, array $raw = [])
{
    $errors = [];
    $warnings = [];
    $name = function ($i, $r) {
        return $r['label'] !== '' ? '« ' . $r['label'] . ' »' : 'n° ' . ($i + 1);
    };

    $unreadable = function ($rawGrid) {
        $bad = [];
        foreach ((is_array($rawGrid) ? $rawGrid : []) as $n => $v) {
            if (trim((string) $v) !== '' && eng_parse_amount($v) === null) $bad[] = (int) $n;
        }
        return $bad;
    };
    $rawRules = array_values(eng_posted_rules($raw));

    $last = count($config['rules']) - 1;
    foreach ($config['rules'] as $i => $r) {
        $bad = $unreadable($rawRules[$i]['grid'] ?? []);
        if ($bad) {
            $errors[] = 'Règle ' . $name($i, $r) . ' : montant illisible pour ' . eng_departs_text($bad) . '.';
            continue;
        }
        $missing = array_keys(array_filter($r['grid'], 'is_null'));
        if ($missing) {
            $errors[] = 'Règle ' . $name($i, $r) . ' : prix manquant pour ' . eng_departs_text($missing) . '.';
        }
        $club = $r['club'] ?? 'all';
        if ($club === 'list' && empty($r['clubs'])) {
            $errors[] = 'Règle ' . $name($i, $r) . ' : « Clubs choisis » sans aucun club coché.';
        }
        if ($club === 'org' && !empty($config['champ']['on']) && preg_match('/^\d+000$/', (string) ($config['org'] ?? ''))) {
            $warnings[] = 'Règle ' . $name($i, $r) . ' : l\'organisateur ' . $config['org'] . ' est un comité, aucun archer n\'a ce code club ; '
                . 'pour le club hôte, choisissez « Clubs choisis » et cochez-le.';
        }
        if ($club === 'org' && ($config['org'] ?? '') === '') {
            $warnings[] = 'Règle ' . $name($i, $r) . ' : le club organisateur n\'est pas renseigné dans la compétition '
                . '(Compétition › Informations) ; la règle ne s\'appliquera à personne.';
        }
        if (empty($r['div']) && empty($r['cls']) && $club === 'all' && $i < $last) {
            $warnings[] = 'La règle ' . $name($i, $r) . ' accepte toutes les divisions, toutes les classes et tous les clubs : '
                . 'les règles placées après elle ne s\'appliqueront jamais.';
        }
        if (!$missing && eng_grid_decreases($r['grid'])) {
            $warnings[] = 'Règle ' . $name($i, $r) . ' : le total baisse quand le nombre de départs augmente.';
        }
    }

    $bad = $unreadable($raw['default'] ?? []);
    if ($bad) {
        $errors[] = 'Grille par défaut : montant illisible pour ' . eng_departs_text($bad) . '.';
    } elseif (!eng_grid_is_empty($config['default'])) {
        $missing = array_keys(array_filter($config['default'], 'is_null'));
        if ($missing) {
            $errors[] = 'Grille par défaut : prix manquant pour ' . eng_departs_text($missing)
                . ' (remplissez toute la grille, ou videz-la pour utiliser le tarif de base).';
        } elseif (eng_grid_decreases($config['default'])) {
            $warnings[] = 'Grille par défaut : le total baisse quand le nombre de départs augmente.';
        }
    }

    $ch = $config['champ'] ?? null;
    if ($ch && $ch['on']) {
        $rawCh = is_array($raw['champ'] ?? null) ? $raw['champ'] : [];
        $len = eng_champ_prefix_len($ch['level']);
        if (strlen($ch['prefix']) !== $len) {
            $errors[] = 'Mode championnat : le code ' . ($ch['level'] === 'reg' ? 'région' : 'département')
                . ' doit faire ' . $len . ' chiffres (début du code club, par exemple '
                . ($ch['level'] === 'reg' ? '10' : '1099') . ').';
        }
        foreach (['young' => 'jeune', 'adult' => 'adulte'] as $k => $l) {
            if (trim((string) ($rawCh[$k] ?? '')) !== '' && $ch[$k] === null) {
                $errors[] = 'Mode championnat : tarif ' . $l . ' illisible.';
            } elseif ($ch[$k] === null && ($k === 'adult' || $ch['youngCls'])) {
                $errors[] = 'Mode championnat : tarif ' . $l . ' manquant.';
            }
        }
        if (!$ch['youngCls']) {
            $warnings[] = 'Mode championnat : aucune classe jeune cochée, tous les archers du territoire paient le tarif adulte.';
        }
    }

    if (array_key_exists('base', $raw) && trim((string) $raw['base']) !== '' && eng_parse_amount($raw['base']) === null) {
        $errors[] = 'Tarif de base : montant illisible.';
    }

    return ['errors' => $errors, 'warnings' => $warnings];
}

/** « 1 départ », « 2 et 3 départs ». */
function eng_departs_text(array $ns)
{
    sort($ns);
    $last = array_pop($ns);
    return ($ns ? implode(', ', $ns) . ' et ' : '') . $last . ' départ' . (($ns || $last > 1) ? 's' : '');
}

/** Vrai si un total est plus bas que celui d'un nombre de départs inférieur. */
function eng_grid_decreases(array $grid)
{
    $prev = null;
    foreach ($grid as $v) {
        if ($v === null) continue;
        if ($prev !== null && $v < $prev) return true;
        $prev = $v;
    }
    return false;
}

/** Vrai si rien n'est configuré : aucune règle, pas de grille par défaut, base à 0, pas de mode championnat. */
function eng_config_is_empty(array $config)
{
    // Prix TDM saisis (manche du Trophée des Mixtes) : la configuration n'est pas vide.
    $tdm = array_filter($config['tdm']['prices'] ?? [], function ($v) { return $v !== null; });
    return !$config['rules'] && eng_grid_is_empty($config['default']) && $config['base'] <= 0
        && empty($config['champ']['on']) && !$tdm && ($config['tdm']['default'] ?? null) === null;
}

// ── Mode championnat ─────────────────────────────────────────────────────────

/** Niveaux du mode championnat : code => libellé. */
function eng_champ_levels()
{
    return ['dep' => 'Départemental', 'reg' => 'Régional'];
}

/** Longueur du préfixe de code club : 2 chiffres pour la région, 4 pour le département. */
function eng_champ_prefix_len($level)
{
    return $level === 'reg' ? 2 : 4;
}

/**
 * Préfixe proposé à partir du code de l'organisateur (ToCommitee) :
 * 1099000 → « 1099 » en départemental, « 10 » en régional. '' si le code
 * n'est pas un code FFTA numérique assez long.
 */
function eng_champ_prefix_from_org($org, $level)
{
    $org = trim((string) $org);
    $len = eng_champ_prefix_len($level);
    return preg_match('/^\d{' . $len . ',}$/', $org) ? substr($org, 0, $len) : '';
}

/** Classes jeunes proposées par défaut : U11, U13, U15, U18, U21… */
function eng_champ_default_young(array $classes)
{
    return array_values(array_filter(array_map('strval', $classes), function ($c) {
        return (bool) preg_match('/^U\d{1,2}/i', $c);
    }));
}

/**
 * Normalise le bloc championnat.
 *
 * @param mixed $raw ['on', 'level', 'prefix', 'young', 'adult', 'youngCls'].
 * @return array ['on' => bool, 'level' => 'dep'|'reg', 'prefix' => string (chiffres),
 *                'young' => float|null, 'adult' => float|null, 'youngCls' => string[]]
 */
function eng_clean_champ($raw)
{
    if (is_object($raw)) $raw = (array) $raw;
    if (!is_array($raw)) $raw = [];
    $level = (string) ($raw['level'] ?? 'dep');
    if (!isset(eng_champ_levels()[$level])) $level = 'dep';
    return [
        'on'       => !empty($raw['on']),
        'level'    => $level,
        'prefix'   => preg_replace('/\D/', '', (string) ($raw['prefix'] ?? '')),
        'young'    => eng_parse_amount($raw['young'] ?? null),
        'adult'    => eng_parse_amount($raw['adult'] ?? null),
        'youngCls' => eng_clean_codes($raw['youngCls'] ?? []),
    ];
}

/** JSON à stocker pour le bloc championnat ('' tant qu'il n'a rien contenu). */
function eng_champ_to_json(array $champ)
{
    if (!$champ['on'] && $champ['prefix'] === '' && $champ['young'] === null && $champ['adult'] === null && !$champ['youngCls']) {
        return '';
    }
    return json_encode([
        'on'       => $champ['on'],
        'level'    => $champ['level'],
        'prefix'   => $champ['prefix'],
        'young'    => $champ['young'],
        'adult'    => $champ['adult'],
        'youngCls' => array_values($champ['youngCls']),
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * Le club de l'archer est-il dans le département ou la région du championnat ?
 * Comparaison du début du code club : 1099197 commence par 1099, 0499155 non.
 */
function eng_champ_in_zone(array $champ, $club)
{
    $p = (string) ($champ['prefix'] ?? '');
    if ($p === '') return false;
    return strncmp(trim((string) $club), $p, strlen($p)) === 0;
}

/**
 * Tarif championnat d'un archer, ou null s'il ne s'applique pas (mode coupé,
 * club hors territoire, montant non saisi) : on passe alors aux règles.
 */
function eng_champ_price(array $config, $class, $club)
{
    $ch = $config['champ'] ?? null;
    if (!$ch || !$ch['on'] || !eng_champ_in_zone($ch, $club)) return null;
    $young = in_array(strtoupper(trim((string) $class)), $ch['youngCls'], true);
    $amount = $young ? $ch['young'] : $ch['adult'];
    if ($amount === null) return null;
    return [
        'total'  => $amount,
        'source' => 'champ',
        'rule'   => $young ? 'jeune' : 'adulte',
        'label'  => 'Championnat — ' . ($young ? 'jeune' : 'adulte'),
        'short'  => false,
    ];
}

/**
 * Bloc TDM normalisé. 'on' : null tant que l'organisateur n'a rien choisi (le mode suit alors la détection de la
 * manche TDM), sinon son choix. Le formulaire envoie tdm[seen] : une case décochée vaut alors « non ».
 */
function eng_clean_tdm($raw)
{
    if (is_object($raw)) $raw = (array) $raw;
    if (!is_array($raw)) $raw = [];
    if (!empty($raw['seen'])) {
        $on = !empty($raw['on']);
    } else {
        $on = array_key_exists('on', $raw) && $raw['on'] !== null ? (bool) $raw['on'] : null;
    }
    $prices = [];
    foreach ((is_array($raw['prices'] ?? null) ? $raw['prices'] : []) as $cat => $v) {
        $cat = strtoupper(trim((string) $cat));
        if ($cat === '' || !preg_match('/^[A-Z0-9]{1,8}$/', $cat)) continue;
        $prices[$cat] = eng_parse_amount($v);
    }
    return ['on' => $on, 'prices' => $prices, 'default' => eng_parse_amount($raw['default'] ?? null)];
}

/** JSON à stocker pour le bloc TDM ('' tant qu'il n'a rien contenu). */
function eng_tdm_to_json(array $tdm)
{
    $prices = array_filter($tdm['prices'] ?? [], function ($v) { return $v !== null; });
    if (($tdm['on'] ?? null) === null && !$prices && ($tdm['default'] ?? null) === null) return '';
    return json_encode(['on' => $tdm['on'], 'prices' => $prices, 'default' => $tdm['default']], JSON_UNESCAPED_UNICODE);
}

/**
 * Mode TDM actif ? Seulement sur une manche TDM détectée (module TDM présent, épreuves TDM), et sauf si
 * l'organisateur l'a coupé dans les tarifs.
 */
function eng_tdm_on(array $config, $detected)
{
    return (bool) $detected && ($config['tdm']['on'] ?? null) !== false;
}

/**
 * Prix d'une équipe TDM : celui de sa catégorie, sinon le prix par défaut, sinon 0 (signalé « sans prix »).
 *
 * @param string $cat     Code de la catégorie (« CL »).
 * @param string $catName Libellé (« Arc classique »).
 * @return array Même forme qu'eng_price : total, source 'tdm' (ou 'none' sans prix), rule = code de la catégorie
 *               ou 'default', label, short.
 */
function eng_tdm_price(array $config, $cat, $catName = '')
{
    $tdm = $config['tdm'] ?? [];
    $p = $tdm['prices'][$cat] ?? null;
    $name = $catName !== '' ? $catName : $cat;
    if ($p !== null) return ['total' => $p, 'source' => 'tdm', 'rule' => $cat, 'label' => 'TDM — ' . $name, 'short' => false];
    if (($tdm['default'] ?? null) !== null) {
        return ['total' => $tdm['default'], 'source' => 'tdm', 'rule' => 'default', 'label' => 'TDM — prix par défaut', 'short' => false];
    }
    return ['total' => 0.0, 'source' => 'none', 'rule' => null, 'label' => 'TDM — aucun prix saisi', 'short' => false];
}
