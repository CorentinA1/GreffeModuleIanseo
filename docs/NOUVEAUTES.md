# Nouveautés de chaque version

## 1.11.0

- **Nouvelle présentation**, assortie à l'interface d'IANSEO rev 127 : bandeau et boutons en dégradé, cartes à titre teinté,
  tableaux arrondis. Les pages et les boutons restent à la même place. Fonctionne aussi avec les IANSEO plus anciens.
- **Onglet « Feuilles de marque » réorganisé**, et toujours proposé (ScoreKeeper n'est plus nécessaire pour l'ouvrir) :
  toutes les feuilles y sont, en deux volets, **Avant le tir** (à remplir à la main) et **Après le tir** (remplies avec
  les flèches saisies, ScoreKeeper activé).
- **Modèle Résult'Arc**, pour la salle et le TAE, dans l'esprit des feuilles de l'ancien logiciel de la FFTA :
  - **qualification** : une feuille A4 paysage par archer, une distance par moitié, report et total général, barrages,
    signatures ; cible en grand avec le blason, QR code ScoreKeeper en option ; un départ, une cible ou une plage ;
  - **duels individuels** : une feuille par archer, une case par phase de son épreuve, en sets ou au cumul selon
    l'épreuve ; petite finale et finale dans une seule case, avec leurs deux cibles ;
  - feuilles **vierges** pour les deux ;
  - barrages de qualification : trois lignes à remplir avant le tir ; après, seulement ceux saisis dans IANSEO.
- **Après le tir, deux modèles au choix**, Résult'Arc ou IANSEO : PDF d'un archer, d'un club, de toute la compétition, et
  archive ZIP. Duels remplis au modèle Résult'Arc : quand l'épreuve est terminée. Équipes : feuille d'IANSEO.
- **Page Participants d'IANSEO : option « Type de cible modifiable sur chaque ligne » retirée**. Les versions récentes
  d'IANSEO le font elles-mêmes ; sur une version plus ancienne, le type de cible se change dans la fiche de l'archer.
- **Lisibilité avec la nouvelle interface d'IANSEO** (rev 127) : petits textes gris plus foncés, et fond des champs qui
  suit celui d'IANSEO, pour rester lisible si un mode sombre est activé.

## 1.10.1

- Le module TDM peut lire les prix par catégorie d'équipe pour les afficher sur sa page Greffe.

## 1.10.0

- **Manche du Trophée des Mixtes (TDM)** : sur une compétition préparée avec le module TDM, le Greffe passe de lui-même
  en **inscription par équipe**. Nouveau cadre dans Tarifs : un prix par catégorie d'équipe (néo-licenciés, arc
  classique, arc à poulies, arc nu) et un prix par défaut ; case pour revenir à l'inscription par archer.
- Paiements, reçus, récapitulatifs clubs, liste papier, Rapport - Bilan et exports CSV comptent alors des **équipes** :
  nom de l'équipe, ses deux archers et leurs licences, sa catégorie, son départ et sa cible. Une équipe se règle seule,
  ou avec toutes celles de son club (« Régler le club »).
- Le module TDM lit ces paiements : sa feuille de greffe indique le reste à régler de chaque équipe. Les deux modules
  restent indépendants : aucun n'a besoin de l'autre.
## 1.9.0

- **Tarifs : mode championnat** (départemental ou régional), nouveau cadre en haut de la page Tarifs. Un **prix
  unique jeune** et un **prix unique adulte** pour les archers du territoire, quel que soit le nombre de départs. Un
  archer est du territoire quand son **code club commence par le code du territoire** : 4 chiffres pour un
  département (1099 : le club 1099197 en est, le club 0499155 non), 2 pour une région (10). Le code est proposé
  d'après l'organisateur de la compétition (1099000 → 1099) ; la page indique combien de clubs inscrits sont
  concernés. Classes jeunes au choix (U11 à U21 cochées d'office). Les archers des autres départements ou régions
  suivent les règles tarifaires habituelles.
- **Règle « Prioritaire sur le tarif championnat »** (case sur chaque règle, en mode championnat) : la règle passe
  aussi avant le prix jeune / adulte pour les archers du territoire, par exemple un club hôte moins cher. Quand
  l'organisateur est un comité (code en 000), choisir « Clubs choisis » et cocher le club hôte.
- Paiements et Rapport - Bilan : « Championnat — jeune » et « Championnat — adulte » comme des règles (filtre,
  ventilation). Le mode est repris dans la sauvegarde des tarifs (page Paramètres).
- **Correction** : dans une règle « Clubs choisis », un club au code tout en chiffres sans zéro devant (1099197)
  n'apparaissait plus coché en rouvrant la page Tarifs, et il était perdu au prochain enregistrement.

## 1.8.0

- **Plan de terrain (PDF)**, onglet Éditions, pensé pour le TAE : vue de dessus, le pas de tir en bas, chaque cible
  tracée à sa distance avec ses blasons, graduations tous les 10 m jusqu'à la cible la plus loin (et 18 m…), cible
  sans archer grisée à la distance de la précédente, nombre de buttes par distance. Plan détaillé (lettres, CL / CO,
  légende sous chaque butte, 25 cibles par page) ou **version simplifiée** (case à cocher) : les cibles semblables
  qui se suivent regroupées en bandes « Cibles 1 à 24 · 70 m · 122 », une page par départ ; la description reste
  dans la bande quand elle y tient, sinon elle est écrite à la verticale dans le couloir de tir (une cible seule reste
  lisible).
- **Onglet Éditions réorganisé** : un seul choix de départ en haut de la page, pour toutes les listes et tous les
  plans ; quatre sections (Listes des participants, Plans de cible, Clubs et remise des prix, Trésorier) ; une carte
  compacte par édition, options repliées.
- **Onglet Éditions : section « Plans de cible »**, un seul choix de départ pour les trois plans. Nouveaux noms :
  « Plan de cible avec blasons » devient **Liste par cible**, « Plan de cible illustré » devient **Plan des blasons — Salle 18 m / 25 m** ; le plan de terrain porte la mention **TAE**.
- **Plan des blasons** : avec un blason par archer (40, 80 réduit poulies), toutes les places du départ sont
  dessinées, libres en pâle ; **à 3 archers par cible, en triangle** (un en haut, deux en bas, annexe 4 du règlement
  FFTA).
- **Blason Vegas** (« TrgVegasFR » du module BlasonsMultiDeparts, et Vegas réduit d'IANSEO) : dessiné en triangle de
  trois spots sur le plan des blasons et le plan de terrain, posé comme un 40 (un par archer). Un même blason sert aux
  classiques et aux poulies : la **division de l'archer** est notée, **V40 (CL)** ou **V40 (CO)** dans la liste par
  cible et les légendes, CL / CO sous chaque Vegas comme sous un trispot. Il était dessiné comme un simple blason de 40.
- **Page Participants d'IANSEO : type de cible modifiable sur chaque ligne** (option de la page Paramètres,
  administrateur) : un clic sur la colonne Type de cible ouvre une liste, comme pour la classe, avec les types prévus
  pour la division et la classe de l'archer. IANSEO n'est pas modifié : le module ajoute la liste à sa page.
- **Médailles à prévoir** : le choix « pas de médaille pour un archer seul dans sa catégorie » est retiré ; un archer
  seul reçoit l'or.

## 1.7.1.0

- **Page « Sauvegarde » renommée « Paramètres »** : mêmes sauvegardes et imports, et la place du menu (ci-dessous).
- **Feuilles de marque des phases finales**, individuelles et par équipes. L'onglet Feuilles de marque a deux
  blocs : **Qualification** (comme avant) et **Phases finales** : la feuille de match d'IANSEO remplie des flèches
  saisies, une page par match, à choisir par phase et par épreuve (une phase, petite finale et finale ensemble, ou toutes les phases), avec
  un tableau épreuves × phases et un PDF par case, et une **archive ZIP** : un PDF par épreuve, ou un PDF par épreuve
  et par phase (phases terminées seulement). Les feuilles d'une phase sortent dès que tous ses matchs ont un
  vainqueur, sans attendre les autres phases ; une phase jouée sur papier n'en a pas. Par équipes : noms des archers
  de chaque équipe en option.
- **Place du menu « Greffe »** (page **Paramètres**, administrateur) : dans le menu « Modules » comme avant, ou dans la
  barre principale d'IANSEO, entre « Participants » et « Qualification », présenté comme un menu d'IANSEO. IANSEO
  n'est pas modifié ; le réglage vaut pour tout le serveur et reste après une mise à jour du module.
- **Guide utilisateur** : feuilles des phases finales, page Paramètres et place du menu.

## 1.7.0.1

- **Feuilles de marque départ par départ.** Les feuilles d'un départ sortent dès que toutes ses flèches sont
  remontées (toutes les flèches de tous ses archers ; une saisie partielle ne suffit pas), sans attendre les autres
  départs. La page indique l'état de chaque départ (✔ flèches saisies,
  ✎ saisi sur papier, … en cours).
- **Un départ tiré sur papier ne bloque plus rien.** Avec ScoreKeeper activé, un départ peut quand même se faire sur
  feuilles papier (téléphones en panne…) : seuls les totaux sont saisis, sans flèche. Pas de feuille pour ce départ.

## 1.7.0

- **Nouvel onglet « Feuilles de marque »**, après Rapport - Bilan. Il n'apparaît que si **Ianseo ScoreKeeper**
  (NG, NG PRO ou NG Live) est activé sur la compétition, pour qui peut lire les qualifications.
  - La feuille est celle d'IANSEO « **toutes les distances sur une seule page** », **remplie des flèches saisies**
    (totaux, 10 et 9 / X) : une page par archer.
  - Les feuilles apparaissent quand **toutes les flèches de la compétition** sont saisies ; avant, la page indique
    le nombre de feuilles complètes et la liste des archers à compléter.
  - **PDF d'un archer, d'un club, ou de toute la compétition** ; affichage par club, ou par archer regroupés par
    club. **Archive ZIP** : un PDF par club ou par archer, construite par étapes (barre de progression).
  - Départs et mise en page au choix (en-tête et pied de page, en-tête et logos de la compétition, drapeaux).
  - Fichiers légers : les images de la compétition sont réduites à leur taille d'impression (environ 80 Ko par
    archer au lieu de 290 Ko).
  - Fonctionnalité inspirée du module « Feuilles de marque par club ou archer » de Steph
    ([IanseoModules](https://github.com/Steph-Krs/IanseoModules)).
- **Mise à jour du module : numéros à 4 nombres** (1.7.0.1, 1.7.0.2…) acceptés, pour les ajouts très mineurs. Ils se
  rangent entre 1.7.0 et 1.7.1.

## 1.6.6

- **Page Paiements : le mode choisi sur une ligne ne s'impose plus à toutes les autres.** Le dernier mode utilisé
  était repris d'office sur chaque ligne (après un chèque, tout le monde passait en chèque).
- **Tarifs : mode de paiement par défaut** (cadre « Paiements »), proposé sur chaque ligne et pour le règlement d'un
  club ; espèces si rien n'est réglé. Repris dans la sauvegarde des tarifs.

## 1.6.5

- **Médailles à prévoir (PDF)**, onglet Éditions, nouvelle rubrique « Pour la remise des prix » : le nombre de
  médailles or, argent et bronze à commander, d'après le nombre d'archers de chaque catégorie (l'or dès un archer,
  l'argent dès deux, le bronze dès trois), détail par catégorie et total. Au choix, pas de médaille pour un archer
  seul dans sa catégorie.

## 1.6.4

- **Liste des Participants par Catégories** et **par Ordre Alphabétique (PDF)**, onglet Éditions, à côté de la liste
  par clubs : les deux autres listes d'IANSEO au même format (bandeau par catégorie ou par initiale, une ligne par
  départ avec le club, total par départ en fin de liste). Catégories dans l'ordre de l'état d'IANSEO ; une page par
  catégorie au choix.

## 1.6.3

- **Liste des participants par clubs (PDF)**, onglet Éditions, à côté de la liste papier du greffe : la liste des
  participants par club d'IANSEO, en plus lisible. Un bandeau par club avec son **logo** (s'il y en a un, comme sur
  les feuilles de marque) et son nombre d'archers ; **une ligne par départ** (un archer sur deux départs : deux
  lignes), avec licence, catégorie (« S1HCL »), départ, cible et blason en code court. En fin de liste, le nombre
  d'archers par départ et le total. Tous les départs ou un seul ; une page par club au choix.

## 1.6.2

- **Liste papier du greffe : colonne « Cible(s) »**, comme la page Paiements : « 3B » ; tous départs confondus, ses
  cibles dans l'ordre des départs (« 3B, 12A ») ; sur la feuille d'un départ, sa cible à ce départ, aussi dans
  l'encadré des archers déjà attendus ; « — » pour un archer sans cible.

## 1.6.1

- **Total des archers** : sur la liste papier du greffe, dans la ligne Total de chaque liste (« Total : 22 archers ») ;
  sur le plan de cible avec blasons, après le plan, avec le détail par départ quand il y en a plusieurs
  (un archer inscrit à deux départs y compte à chacun).

## 1.6.0

- **Plan de cible illustré (PDF)**, onglet Éditions, à la table de greffe : A4 paysage, une page par départ (au plus 18 cibles par page, un grand départ continue sur les suivantes), avec
  l'en-tête et le pied de page d'IANSEO. Chaque cible est une butte dessinée à l'échelle avec les blasons à y poser,
  en couleur, d'après leur définition dans IANSEO (tous les types, y compris un blason créé pour la compétition) :
  grand blason pour 4 archers, un par colonne pour un 60, un par archer pour un 40 ou un trispot ; lettre de l'archer
  au-dessus de son blason, **CL** ou **CO** en gras sous chaque trispot, blasons de la butte en légende, distance en en-tête (aucune en campagne, nature et 3D). Place libre d'une colonne occupée : blason en pâle, à poser quand même (comme le plan de cible visuel).
  Pas de nom d'archer ; cible sans archer : butte vide. Tous les départs ou un seul.

## 1.5.1

- **Paiements : colonne « Cible(s) »**, après Départ(s) : la cible de l'archer (« 3B »). Inscrit sur plusieurs départs,
  ses cibles dans l'ordre des départs (« 3B, 12A »), comme la colonne Départ(s) ; une pastille rouge **Sans cible** signale un départ
  où il n'a pas encore de cible. Triable comme les autres colonnes (départ, puis numéro de cible, puis lettre).
- **Paiements : bouton « 📄 Reçu » / « 📄 Récap. »** dans la colonne Paiement, avec les autres actions de l'archer
  (Payer, Régulariser, Annuler). Il remplace le petit lien gris sous le montant dû, peu visible.

## 1.5.0

- **Nouvel onglet « Éditions »** : tous les PDF du module sur une page, rangés par moment du concours. À la table de
  greffe : liste papier et plan de cible avec blasons. Pour les clubs : récapitulatif d'un club (choisi dans une liste)
  et de tous les clubs. Après le concours : bilan financier, état des chèques, état complet. Accessible en lecture :
  un bénévole qui n'a que la lecture sur les participants peut imprimer.
- **Paiements allégé** : les cadres de la liste papier et du plan de cible sont remplacés par un lien vers l'onglet
  Éditions, qui garde le départ filtré. Le reçu d'un archer reste sur sa ligne ; Rapport - Bilan garde ses boutons.
- **Barre d'onglets à la même place sur toutes les pages** : elle ne se décale plus quand on passe d'une page à
  l'autre (les pages n'ont pas toutes la même largeur).

## 1.4.3

- **Plan de cible avec blasons (PDF)**, page Paiements, sous la liste papier : le plan de cible d'IANSEO (Participants ›
  Impressions › par cible « + Type de cible »), avec le blason de chaque archer en code court, lisible dans sa colonne :
  « 60 » pour un blason unique de 60 cm, « T40 (CL) » / « T40 (CO) » pour un trispot classique / poulie, « 80 (CO) »
  pour le blason extérieur poulies. Légende des codes en fin de document. Tous les départs ou un seul.

## 1.4.2

- **Pastille de mise à jour orange**, moins alarmante que le rouge.
- **Bouton « Mettre à jour » affiché d'office** : quand la pastille est là, la page « Mise à jour du module » vérifie
  d'elle-même la version disponible à l'ouverture et montre ses nouveautés et le bouton, sans cliquer sur « Vérifier ».

## 1.4.1

- Pages centrées à l'écran et adaptées aux petits écrans (tableaux larges défilants), sans changement de présentation ni de fonctionnement.

## 1.4.0

- **Pastille « mise à jour disponible » dans le menu** (administrateur) : un point rouge sur le titre **Modules** et sur
  le nom du module, une pastille rouge **⬆** sur « Mise à jour du module », avec une bulle qui donne la version installée
  et la version disponible. Vérification en arrière-plan au plus une fois par jour (une heure après un échec), sans
  ralentir les pages ni les bloquer sans Internet ; la page de mise à jour vérifie toujours tout de suite.

## 1.3.4

- **Guide utilisateur illustré (PDF)** dans `docs/GUIDE-UTILISATEUR.pdf` : tarifs, paiements, liste papier, reçus,
  rapport, sauvegarde et questions fréquentes, avec des captures sur une compétition fictive. Le lien **Mode d'emploi**
  des onglets l'ouvre directement.
- **Avertissement plus discret** : une ligne en pied de chaque page (module indépendant, sans garantie ; sauvegarder
  les tarifs et paiements) remplace les deux bandeaux du haut de la page Tarifs.

## 1.3.3

- **Liste papier du greffe** : la colonne « Pointage » est remplacée par une colonne par moyen de paiement (Espèces,
  Chèque, CB, Virement, Exonéré), à cocher à la main. Un paiement déjà enregistré y figure par sa date, dans la
  colonne de son moyen.
- **Catégories** écrites classe puis arme, comme dans IANSEO : « S2HCL » au lieu de « CL S2H », partout dans le
  module (page Paiements, Rapport - Bilan, exports CSV, reçus et récapitulatifs, liste papier). Le tri par catégorie
  de la page Paiements suit donc la classe, puis l'arme.
- **Liste papier du greffe** : en-têtes des colonnes centrés.

## 1.3.2

- **Mise à jour du module sous Windows.** La mise à jour depuis IANSEO s'arrêtait sur « Écriture impossible :
  admin/update.php » : Windows refuse de remplacer la page en cours d'affichage. Le module écrit maintenant
  directement dans ce fichier. Pour passer à cette version depuis une version précédente sous Windows, une seule
  fois : décompresser le ZIP de la Release dans `Modules/Custom` en écrasant les fichiers ; les tarifs et paiements, en base, sont gardés.

## 1.3.1

- **Liste papier du greffe** (page Paiements, bouton « Éditer la liste ») : PDF des archers avec le montant dû, le reste
  à régler et une colonne de pointage à remplir à la main. Tous départs confondus, par départ ou pour un seul départ ;
  tous les archers ou seulement ceux qui doivent ; tri par nom ou par club. Par départ, chaque archer figure à son
  premier départ, où il règle, et il est rappelé sur les feuilles de ses départs suivants.

## 1.3.0

- **Tarifs — critère « Clubs »** : une règle peut viser tous les clubs, le **club organisateur** de la compétition,
  les autres clubs, ou des clubs choisis. Exemple : un tarif réduit pour les archers du club organisateur. L'aperçu
  calcule aussi le prix selon le club. Les règles existantes valent « tous les clubs ».
- **Mention en pied de reçu** (page Tarifs, cadre « Reçus ») : texte libre imprimé sur les reçus et récapitulatifs,
  vide par défaut, avec la mention habituelle des associations (article 293 B du CGI) proposée en un clic.
- **Paiements** : tri par colonne (clic sur l'en-tête), filtres par départ et par nombre de départs. Tri et filtres
  restent en place après chaque paiement.
- **Nouvelle page Sauvegarde** : deux fichiers `.json` séparés, les **tarifs** et l'**historique complet des
  paiements**, à garder avec l'export de la compétition ou à importer sur un autre serveur (test vers compétition). Import avec aperçu,
  rattachement par licence, aucun archer déjà pointé n'est modifié, un import rejoué n'ajoute rien.
- **Thème** : les pages suivent la palette et le mode sombre du module THEME d'IANSEO.

## 1.2.2

- **Mise à jour du module** : seules les nouveautés de la version disponible s'affichent, avec un lien
  « Toutes les nouveautés » vers cette page.

## 1.2.1

- **À lire avant d'utiliser le module** ([AVERTISSEMENT.md](AVERTISSEMENT.md)) : le module est indépendant d'IANSEO
  (non développé par l'équipe IANSEO), sans garantie ni SAV ; sauvegarder les tarifs et paiements, qui ne sont pas dans
  l'export de compétition d'IANSEO ; licences d'IANSEO et du module.
- **Page Tarifs** : rappel de cet avertissement (avec le lien de sauvegarde pour l'administrateur) et lien vers le mode
  d'emploi.
- **Documentation** réorganisée : README court, détails dans `docs/` (installation, utilisation, données, nouveautés).
- **Mise à jour du module** : les fichiers sont téléchargés depuis la version publiée. Une mise à jour lancée juste
  après une publication pouvait recevoir des fichiers de la version précédente.

## 1.2.0

- **Désinstallation depuis IANSEO** : suppression des tables au choix, sauvegarde SQL, confirmation par le nom du module.

## 1.1.0

- **Mise à jour du module depuis IANSEO** (Modules → Greffe → Mise à jour du module).

## 1.0.1

- Libellés « Greffe » et « Rapport - Bilan ».

## 1.0.0

Première version : frais d'inscription avec tarifs, paiements, rapport et bilan, reçus PDF.

---

[← Retour au README](../README.md)
