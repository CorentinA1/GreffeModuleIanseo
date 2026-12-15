# Données et base de données

Le module **ne modifie aucune table d'IANSEO** : il se contente de les lire. Il crée deux tables qui lui sont propres, `EngagementConfig` (les tarifs et la mention de reçu) et `EngagementPayments` (l'historique des paiements).

Depuis la version 1.3.0, `EngagementConfig` a une colonne `EcReceiptNote` (mention en pied de reçu), ajoutée
automatiquement à la première ouverture d'une page du module. Les règles tarifaires (`EcRules`, JSON) portent leur
critère de club (`club` : `all`, `org`, `other` ou `list`, et `clubs` : codes de club) ; une règle enregistrée avant
la 1.3.0 vaut « tous les clubs ». Colonne `EcPayMethod` (mode de paiement proposé par défaut, `especes` au départ),
ajoutée de la même façon par la version suivant la 1.6.5. Depuis la 1.9.0, colonne `EcChamp` (mode championnat, JSON :
`on`, `level` `dep`/`reg`, `prefix` début du code club, `young`, `adult`, `youngCls` classes jeunes ; vide tant que le
mode n'a jamais été réglé) ; une règle peut porter `prio` (prioritaire sur le tarif championnat).

**Type de cible sur la page Participants d'IANSEO** (option) : `participants-faces.php` change `Entries.EnTargetFace`
et les horodatages de l'inscription (`EnTimestamp`, `EnMainInfoUpdate`), comme la fiche de l'archer d'IANSEO
(`Partecipants/PopEdit.php`), et seulement vers un type prévu pour sa division et sa classe (`getTargets()` d'IANSEO).

La page **Paramètres** écrit deux fichiers JSON (format `greffe-ianseo`, version 1), chacun avec la compétition
d'origine et un champ `content` :
- `tarifs` : règles, grille par défaut, tarif de base, mention de reçu ;
- `paiements` : chaque ligne d'historique (archer, moyen, montant, note, auteur, dates d'enregistrement et
  d'annulation).

Ces deux tables ne font pas partie de l'export de compétition d'IANSEO : voir les sauvegardes dans
[À lire avant d'utiliser le module](AVERTISSEMENT.md).

L'onglet **Feuilles de marque** ne fait que lire (inscriptions, placements, flèches et scores de qualification).
Son archive ZIP se construit dans le répertoire temporaire du serveur (dossier `ianseo-greffe-feuilles`, jamais
sous `Modules/Custom/`) ; elle appartient à la session qui l'a demandée et est supprimée une fois téléchargée, ou
au bout d'un jour.

---

[← Retour au README](../README.md)
