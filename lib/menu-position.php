<?php
/**
 * lib/menu-position.php — GREFFE : place du menu « Greffe » dans IANSEO.
 *
 *   'modules' (défaut) : sous-menu de « Modules » ;
 *   'barre'            : dans la barre principale, entre Participants et Qualification, comme un menu natif.
 *
 * Réglage du serveur (toutes les compétitions), choisi sur la page Paramètres (sauvegarde.php) par l'administrateur. Rangé dans
 * menu.local.json, à côté du module : jamais dans files[] (une mise à jour ne l'écrase pas), jamais en base (menu.php,
 * inclus sur toutes les pages d'IANSEO, ne fait pas de requête). Rien n'est modifié dans IANSEO : menu.php réordonne
 * seulement le tableau du menu que Common/Menu.php lui passe.
 *
 * Fonctions sans dépendance à IANSEO. Préfixe : eng_menu_.
 */

/** Fichier du réglage. */
function eng_menu_file()
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'menu.local.json';
}

/** Positions possibles : clé => libellé. */
function eng_menu_positions()
{
    return [
        'modules' => 'Dans le menu « Modules »',
        'barre'   => 'Dans la barre principale, entre « Participants » et « Qualification »',
    ];
}

/**
 * Position enregistrée ('modules' si rien n'est enregistré ou si le fichier est illisible).
 *
 * @param string|null $file Fichier (tests) ; défaut eng_menu_file().
 * @return string
 */
function eng_menu_position($file = null)
{
    $d = @json_decode((string) @file_get_contents($file ?? eng_menu_file()), true);
    $p = is_array($d) ? (string) ($d['position'] ?? '') : '';
    return isset(eng_menu_positions()[$p]) ? $p : 'modules';
}

/**
 * Enregistre la position. Retour à 'modules' : le fichier est supprimé (disposition d'origine).
 *
 * @param string $position
 * @param string|null $file
 * @return bool
 */
function eng_menu_set_position($position, $file = null)
{
    $file = $file ?? eng_menu_file();
    if (!isset(eng_menu_positions()[$position])) return false;
    if ($position === 'modules') return !is_file($file) || @unlink($file);
    $tmp = $file . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, json_encode(['position' => $position], JSON_PRETTY_PRINT) . "\n") === false) return false;
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    return true;
}
