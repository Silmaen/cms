# Changelog

Ce qui est livré. Ce qui est prévu est dans [`docs/roadmap.md`](docs/roadmap.md).

## En développement

- Sécurité et fiabilité : les PDF et fiches exigent une connexion (éditions financières réservées au groupe Administrateur, liens du cron signés) ; suppression d'un groupe d'utilisateurs avec garde-fous ; duplication d'un utilisateur ; tri sans préférence enregistrée ; « Réservations du jour », « sans adhésion », « sans dons », « état par article » et « fiche des retours » génèrent de nouveau leur PDF ; `index-test.php` ne plante plus.
- Sécurité et fiabilité : pièces jointes — téléversement limité aux types autorisés (images, PDF, documents) et à 10 Mo, noms assainis et jamais écrasés, exécution de scripts interdite dans `fichiers/` ; suppression sans injection SQL ni chemin libre ; « Copier » une réservation puis « Valider et envoyer » confirme la nouvelle réservation (et non l'ancienne) ; dupliquer un inventaire donne un inventaire actif (migration 6 répare les copies invisibles).
- Articles : un administrateur peut déclarer qu'un article est remplacé par un autre (l'article remplacé est archivé, « remplacé par … » dans la liste) ; copier une réservation reporte et additionne les quantités sur le remplaçant et signale les articles non repris (migration 6).
- Réservation : modifier n'efface plus les articles réservés absents du formulaire (article retiré de l'inventaire, ou hors liste en réservation classique) ; ils sont conservés, listés en tête du formulaire et restent soumis au contrôle de stock.
- Listes : Activer / Archiver / Supprimer ne mettent plus `id_etat` à NULL (fiche invisible partout) ; la migration 6 répare les fiches touchées.
- Articles : la priorité (« Ordre ») accepte les décimales (1,3 puis 1,4 après 1) et classe la réservation classique (migration 5) ; réservation et fiche adhérent : téléphone et e-mail à côté du nom et des dates, sur fond rouge s'ils manquent ; Administration : annonceurs et associations de la commune dispensés de cotisation comme les administrateurs, avec le motif affiché.
- Adhérents : « Copier » crée désormais un adhérent actif avec sa clé client (avant : affiché « Supprimé » et liens de confirmation inutilisables ; migration 4 répare les fiches existantes) ; à la création et à la copie, avertissement si une fiche existante a le même e-mail, téléphone, nom/prénom (même inversés ou avec une faute) ou la même association, avec bouton « Créer quand même » ; libellés de formulaire corrigés.
- Réservation : cases « Réservés en premier » et « Masquer les non réservés » sur la liste des articles (choix mémorisé dans le navigateur) ; liste des réservations : pastille « n périodes » sur les réservations multi-périodes.
- Réservation sur plusieurs périodes (lundi→vendredi, vendredi→lundi) : nombre de périodes au choix à la création, à la copie et à la modification (départ modifiable), dates contrôlées côté serveur, stock vérifié période par période — un conflit refuse l'enregistrement et s'affiche (article, période, manque) sans perdre la saisie.
- Onglet Administration (groupe Administrateur Informatique) : dons d'une période par adhérent, comparés à la cotisation attendue (5 € par défaut, administrateurs du comité dispensés), avec compteurs et application en un clic sur l'exercice de la date de fin.
- Réservation : association et adhérent avec recherche par mots-clés (n'importe quel ordre, sans accents), au lieu de la seule première lettre ; synchronisation des deux champs sans boucle.
- Réservation : la liste des articles s'affiche de nouveau en réservation classique (requête cassée), qui devient une case à cocher réversible ; en-tête repliable, replié à la réouverture, avec adhérent, sortie et retour toujours visibles.
- Fiche adhérent : fin du message « Pb d'accès à la table clients_dons » — `GROUP BY … DESC` refusé par MySQL 8 (les dons de l'historique restaient à 0) et bornes d'exercice sans HTML parasite.
- PDF : plus de fichier vide, la cause (texte émis avant le document, aucune page, PDF invalide) s'affiche dans une page aux couleurs du site et est journalisée ; les états sans donnée disent « Aucune donnée à imprimer ».
- Mot de passe perdu : plus d'e-mail pour une adresse inconnue ou un compte inactif, un seul envoi par compte toutes les 15 minutes, champ piège anti-robots, envoi par lien réservé aux utilisateurs connectés, plus de copie cachée.
- Liens envoyés par e-mail (mot de passe perdu, tâche planifiée) vers l'adresse de l'environnement courant au lieu de la prod, en https ; un serveur peut déclarer son environnement à la tâche planifiée (`CDF_ENV_SERVEUR` dans `config_secrets.php`).
- Lien de réinitialisation du mot de passe : jeton aléatoire valable une heure et à usage unique (au lieu de la clé permanente du compte), règles du mot de passe vérifiées côté serveur et messages d'échec affichés.
- Tâche planifiée : les réservations dont la date de retour est passée sont de nouveau archivées (mauvais filtre `id_etat` conservé lors de la fusion prod/recette).
- E-mails du site (tâche planifiée, confirmation et annulation de réservation, mot de passe perdu) de nouveau conformes : un seul `Subject`, sujet et expéditeur accentués encodés, `Bcc` valide ; envoi centralisé dans `GestionEnvoiMail()`.
- Tâche planifiée : un échec d'envoi de l'e-mail récapitulatif est signalé, et la date des retours y figure.
- Téléphone : grilles d'articles (réservation, inventaire, historique adhérent) sur deux lignes avec libellés au lieu d'un défilement horizontal ; boutons d'action côte à côte ; bloc « Informations Adhérent » replié par défaut.
- Listes : plus de défilement horizontal de 15 px sur ordinateur (marges négatives des lignes hors conteneur).
- **Affichage sur téléphone et tablette**, dans les deux interfaces : listes en cartes (libellés, actions en bas), menu replié sous 992 px, formulaires et impressions sur une colonne, grilles d'articles défilables, plus aucun défilement horizontal de 360 à 1 200 px.
- Info-bulles ajoutées sur les 24 boutons et liens à icône seule qui n'en avaient pas (Valider, Ajouter, Imprimer, photo d'article…) et sur les pastilles d'état (Actif / Archivé / Supprimé) ; test qui l'impose à tous les templates.
- Template inutilisé `header-cdn.tpl` (variante du header chargée depuis des CDN) supprimé.
- Fil d'ariane : « // Réservations » (doublon de l'onglet et du titre) supprimé des listes et de l'accueil ; les formulaires affichent un lien « ← Retour à la liste ».
- Cookie de session en `SameSite=Lax` (avertissement du navigateur supprimé).
- Formulaire article : l'en-tête n'est plus affiché en double (test de non-régression sur tous les templates).
- Console du navigateur assainie : police Font Awesome 4.7 aux boîtes de glyphes recalculées (avertissement « Glyph bbox was incorrect »), référence à une carte de sources absente retirée de `popper.min.js` (404).
- **Interface « moderne »** au choix dans « Mes préférences » (barre claire, tableaux et formulaires en cartes, pagination en pastilles), compatible thème sombre ; l'interface classique reste celle par défaut.
- Interface moderne : icônes au trait fin (Bootstrap Icons, servies en local) et palette de boutons harmonisée, avec boutons d'action teintés dans les listes.
- Interface moderne : boutons d'action des listes sur une seule ligne, en trois groupes (consultation/édition, état, suppression à part).
- Interface moderne : barre de filtres des listes en barre d'outils (recherche avec loupe, filtres en pastilles entièrement cliquables, bouton « Ajouter » libellé).
- Interface moderne : formulaires avec libellés au-dessus des champs et barre Annuler / Enregistrer collée en bas d'écran ; en-tête de page (fil d'ariane + titre à gauche, message en pastille) ; tri, info-bulles et boîtes de confirmation modernisés.
- **Thème sombre** au choix dans « Mes préférences » (clair, sombre, ou automatique selon l'appareil) ; le thème clair est inchangé.
- Écran **« Mes préférences »** (icône ⚙ de la barre) : thème et nombre de lignes par page, appliqué à toutes les listes.
- Mise à jour du schéma de la base **à chaud** par migrations numérotées : une sauvegarde ancienne restaurée se remet à niveau seule.
- Passage à **PHP 8.5** (`.ovhconfig`, image Docker locale, CI).
- Smarty 3.1.32 → **4.5.8** et TCPDF 6.4.1 → **6.11.4**, compatibles PHP 8.5.
- Accents des PDF restaurés : ils étaient devenus `�` lors de la conversion des sources en UTF-8 ; `utf8_encode()` (déprécié) supprimé.
- `date(m)` corrigé en `date("m")` dans la fiche adhérent (erreur fatale en PHP 8).
- PDO reste en mode d'erreur silencieux, comme en PHP 7, au lieu de lever des exceptions.
- Jeu de caractères de la connexion passé dans le DSN (`PDO::MYSQL_ATTR_INIT_COMMAND` est déprécié en 8.5).
- php-cs-fixer 3.13.0 → **3.95.27** (compatible PHP 8.5).
