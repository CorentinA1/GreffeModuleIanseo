<?php
/**
 * participants-faces.php — GREFFE : type de cible modifiable sur chaque ligne de la page Participants d'IANSEO
 * (Partecipants/index.php), par la liste déroulante que js/participants-faces.js y ajoute. IANSEO n'est pas modifié.
 *
 *   GET  do=list                         jeton, types de cible autorisés (division → classe → n° => nom, getTargets()
 *                                        d'IANSEO, comme sa fenêtre d'édition), blason actuel de chaque archer ;
 *   POST do=set  id=EnId face=TfId eng_token=…   change le blason, s'il est autorisé pour la division et la classe
 *                                        ACTUELLES de l'archer ; renvoie son nom.
 *
 * Seulement si l'option est activée (page Paramètres) ; droit Participants en écriture, comme la fenêtre d'édition.
 * Écriture : comme Partecipants/PopEdit.php, EnTargetFace et les horodatages de l'inscription.
 */
define('ENG_ACCESS', 'write');
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/menu-position.php';
require_once $CFG->DOCUMENT_PATH . 'Partecipants/Fun_Targets.php';

function eng_pf_json(array $d)
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!eng_faces_inline()) eng_pf_json(['error' => 1, 'msg' => 'Option désactivée (Greffe, page Paramètres).']);
$allowed = getTargets(true);   // division → classe → n° => nom

$do = (string) ($_REQUEST['do'] ?? '');
if ($do === 'list') {
    $entries = [];
    $rs = safe_r_sql("SELECT EnId, EnDivision, EnClass, EnTargetFace FROM Entries WHERE EnTournament = $ENG_TOUR");
    while ($r = safe_fetch($rs)) $entries[(int) $r->EnId] = ['div' => $r->EnDivision, 'cls' => $r->EnClass, 'face' => (int) $r->EnTargetFace];
    eng_pf_json(['error' => 0, 'token' => eng_token(), 'faces' => $allowed, 'entries' => $entries]);
}

if ($do === 'set' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    eng_check_token();
    $id = (int) ($_POST['id'] ?? 0);
    $face = (int) ($_POST['face'] ?? 0);
    $e = safe_fetch(safe_r_sql("SELECT EnDivision, EnClass, EnTargetFace FROM Entries WHERE EnId = $id AND EnTournament = $ENG_TOUR"));
    if (!$e) eng_pf_json(['error' => 1, 'msg' => 'Archer introuvable dans cette compétition.']);
    $names = $allowed[$e->EnDivision][$e->EnClass] ?? [];
    if (!isset($names[$face])) eng_pf_json(['error' => 1, 'msg' => 'Ce type de cible n\'est pas prévu pour la catégorie de l\'archer.']);
    if ((int) $e->EnTargetFace !== $face) {
        $now = date('Y-m-d H:i:s');
        safe_w_sql("UPDATE Entries SET EnTargetFace = $face, EnTimestamp = " . StrSafe_DB($now) . ", EnMainInfoUpdate = " . StrSafe_DB($now)
            . " WHERE EnId = $id AND EnTournament = $ENG_TOUR");
    }
    eng_pf_json(['error' => 0, 'face' => $face, 'name' => $names[$face]]);
}

eng_pf_json(['error' => 1, 'msg' => 'Demande inconnue.']);
