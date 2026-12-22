# Utilisation

> **Sauvegardez les tarifs et paiements** avant et pendant la compétition : ils ne sont pas dans l'export de
> compétition d'IANSEO. Voir [À lire avant d'utiliser le module](AVERTISSEMENT.md).

Les captures d'écran viennent d'une compétition de démonstration : archers, clubs, licences et lieu sont fictifs.

> Version illustrée, à lire ou à imprimer : le [guide utilisateur (PDF)](GUIDE-UTILISATEUR.pdf), ouvert aussi par le
> lien **Mode d'emploi** du module.

## 1. Tarifs (Modules → Greffe → Tarifs)

Une **règle** regroupe un libellé (« Jeunes », « Adultes »…), des divisions (armes), des classes (catégories), des clubs et une **grille de prix**.

![Page Tarifs : deux règles (jeunes du club organisateur, jeunes) et l'aperçu qui calcule le prix d'un archer](img/tarifs-regles.png)

*Les règles dans l'ordre où elles s'appliquent ; à droite, l'aperçu calcule le prix d'un archer avant l'enregistrement.*

- **Divisions et classes :** si aucune case n'est cochée, la règle s'applique à toutes.
- **Clubs :** tous les clubs (par défaut), le **club organisateur**, les **autres clubs**, ou des **clubs choisis**
  (cases à cocher). Le club organisateur est celui déclaré dans la compétition (**Compétition › Informations**,
  code du club organisateur) ; s'il n'est pas renseigné, « Club organisateur » ne retient personne. Exemple de tarif
  réduit : une règle « Jeunes — club organisateur » placée **avant** la règle « Jeunes ».
- **Grille :** elle a une case par session de la compétition. Chaque case contient le prix **total** pour ce nombre de départs (exemple : 1 départ = 10 €, 2 départs = 17 €), pas un prix par départ. Les centimes sont acceptés (« 7,50 »).
- **Choix de la règle :** pour chaque archer, **la première règle qui correspond** s'applique. L'ordre compte : placez les règles les plus précises en haut (boutons ▲ ▼).
- **Si aucune règle ne correspond :** la **grille par défaut** s'applique. Si elle est vide, c'est le **tarif de base**, multiplié par le nombre de départs.
- **Aperçu :** le cadre « Aperçu » calcule le prix d'une catégorie, d'un club et d'un nombre de départs sur la saisie en cours, avant même l'enregistrement.
- **Mode championnat** (cadre en haut de la page, case « Championnat départemental ou régional ») : un **prix
  unique jeune** et un **prix unique adulte** pour les archers du territoire, quel que soit leur nombre de départs.
  - **Territoire :** un archer en fait partie quand le **code de son club commence par le code du territoire** :
    4 chiffres pour un département (1099 : 1099197 oui, 0499155 non), 2 pour une région (10). Le code est proposé
    d'après le code de l'organisateur (1099000 → 1099), modifiable ; la page indique combien de clubs inscrits
    commencent par ce code.
  - **Classes jeunes :** cochées d'office de U11 à U21 ; les autres classes paient le tarif adulte.
  - **Archers hors territoire :** ils suivent les règles, la grille par défaut et le tarif de base, comme sans le mode.
  - **Règle prioritaire :** une règle cochée « Prioritaire sur le tarif championnat » passe aussi avant le prix
    jeune / adulte pour les archers du territoire (exemple : le club hôte paie moins cher). Dans « Clubs », choisissez
    **Club organisateur** si l'organisateur de la compétition est le club hôte, ou **Clubs choisis** en cochant le
    club hôte si l'organisateur est un comité (code en 000, comme 1099000 : aucun archer n'a ce code club).
  - Dans Paiements et Rapport - Bilan, ces archers apparaissent sous « Championnat — jeune » et « Championnat — adulte ».

![Cadre « Mode championnat » de la page Tarifs : niveau, code du territoire, tarifs jeune et adulte, classes jeunes](img/tarifs-championnat.png)

- **Manche du Trophée des Mixtes (TDM)** : sur une compétition préparée avec le module TDM (épreuves par équipe du
  Trophée des Mixtes), le cadre « Manche du Trophée des Mixtes (TDM) » apparaît et le module passe en **inscription
  par équipe** : on paie pour une équipe de deux archers, pas pour chaque archer.
  - **Prix par catégorie d'équipe :** néo-licenciés, arc classique, arc à poulies, arc nu. Une case laissée vide prend
    le **prix par défaut** ; sans prix du tout, l'équipe ne doit rien et la page le signale.
  - **Inscription par équipe :** décochez la case pour revenir aux règles par archer (cadres ci-dessus).
  - Les équipes sont celles composées dans TDM (TDM → Équipes). Les archers pas encore placés dans une équipe ne
    figurent pas dans Paiements : la page le signale avec un lien vers la composition des équipes.
  - Paiements, reçus, récapitulatifs clubs, liste papier du greffe, Rapport - Bilan et CSV comptent alors des
    équipes. « Régler le club » règle toutes les équipes d'un club d'un coup. Le module TDM affiche ces paiements sur
    sa propre feuille de greffe.
- **Mode de paiement par défaut :** le moyen proposé d'office sur chaque ligne de la page Paiements et pour le
  règlement d'un club (cadre « Paiements ») ; espèces si rien n'est réglé. Il se change archer par archer, sans
  toucher aux autres lignes.
- **Mention en pied de reçu :** texte libre imprimé en bas des reçus et récapitulatifs (cadre « Reçus »). Vide par
  défaut. Le bouton « Insérer la mention habituelle des associations » propose « Association loi 1901 — TVA non
  applicable, article 293 B du Code général des impôts » : ne l'utilisez que si elle s'applique à votre club.

![Cadre « Reçus » de la page Tarifs : la mention en pied de reçu](img/tarifs-recus.png)

## 2. Paiements (Modules → Greffe → Paiements)

Une ligne par archer, identifié par sa **licence** (un archer sans licence est repéré par son numéro d'inscription IANSEO). Le nombre de départs est le nombre d'inscriptions de cette licence dans la compétition.

![Page Paiements : filtres, totaux, lien vers les éditions, règlement d'un club et liste des archers](img/paiements.png)

*En haut, les filtres et les totaux de la sélection ; chaque ligne montre le montant dû, le statut et le bouton pour
payer. BARBIER Nathan est en « Payé — écart » : un départ a été ajouté après son paiement.*

- **Payer :** choisir le moyen (Espèces, Chèque, Carte bancaire, Virement, Exonéré ; le mode par défaut de la page Tarifs est proposé), éventuellement une note, puis cliquer. Pour un chèque, la note sert au **numéro de chèque** : elle reste facultative, mais elle alimente l'état des chèques. Le paiement porte toujours sur la totalité du montant dû à cet instant.
- **Annuler :** le compte repasse à « non payé ». Le paiement annulé reste dans l'historique.
- **Payé — écart :** le montant dû a changé après le paiement (départ ajouté ou retiré, tarifs modifiés). « Régulariser » réenregistre le paiement au nouveau montant, avec le même moyen.
- **Règlement d'un club en une fois :** tous les archers non payés du club passent à payé avec le même moyen.
- **Filtres :** club, règle, statut, catégories mixtes, archers sans règle, **départ** (archers inscrits à ce départ,
  ou non placés), **nombre de départs**, plus une recherche par nom, licence ou club.
- **Cible(s) :** la cible de l'archer (« 3B ») ; sur plusieurs départs, ses cibles dans l'ordre des départs
  (« 3B, 12A »), comme la colonne Départ(s). Une pastille rouge **Sans cible** signale un départ où il n'a pas encore de cible.
- **Tri :** un clic sur l'en-tête d'une colonne trie la liste (archer, club, départ, cible, catégorie, règle, dû, statut,
  date du paiement) ; un second clic inverse l'ordre. Le tri et les filtres restent en place après chaque paiement.
- **📄 Reçu / 📄 Récap. :** dans la colonne Paiement, à côté de Payer ou d'Annuler, ce bouton ouvre le PDF de l'archer :
  son reçu s'il est soldé, son récapitulatif s'il lui reste quelque chose à régler.
- **Éditions :** une ligne sous les totaux mène à l'onglet **Éditions** (liste papier, plan de cible, récapitulatifs de clubs), avec le départ filtré déjà choisi.

Statuts possibles :

| Statut | Signification |
|---|---|
| Non payé | Rien n'est enregistré. |
| Payé | Payé au montant dû actuel. |
| Payé — écart | Payé, mais le montant dû a changé depuis. |
| Exonéré | Pointé avec le moyen « Exonéré » : soldé sans encaissement. |
| Exonéré (IANSEO) | « Ne paie pas » est coché pour l'archer dans IANSEO (Accréditation). |

Signalements ⚠ :
- **catégories différentes selon les départs :** la règle appliquée est celle du premier départ ;
- **grille plus courte que le nombre de départs :** le dernier prix saisi s'applique ;
- **« ne paie pas » coché sur une partie seulement des inscriptions.**

## 3. Éditions (Modules → Greffe → Éditions)

Toutes les éditions PDF du module sur une page. Accessible en **lecture** : un bénévole qui n'a que la lecture sur
les participants peut imprimer.

- **Un seul choix de départ**, en haut de la page (« Tous les départs » ou un départ) : il vaut pour les listes des
  participants et les plans de cible, au moment du clic sur **Éditer**.
- **Quatre sections** : Listes des participants (liste papier, par clubs, par catégories, par ordre alphabétique) ·
  Plans de cible (liste par cible, plan des blasons, plan de terrain) · Clubs et remise des prix (récapitulatifs,
  médailles) · Trésorier (bilan, état des chèques, état complet).
- **Une carte par édition** : son titre, une ligne d'explication, le bouton **Éditer** ; les réglages moins courants
  sont repliés sous **Options** (liste papier : archers, tri, une page par départ ; une page par club ou par
  catégorie ; plan de terrain simplifié).

![Page Éditions : choix du départ, listes des participants, plans de cible, clubs et remise des prix, trésorier](img/editions.png)

- **Liste papier du greffe** (à la table de greffe), bouton « Éditer la liste ». Une ligne par archer :
  licence, club, départ(s), **cible** (« 3B » ; tous départs : ses cibles dans l'ordre des départs, « 3B, 12A » ;
  sur la feuille d'un départ, sa cible à ce départ ; « — » sans cible), catégorie (classe puis arme : « S2HCL »), **montant dû**, **reste à régler** (ou « Réglé », « Exonéré »), puis **une
  colonne par moyen de paiement** (Espèces, Chèque, CB, Virement, Exonéré), vides pour cocher le règlement à la main.
  Un paiement déjà enregistré y figure par sa date, dans la colonne de son moyen.
  Total en bas de chaque liste. Choix :
  - **Tous les départs confondus**, **Par départ** (case « Une page par départ » des options, avec tous les départs : une
    page par départ, puis les archers non placés) ou **un seul départ** (choix du départ en haut de page) ;
  - **Tous les archers** ou **seulement ceux qui doivent encore** ;
  - **tri par nom** ou **par club**.

  **Par départ, chaque archer figure au départ où il règle : son premier départ.** Les totaux des départs
  s'additionnent donc sans doublon. Sur la feuille de ses départs suivants, il est rappelé dans un encadré « Aussi à ce
  départ, déjà attendus à un départ précédent », pour ne pas le faire payer deux fois. La liste montre l'état au moment
  de l'édition : les paiements enregistrés ensuite n'y figurent pas.

- **Liste des Participants par Clubs** (à côté de la liste papier) : la liste des participants par club d'IANSEO
  (Participants › Impressions, avec le type de cible), en plus lisible. Un bandeau par club avec son **logo** (s'il a
  été chargé dans IANSEO, comme sur les feuilles de marque) et son nombre d'archers, puis **une ligne par départ** :
  nom, licence, catégorie (« S1HCL »), départ (« D1 »), cible (« — » sans cible), **blason** en code court (« 122 »,
  « 80 (CO) », « T40 (CL) ») ; un archer inscrit à deux départs a deux lignes. Clubs et archers par ordre
  alphabétique. En fin de liste, le **nombre d'archers par départ** et le total (un archer sur deux départs compte à
  chacun). Tous les départs ou un seul ; case **Une page par club** pour remettre sa page à chaque club.
- **Liste des Participants par Catégories** : la liste des participants groupés par catégorie d'IANSEO, au même
  format. Un bandeau par catégorie (« S1HCL — Arc Classique Senior 1 Hommes ») avec son nombre d'archers, dans
  l'ordre de l'état d'IANSEO (code arme puis classe), puis une ligne par départ : nom, licence, club, départ, cible,
  blason. Même total en fin de liste. Tous les départs ou un seul ; case **Une page par catégorie** pour l'affichage.
- **Liste des Participants par Ordre Alphabétique** : la liste alphabétique d'IANSEO, au même format. Un bandeau
  par initiale du nom (« A », « B »…, accents ignorés), puis une ligne par départ : nom, licence, club, catégorie,
  départ, cible, blason. Même total en fin de liste. Tous les départs ou un seul.


  ![Liste papier du départ 2 : archers à régler, total, puis rappel des archers déjà attendus au départ 1](img/liste-papier-depart.png)

  *La feuille du départ 2 : six archers y règlent ; quatre autres, inscrits aussi au départ 1, sont rappelés en bas
  avec ce qu'il leur restait à régler à l'impression.*

**Plans de cible** : un seul choix de départ (tous ou un seul), qui vaut pour les trois plans, puis le bouton
« Éditer » du plan voulu.

- **Liste par cible** (liste, portrait). C'est le plan de cible d'IANSEO (Participants › Impressions › par cible
  « + Type de cible »), mais le blason de chaque archer y est écrit en code court, d'après le blason à poser sur la
  butte :

  | Code | Blason |
  |---|---|
  | 40, 60, 80, 122 | blason unique de ce diamètre (salle ou extérieur) |
  | T40 (CL), T60 (CL) | trispot classique |
  | T40 (CO) | trispot poulie |
  | 80 (CO) | blason extérieur poulies |

  Un autre type de blason garde son libellé. La légende, en fin de document, donne les libellés IANSEO derrière
  chaque code : deux blasons identiques sur la butte (« Blason Unique 60cm » et « … Néo-licenciés ») ont le même code.

  ![Liste par cible du départ 1 d'un concours extérieur, blasons en code court](img/plan-blasons.png)

  *Le départ 1 d'un concours extérieur : 80 pour les jeunes, 122, et 80 (CO) pour les poulies.*

- **Plan des blasons — Salle 18 m / 25 m** (dessin, paysage) : une page par départ, avec l'en-tête et le pied de page des PDF d'IANSEO.
  Chaque cible est une butte carrée, à l'échelle, avec les **blasons à y poser dessinés** d'après leur définition dans
  IANSEO : un grand blason pour les 4 archers (122, 80), un par colonne pour un 60, un par archer pour un 40, un 80
  réduit (poulies) ou un trispot. Disposition du plan de cible visuel d'IANSEO : colonne A/C à gauche, B/D à droite ;
  la lettre de l'archer au-dessus de son blason, et sous un trispot **CL** (classique) ou **CO** (poulie) en gras.
  Sous chaque butte, en gras, ses blasons en code court et leurs archers (« 122 : A B C D », « T40 (CL) : A C »).
  Dans l'en-tête, en gras, la **distance** des archers de la butte, d'après Participants › Distances : « 10 m » pour
  des U11, « 70 m » en TAE, « 50 / 30 m » pour deux distances ou une butte qui en mélange. En discipline de parcours
  (campagne, nature, 3D), pas de distance : elle change à chaque cible.
  - **Places libres** : comme dans le plan de cible visuel, une place libre dans une colonne qui a déjà un archer
    reçoit le blason de cette colonne **en pâle** : il faut le poser quand même. Une colonne sans archer reste vide,
    une cible sans archer aussi.
  - **Un blason par archer** (40, 80 réduit…) : toutes les places du départ sont dessinées, d'après le nombre
    d'archers par cible. **À 3 archers par cible, les blasons sont en triangle** : un en haut (B), deux en bas (A et
    C), comme dans l'annexe 4 du règlement FFTA. À 4 archers : deux en haut, deux en bas.
  - Pas de nom d'archer. **Au plus 18 cibles par page**, pour rester lisible : un départ plus grand continue sur les
    pages suivantes (38 cibles : 3 pages de 13, 13 et 12 cibles), avec des buttes de même taille ; le titre indique
    « cibles 1 à 13 (page 1/3) ».

  ![Plan des blasons du départ 1 d'un concours extérieur](img/plan-illustre.png)

  *Le départ 1 du concours de démonstration : 80 pour les jeunes, 122, 80 (CO) pour les poulies ; cibles 8 à 12 libres.*

- **Plan de terrain — TAE** (vue de dessus, paysage) : le **pas de tir** en bas, chaque cible tracée **à
  sa distance**, avec ses blasons, et sous le pas de tir son numéro. Graduations tous les 10 m jusqu'à la cible la
  plus loin, plus une ligne à chaque autre distance utilisée (18 m…) : un concours tout à 18 m n'a que les lignes 10 et
  18 m. Une **cible sans archer** est grisée, à la distance de la cible qui la précède sur le pas de tir. En bas, le
  **nombre de buttes par distance** (« 70 m : 6 buttes · 50 m : 7 buttes · libres : 3 »).
  - **Plan détaillé** (par défaut) : une butte par cible, avec les lettres des archers, CL / CO sous les trispots et
    la légende « 40 : A B C » sous chaque butte. Au plus 25 cibles par page.
  - **Version simplifiée** (case à cocher) : les cibles qui se suivent à la même distance avec les mêmes blasons sont
    regroupées en **une bande** (« Cibles 1 à 24 · 70 m · 122 ») avec un seul dessin de butte, un couloir teinté
    jusqu'au pas de tir et une accolade « 1 – 24 » sous le pas de tir. Une page par départ, même avec beaucoup de
    cibles. Quand le texte ne tient pas dans la bande, il passe dessous.

  ![Plan de terrain détaillé du départ 1 du concours de démonstration](img/plan-terrain.png)

  *Plan détaillé : les buttes de 40 à 70 m, cibles 8 à 12 libres.*

  ![Plan de terrain simplifié du même départ](img/plan-terrain-simple.png)

  *Version simplifiée du même départ : les cibles semblables regroupées en bandes.*
- **Récapitulatif d'un club** (pour les clubs) : le club se choisit dans la liste ; **Récapitulatifs de tous les clubs** : un par club, dans un seul PDF.
- **Médailles à prévoir** (pour la remise des prix) : le nombre de médailles or, argent et bronze à commander. Chaque
  catégorie d'IANSEO (classe et arme) reçoit une médaille par place sur le podium, dans la limite de ses archers :
  l'or dès un archer, l'argent dès deux, le bronze dès trois. Tous les départs comptent, placés ou non ; un archer
  inscrit à deux départs compte une fois ; un archer seul dans sa catégorie reçoit l'or. Les
  égalités au classement ne sont pas prévues : garder quelques médailles de réserve.
- **Bilan financier**, **État des chèques** (s'il y a des chèques) et **État complet** (après le concours) : les mêmes PDF que dans Rapport - Bilan, qui garde ses boutons.
- Le **reçu d'un archer** reste sur sa ligne, dans Paiements.

## 4. Rapport - Bilan (Modules → Greffe → Rapport - Bilan)

![Page Rapport - Bilan : exports, synthèse, ventilations par moyen de paiement et par nombre de départs](img/rapport.png)

- **Synthèse :** archers, inscriptions, total dû, encaissé, exonéré, reste à encaisser, et trop-perçu s'il y en a. On a toujours **dû = encaissé + exonéré + reste − trop-perçu**.
- **Ventilations :** par moyen de paiement, par club, par règle, par nombre de départs et par départ (session).
- **Listes de contrôle :** impayés, comptes en écart, archers sans règle, catégories mixtes. Un clic sur une ligne ouvre la page des paiements filtrée.
- **Exports :**
  - **Bilan financier (PDF)** : état d'une page avec le résumé (dû, encaissé, exonéré, reste), les encaissements par moyen de paiement (tous les moyens, même à 0 €) et le nombre d'impayés par départ ;
  - **État complet (PDF)** ;
  - **CSV par archer** et **CSV par club** : séparateur `;` et accents compatibles Excel ;
  - **Récapitulatifs clubs (PDF)** : un par club ;
  - **État des chèques (PDF)** : bordereau de remise en banque, avec une ligne par chèque (numéro, date, club, archers, montant), le total et une zone « remis en banque le ». Un chèque de club réglé en une fois tient sur une seule ligne : regroupement par numéro, ou, sans numéro, par club et heure d'enregistrement.

## 5. Reçus

Ce sont des **reçus, pas des factures** : il n'y a pas de numérotation légale.

- **Archer réglé :** « Reçu d'inscription » avec le moyen, la date et un cadre pour le cachet de l'organisateur.
- **Archer non réglé :** « Récapitulatif d'inscription » avec le reste dû.
- **Club :** liste de ses archers, montants, statuts et bilan.

La mention saisie sur la page Tarifs (cadre « Reçus ») s'imprime en bas de chacun.

![Reçu d'inscription d'un archer réglé par chèque, avec la mention de reçu et le cadre pour le cachet](img/recu-archer.png)

## 6. Feuilles de marque (Modules → Greffe → Feuilles de marque)

Toutes les feuilles de marque sont ici, en deux volets : **Avant le tir** (à remplir à la main) et **Après le tir** (remplies
avec les flèches saisies). Deux présentations : le **modèle Résult'Arc**, dans l'esprit des feuilles de l'ancien logiciel de la
FFTA, et le **modèle IANSEO**.

### Avant le tir

![Volet Avant le tir : qualification et duels, au nom des archers ou vierges](img/feuilles-avant.png)

Pour la salle et le TAE, sans ScoreKeeper. Pour un parcours ou un Beursault : feuilles d'IANSEO.

- **Qualification** : une feuille A4 paysage par archer, dans l'ordre des cibles, une distance par moitié, report, total
  général, trois lignes de barrage, signatures. Un départ ou tous, une cible (5) ou une plage (3-8), avec ou sans logos. **QR
  code ScoreKeeper** en option, si ScoreKeeper et l'adresse du serveur sont réglés.
- **Duels individuels** : une feuille par archer, une case par phase de son épreuve, en sets ou au cumul selon l'épreuve ;
  petite finale et finale dans une seule case, avec leurs deux cibles. Les noms sont connus une fois les duels créés dans IANSEO.
- **Feuilles vierges**, sans nom : qualification, ou duels à partir de la phase choisie, en sets ou au cumul.
- **Duels par équipes** : feuilles d'IANSEO (Phases finales › Équipes › Impression des feuilles de marque).

![Feuille de qualification à remplir, modèle Résult'Arc](img/marque-qualification.png)

![Feuille de duels à remplir, modèle Résult'Arc](img/duels-archer.png)

### Après le tir : qualification

Il faut **Ianseo ScoreKeeper** (NG, NG PRO ou NG Live), activé dans la fiche de la compétition (« Activer Ianseo ScoreKeeper »).
Les parcours (campagne, nature, 3D) ont leurs propres feuilles dans IANSEO.

![Volet Après le tir, affichage par club](img/feuilles-clubs.png)

- La page regarde **chaque départ** :
  - ✔ **flèches saisies** : **toutes** les flèches de **tous** les archers du départ sont saisies ; ses feuilles sont
    disponibles. Une saisie partielle laisse le départ « en cours » ;
  - ✎ **saisi sur papier** (totaux saisis, aucune flèche) : pas de feuille pour ce départ, mais il **ne bloque pas** les autres ;
  - … **saisie en cours** : la liste des archers à compléter donne les flèches saisies sur les flèches attendues.

  Un archer marqué non partant, abandon ou disqualifié (IRM) n'est pas attendu.
- **Modèle au choix** à chaque impression : boutons **Résult'Arc** et **IANSEO** (« toutes les distances sur une seule page »).
  Options : logos pour Résult'Arc ; en-tête et pied de page, logos de la compétition, drapeaux des clubs pour IANSEO.
- **Affichage par club** (un PDF par club) ou **par archer**, regroupés par club ; **Toutes les feuilles** : un seul PDF.
- **Archive ZIP** : un PDF par club ou par archer, construite par étapes avec une barre de progression.

![Affichage par archer, regroupés par club](img/feuilles-archers.png)

![Feuille d'un archer après le tir, modèle Résult'Arc](img/feuilles-feuille.png)

### Après le tir : phases finales

![Phases finales : une page par archer (Résult'Arc) et une page par match (IANSEO)](img/feuilles-finales.png)

**Une page par archer, toutes ses phases** (modèle Résult'Arc, individuel) : un PDF pour les épreuves cochées, ou une archive ZIP
avec un PDF par épreuve. Une épreuve est proposée quand elle est **terminée**, finale comprise.

![Duels d'un archer après le tir, modèle Résult'Arc](img/duels-remplis.png)

**Une page par match** (modèle IANSEO) : la feuille de match d'IANSEO (Phases finales › Impression des
feuilles de marque) **remplie des flèches saisies** : flèches, sets ou cumul, barrage,
vainqueur coché. Une page par match. Individuel et équipes (choix « Matchs » quand la compétition a les deux), selon
les droits IANSEO de lecture des phases finales.

- **Tableau épreuves × phases** : pour chaque phase de chaque épreuve,
  - 📄 **PDF** : tous les matchs de la phase ont un vainqueur, avec des flèches saisies ;
  - **… 1 / 2** : matchs joués sur matchs de la phase, pas encore de feuille ;
  - ✎ : phase jouée sur feuilles papier (vainqueurs saisis, aucune flèche) : pas de feuille ;
  - case vide : pas de match (exempts, ou phase pas encore atteinte).
  Comme pour les départs, une phase terminée sort sans attendre les autres phases ni les autres épreuves.
- **Phase et épreuves** : une phase (1/8, 1/4, 1/2, petite finale, finale), « petite finale et finale » ensemble ou
  **toutes les phases** (seulement les épreuves dont toutes les phases jouées sont terminées), et les épreuves cochées (seules celles dont cette phase est terminée sont proposées) ; **Feuilles de la phase** :
  un seul PDF.
- **Mise en page** : drapeaux / logos des clubs ; par équipes, noms des archers de chaque équipe.
- **Archive ZIP** : **un PDF par épreuve et par phase** (« S1HCL_1_1-8.pdf », « S1HCL_2_1-4.pdf »… rangés de la première
  phase à la finale) ou **un PDF par épreuve** ; seulement les **phases terminées** des épreuves cochées, quelle que
  soit la phase choisie. Construite par étapes, avec une barre de progression.

Fonctionnalité inspirée du module « Feuilles de marque par club ou archer » de Steph
([IanseoModules](https://github.com/Steph-Krs/IanseoModules)).

## 7. Paramètres (Modules → Greffe → Paramètres)

Page nommée « Sauvegarde » jusqu'à la version 1.7.0.1.

Les tarifs et paiements **ne sont pas dans l'export de compétition d'IANSEO** : cette page les met dans **deux
fichiers `.json` séparés**, à garder avec l'export `.ianseo`, ou à importer sur un autre serveur (par exemple d'un
serveur de test vers celui de la compétition).

![Page Paramètres : téléchargement des tarifs et de l'historique des paiements](img/parametres.png)

- **Télécharger les tarifs :** règles, grilles, tarif de base, mention de reçu, mode de paiement par défaut. Réutilisable d'une compétition à
  l'autre (mêmes tarifs chaque année, par exemple).
- **Télécharger l'historique :** **toutes les lignes** de paiement de la compétition, annulations comprises, avec
  leurs dates et auteurs.
- **Restaurer ou importer :** envoyer un fichier (tarifs ou historique : le module reconnaît lequel) affiche
  d'abord un **aperçu** ; rien n'est écrit avant « Importer ».
  - Les paiements sont rattachés par **licence**. Sans licence : par nom, prénom et club, s'il n'y a qu'une
    inscription qui correspond.
  - Un archer qui a **déjà des paiements** dans la compétition n'est pas modifié ; il est listé pour vérification.
  - Un archer **introuvable** (licence non inscrite ici) ou **ambigu** n'est pas importé ; il est listé.
  - **Rejouer un import n'ajoute rien :** les lignes déjà présentes sont ignorées.
  - Fichier de tarifs : il **remplace** les tarifs de la compétition. Avant, l'aperçu signale ce qui ne correspond
    pas à la compétition : moins de départs, divisions, classes ou clubs absents, club organisateur différent.
- **Place du menu « Greffe »** (administrateur seulement) : dans le menu **« Modules »** (disposition d'origine), ou
  dans la **barre principale d'IANSEO**, entre « Participants » et « Qualification », présenté comme les menus
  d'IANSEO (groupes séparés par des traits). Réglage du serveur : il vaut pour toutes les compétitions et tous les
  utilisateurs, et il est gardé par les mises à jour du module (fichier `menu.local.json` dans le dossier du module).
  IANSEO n'est pas modifié : le module range seulement son propre menu.

## Droits d'accès

- **Tarifs, Paiements et Paramètres :** droit IANSEO « Participants » en **écriture**.
- **Éditions, Rapport - Bilan et reçus :** même droit, en **lecture**.
- **Feuilles de marque :** même droit en **lecture**, plus la **lecture sur les qualifications** (comme
  l'impression des feuilles de marque d'IANSEO).

---

[← Retour au README](../README.md)
