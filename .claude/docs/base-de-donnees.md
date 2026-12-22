# Base de données (référence agent)

Pas de dump SQL dans le dépôt. Schéma **déduit des requêtes** → colonnes fiables,
types non garantis. Doc humaine : `docs/base-de-donnees.md`.

## Tables (recensées via FROM/JOIN/INTO/UPDATE)

Métier : `clients`, `clients_adhesions`, `clients_statuts`, `clients_import`,
`articles`, `inventaires`, `inventaires_articles`, `inventaires_types`,
`inventaires_statuts`, `reservations`, `reservations_articles`,
`reservations_statuts`, `fichiers`.
Test/bac à sable (ignorer) : `reservations_test`, `reservations_test_avec_id`.
Admin : `etats`, `admin_menu`, `admin_menus_groupes`, `admin_utilisateurs`,
`admin_utilisateurs_groupes`, `admin_utilisateurs_session`, `log_cron`.
Créées par migration (`metier/schema.php`) : `admin_schema`, `admin_utilisateurs_preferences`.
Migration 3 : menu 6 « Administration » (`admin_menu`, `admin_menus_groupes`), groupe 1 seul.
Migration 4 : répare les adhérents copiés (id_etat 0 → 1, cle_client vide → clé générée).
Migration 5 : `articles.ordre_article` passe en DECIMAL(8,2) (priorité 1,3 / 1,4).
Migration 6 : inventaires dupliqués sans état (invisibles) → actif/archivé.
Migration 6 : `articles.id_article_remplacant` (NULL ou id du remplaçant ; l'article remplacé est archivé, pas d'état dédié) ; `id_etat` NULL réparés (articles → 3, réservations vides → 3 sinon 2, inventaires/utilisateurs → 2).
`clients_statuts` n° 2 « Administrateur CDF » = dispensé de cotisation (`ADMINISTRATION_STATUT_DISPENSE`).

## Colonnes (d'après les INSERT réels)

- **clients** : `id_client`(PK), `association`, `nom`, `prenom`, `adresse1..3`,
  `cp`, `ville`, `telephone`, `email`, `commentaire`, `cle_client`,
  `date_creation`, `date_modification`, `id_etat`, `id_statut_client`,
  `id_membre_auteur`.
- **clients_adhesions** : `id_client`, `annee`, `montant`, `date_creation`,
  `date_modification`, `id_membre_auteur`.
- **articles** : `id_article`(PK), `designation`, `commentaire`, `date_creation`,
  `date_modification`, `id_etat`, `ordre_article`, `id_membre_auteur`.
- **reservations** : `id_reservation`(PK), `id_client`, `commentaire`, `don`,
  `date_don`, `date_depart`, `date_retour`, `date_creation`, `date_modification`,
  `heure_modification`, `annee_reservation`, `id_etat`, `id_statut_reservation`,
  `id_membre_auteur`.
- **reservations_articles** : `id_reservation`, `id_article`, `quantite_reservee`,
  `id_membre_auteur`.
- **inventaires** : `id_inventaire`(PK), `commentaire`, `date_inventaire`,
  `date_creation`, `date_modification`, `id_statut_inventaire`,
  `id_type_inventaire`, `id_etat`, `id_membre_auteur`.
- **admin_utilisateurs** : `id_utilisateur`(PK), `id_utilisateur_groupe`,
  `prenom_utilisateur`, `nom_utilisateur`, `email_utilisateur`,
  `mdp_utilisateur` (SHA-256 salé), `items_par_page`, `jeton_mdp` (empreinte SHA-256 du
  jeton de réinitialisation, NULL une fois utilisé) et `date_jeton_mdp` (émission : expiration
  1 h, une demande par 15 min) — ces deux colonnes viennent de la migration 2.
- **admin_utilisateurs_session** : `id_utilisateur`, `id_admin_menu`, `colonne`,
  `colonne_titre_fr`, `largeur`, `ordre`, `sens_tri`, `tri_utilisateur`,
  `items_par_page`.
- **admin_menu** : `id_admin_menu`(PK), `titre_fr`, `url`, `niveau`, `id_parent`,
  `ordre`.
- **admin_menus_groupes** : `id_utilisateur_groupe`, `id_admin_menu`, `droit`.
- **log_cron** : `date`, `id_reservation`.
- **admin_schema** : `id_schema`(PK, toujours 1), `version`, `date_modification`.
- **admin_utilisateurs_preferences** : `id_utilisateur` + `cle` (PK), `valeur`,
  `date_modification`. Préférence absente = valeur par défaut (comportement antérieur).

## Évolution du schéma : migrations à chaud

Une sauvegarde **antérieure** peut être restaurée à tout moment : le code la remet à
niveau seul. Toute modification de schéma est une **migration numérotée** ajoutée en fin
de `SchemaMigrations()` (`metier/schema.php`), jamais un `ALTER` manuel.
`SchemaMettreAJour()` (appelée après la connexion dans `config_general.php` et la tâche
planifiée) compare `admin_schema.version` à la dernière migration et applique l'écart ;
base sans `admin_schema` = version 0, tout est rejoué. Chaque migration est donc
**rejouable** (vérifier l'état réel avant d'agir). Sens unique : un ancien code ne lit
jamais une base plus récente → supprimer une colonne ou changer un type est permis
(en convertissant les données dans la migration).

## Conventions de schéma (à respecter pour toute nouvelle table/colonne)

- PK : `id_<table_singulier>`. FK : même nom que la PK cible.
- Socle d'audit sur les tables métier : `date_creation`, `date_modification`,
  `id_membre_auteur` (= `$_SESSION["id_membre_auteur"]`).
- Soft-delete via `id_etat` (FK → `etats` ; 1/2/3). Filtrer la visibilité selon
  `GestionUtilisateursEtats($_SESSION["id_utilisateur_groupe"])`.
- Statut métier séparé : `id_statut_*` distinct de `id_etat`.

## Relations clés

`clients 1—N clients_adhesions` · `clients 1—N reservations` ·
`reservations 1—N reservations_articles N—1 articles` ·
`inventaires 1—N inventaires_articles N—1 articles` ·
`admin_utilisateurs_groupes 1—N admin_utilisateurs` ·
`(admin_menu × admin_utilisateurs_groupes) → admin_menus_groupes(droit)`.
