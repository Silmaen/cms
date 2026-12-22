# Le métier

Ce document explique le contexte d'usage de l'application, sans jargon
technique.

## À quoi sert l'application

Un **comité des fêtes** est une association qui organise des animations locales
et met du **matériel** à disposition (tables, chaises, vaisselle, etc.), le plus
souvent en le prêtant ou le louant à ses adhérents pour leurs événements.

L'application sert à gérer tout cela au même endroit :

- les **adhérents** et leurs **adhésions** annuelles ;
- le **matériel** disponible et son **inventaire** ;
- les **réservations** de matériel, avec leurs dates de sortie et de retour ;
- les **documents** à imprimer (reçus, bordereaux, listes).

## Le vocabulaire

| Terme                 | Signification                                                                                  |
|-----------------------|------------------------------------------------------------------------------------------------|
| **Client / adhérent** | La personne ou l'association qui bénéficie du service. Chaque client possède une clé unique.   |
| **Adhésion**          | La cotisation payée pour une année donnée. Un même client cotise chaque année.                 |
| **Article**           | Un type de matériel prêtable (une table, une chaise…).                                         |
| **Inventaire**        | Un état des stocks à une date donnée : quel matériel, en quelle quantité.                      |
| **Réservation**       | La demande d'un client portant sur du matériel, avec une date de départ et une date de retour. |
| **Don**               | Une somme offerte au comité, rattachée à une réservation.                                      |
| **Règlement**         | Un paiement (adhésion et/ou don), dont on peut éditer un reçu.                                 |
| **Exercice**          | L'année de référence utilisée pour les adhésions et les réservations.                          |

## Le parcours d'une adhésion

```mermaid
flowchart LR
    A[On retrouve ou<br/>on crée le client] --> B[On saisit l'adhésion<br/>année + montant]
    B --> C[On peut imprimer<br/>un reçu]
    C --> D[Le client apparaît dans<br/>la liste des adhérents de l'année]
```

## Le parcours d'une réservation

C'est le cœur de l'application. Un client réserve du matériel, l'emporte, puis le
ramène.

```mermaid
flowchart LR
    A[On choisit le client] --> B[On crée la réservation<br/>dates de départ et de retour]
    B --> C[On ajoute le matériel<br/>et les quantités]
    C --> D[On imprime le bordereau<br/>de départ]
    D --> E[Le client emporte<br/>le matériel]
    E --> F[Le client rapporte<br/>le matériel]
    F --> G[On imprime le bordereau<br/>de retour]
```

Quand la **date de retour est dépassée**, une tâche automatique (exécutée chaque
nuit) met la réservation à jour et prévient l'équipe par e-mail. Voir la section
« Tâche planifiée » du [README principal](../README.md).

## Le cycle de vie d'une réservation

Une réservation passe par plusieurs états au fil du temps :

```mermaid
stateDiagram-v2
    [*] --> Active : création
    Active --> Archivée : retour effectué ou date dépassée
    Active --> Supprimée : annulation
    Archivée --> Active : réouverture
    Archivée --> Supprimée : suppression
    Supprimée --> [*]
```

Rien n'est jamais réellement effacé : une réservation « supprimée » reste
consultable par les administrateurs.

## Où trouver quoi dans l'application

| Vous voulez…                 | Écran(s) concerné(s)                                     |
|------------------------------|----------------------------------------------------------|
| Gérer les adhérents          | Liste et fiche des clients                               |
| Enregistrer une adhésion     | Fiche client                                             |
| Gérer le matériel            | Liste et fiche des articles                              |
| Faire un inventaire          | Liste et fiche des inventaires                           |
| Créer/suivre une réservation | Liste et fiche des réservations                          |
| Imprimer un document         | Écrans « impressions » (reçus, listes du jour, retours…) |
| Administrer les comptes      | Écrans utilisateurs et groupes                           |
| Contrôler les cotisations    | Onglet Administration (administrateurs informatiques)    |

## Périodes et conflits de stock

Une **période** va du lundi au vendredi suivant ou du vendredi au lundi suivant. Une réservation couvre une ou plusieurs périodes consécutives (jusqu'à 12) : son départ est un lundi ou un vendredi, son retour tombe en fin de période. Le formulaire propose un nombre de périodes ; la date de retour s'en déduit.

À la création, à la copie et à la modification, le serveur contrôle les dates, puis le stock **période par période** : pour chaque article, quantité déjà réservée par les autres réservations actives sur la période + quantité demandée ≤ stock du dernier inventaire. Un conflit refuse l'enregistrement et s'affiche (article, période, manque), le formulaire gardant la saisie. La « Qté disponible avant » est la plus faible des périodes (info-bulle : période limitante). Une réservation dont les dates ne changent pas et dont le retour est passé n'est pas recontrôlée (historique). Code : `metier/periodes.php`.

## Administration : dons et cotisations d'une période

Réservé au groupe « Administrateur Informatique ». On choisit une période, un montant de
cotisation (5 € par défaut) et, au besoin, l'exercice (octobre → septembre) ; par défaut,
celui qui contient la date de fin.

- **Sélection** : les adhérents ayant une réservation avec don dont le **retour** tombe dans la période.
- **Comparaison** avec leur cotisation de l'exercice : *conforme* (montant attendu), *non payée*
  (aucune ligne ou 0 €), *différente* (autre montant). L'en-tête compte les à mettre à jour, les à jour et les dispensés.
- **Dispense** (adhérents de fait) : les statuts « Administrateur CDF » et « Annonceur », et les « Association » dont la ville est Genay, sont listés avec leur motif mais jamais modifiés.
- **Appliquer** fixe la cotisation des adhérents cochés (création de la ligne ou mise à jour du montant).
