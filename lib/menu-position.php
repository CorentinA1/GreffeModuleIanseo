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
    $p = (string) (eng_local_settings($file)['position'] ?? '');
    return isset(eng_menu_positions()[$p]) ? $p : 'modules';
}

/**
 * Enregistre la position. Retour à 'modules' : la clé est retirée (disposition d'origine) ; fichier supprimé s'il
 * ne garde plus aucun réglage.
 *
 * @param string $position
 * @param string|null $file
 * @return bool
 */
function eng_menu_set_position($position, $file = null)
{
    if (!isset(eng_menu_positions()[$position])) return false;
    return eng_local_set('position', $position === 'modules' ? null : $position, $file);
}

/**
 * Type de cible modifiable sur la page Participants d'IANSEO (liste déroulante sur chaque ligne, js/participants-faces.js).
 * Désactivé si rien n'est enregistré.
 */
function eng_faces_inline($file = null)
{
    return !empty(eng_local_settings($file)['facesInline']);
}

/** Active ou désactive la liste déroulante des types de cible. */
function eng_faces_set_inline($on, $file = null)
{
    return eng_local_set('facesInline', $on ? true : null, $file);
}

/**
 * Réglages locaux du serveur (menu.local.json) ; tableau vide si le fichier manque ou est illisible.
 *
 * @param string|null $file
 * @return array
 */
function eng_local_settings($file = null)
{
    $d = @json_decode((string) @file_get_contents($file ?? eng_menu_file()), true);
    return is_array($d) ? $d : [];
}

/**
 * Change un réglage local (null : le retire). Écrit à côté puis renomme ; supprime le fichier s'il n'a plus de réglage.
 *
 * @param string $key
 * @param mixed $value
 * @param string|null $file
 * @return bool
 */
function eng_local_set($key, $value, $file = null)
{
    $file = $file ?? eng_menu_file();
    $d = eng_local_settings($file);
    if ($value === null) unset($d[$key]); else $d[$key] = $value;
    if (!$d) return !is_file($file) || @unlink($file);
    $tmp = $file . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT) . "\n") === false) return false;
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    return true;
}
