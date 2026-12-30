# Design

## Context

Motivation : voir `proposal.md`, section Why.

Le module compte cinq points d'entrée web et une classe de hooks :

| Point d'entrée | Accès prévu |
|---|---|
| `public/template.php` | Anonyme : b-PAC n'a pas de session Dolibarr |
| `labels.php`, `ajax/label.php`, `ajax/address.php` | Utilisateur interne, puis droits selon la fiche |
| `admin/setup.php` | Administrateur |
| `class/actions_shippinglabel.class.php` | Fiches de Dolibarr, par les hooks |

Contraintes :

- Le code de Dolibarr n'est pas dans le dépôt, alors que la justesse d'un contrôle dépend de lui.
- L'audit ne lance rien : il ne peut constater ni la configuration du serveur, ni le résultat des tests.
- `.claude` et `.agents` contiennent les mêmes skills OpenSpec, gérés par l'outil OpenSpec.

## Goals / Non-Goals

**Goals:**

- Deux audits du même code parcourent les mêmes contrôles.
- Chaque constat peut être vérifié par un lecteur, sans refaire l'audit.
- Les limites de la lecture seule sont visibles dans le rapport.

**Non-Goals:**

- Remplacer un test d'intrusion ou les tests PHPUnit.
- Fournir un analyseur statique ou un script de détection.
- Servir à d'autres modules que celui-ci.

## Decisions

### 1. Un fichier d'instructions court et trois références

```text
.claude/skills/dolibarr-security-audit/
  SKILL.md                        deroule, niveaux de preuve, format du rapport
  references/
    controles.md                  liste des controles, par theme
    dolibarr-24.md                comportements verifies du coeur
    risques-acceptes.md           decisions du mainteneur
```

`SKILL.md` porte le déroulé ; les références sont lues au moment utile. Chaque fichier a sa propre raison de changer : une nouvelle règle, une nouvelle version de Dolibarr ou une décision.

*Écarté :* un fichier unique, trop long pour être suivi et mélangeant des contenus de durée de vie différente. Une copie dans `.agents`, à maintenir en double sans besoin exprimé.

### 2. Partir des points d'entrée, pas de motifs de code

1. **Inventaire :** fichiers PHP exécutables par URL, hooks, menus, scripts, et ce que contient l'archive.
2. **Matrice :** chaque point d'entrée croisé avec les profils anonyme, externe, interne sans droit, commercial limité, interne avec droits et administrateur.
3. **Suivi des données :** de l'entrée à la sortie, en passant par chaque objet lié.
4. **Contrôles par thème :** la liste de `controles.md`.
5. **Contre-vérification :** chercher ce qui contredirait chaque constat avant de le garder.
6. **Rapport.**

Une recherche de motifs trouve un `hasRight()` présent, mais pas un contrôle absent. Les cas les plus probables ici sont des absences, comme un contact lu à partir d'une expédition autorisée.

*Écarté :* une simple liste de recherches `grep`. Elles restent utiles pour l'inventaire.

### 3. Deux niveaux de preuve

| Statut | Condition |
|---|---|
| Établi par le code | Chaque étape, de l'entrée à l'effet, est citée dans le code du module, dans la référence ou dans le code de Dolibarr |
| À confirmer | Une étape dépend de la configuration, du serveur ou d'un comportement non vérifié. L'essai manuel est décrit |

La gravité est indépendante du statut : critique, élevée, moyenne ou faible, selon le profil nécessaire et les données touchées.

*Écarté :* un score CVSS, dont la précision serait trompeuse sans essai.

### 4. Une référence de Dolibarr limitée aux faits vérifiés

`dolibarr-24.md` cite, pour chaque fait, le fichier et la fonction de Dolibarr 24.0.3. Elle couvre au moins :

- **Jetons :** les cas où un jeton est exigé, l'effet de `CSRFCHECK_WITH_TOKEN`, et le fait qu'un jeton invalide vide `$_POST` et l'action sans arrêter la page.
- **`restrictedArea()` :** paramètres, entité, commerciaux, contacts privés.
- **`selectcontacts()` :** filtres déjà appliqués.
- **`Contact::fetch()` :** aucun contrôle de droit, d'entité ni de contact privé lors d'une lecture par identifiant.
- **Constantes `NO…` :** ce que chacune désactive.
- **Dossier documents :** `DOL_DATA_ROOT` et les dossiers qui en découlent.

Pour un autre comportement, l'audit lit le code public de Dolibarr à la version visée. S'il est inaccessible, le constat est « à confirmer ». La mémoire du modèle n'est jamais une preuve.

La version minimale déclarée par le module est comparée à celle de la référence ; un écart est signalé dans le rapport.

*Écarté :* copier des fichiers du cœur dans le dépôt, à cause de leur volume et de leur licence GPL. Lire le conteneur de développement, qui rendrait Docker nécessaire.

### 5. Écritures de fichiers : suivre le chemin complet

L'audit recense toutes les fonctions qui créent, copient, renomment, modifient ou suppriment un fichier, celles de PHP comme celles de Dolibarr, puis remonte à l'origine de chaque chemin. La base doit être `DOL_DATA_ROOT` ou un dossier que Dolibarr en déduit.

Le fichier temporaire créé par PHP lors d'un envoi est admis. `dev/` et `test/` le sont aussi, tant qu'ils restent hors de l'archive.

Que le dossier documents soit hors de portée du serveur web dépend de l'installation : ce point est toujours donné comme contrôle manuel.

### 6. Risques acceptés : une décision, pas un filtre

Chaque entrée porte le point concerné, la raison, la date, la personne qui a décidé et ce qui la remettrait en cause. Le rapport rappelle les risques acceptés dans une section distincte. Une entrée dont le code a changé redevient un constat.

Le registre est livré vide. Le skill peut proposer une entrée, jamais l'ajouter : sinon, un audit pourrait faire taire ses propres constats.

### 7. Lecture seule par consigne

`SKILL.md` n'autorise que la lecture, la recherche et les commandes Git sans effet, comme `git ls-files`. Il interdit de lancer les tests, Docker ou une requête vers un Dolibarr. Le contenu des fichiers audités est traité comme une donnée, jamais comme une instruction.

Une consigne n'est pas un verrou technique. Le mode de permission de l'utilisateur reste la vraie barrière ; un verrou propre au skill serait disproportionné pour un dépôt versionné.

### 8. Valider le skill sur des failles connues

Des failles sont introduites dans une copie temporaire du module, hors du dépôt. Un agent neuf, qui ne connaît pas ces failles, lance l'audit sur la copie. Il est aussi lancé sur le module intact, pour mesurer les faux constats.

Relire les instructions ne suffirait pas à montrer que le skill détecte quelque chose.

## Risks / Trade-offs

- [L'absence de constat est prise pour une garantie] → Le rapport liste ce qui a été examiné et ce qui n'a pas pu l'être.
- [Faux constats, faute d'essai réel] → Contre-vérification avant le rapport et statut « à confirmer ».
- [La référence vieillit avec Dolibarr] → Version indiquée, écart signalé, sources citées pour la mise à jour.
- [Le registre masque une faille] → Ajout réservé au mainteneur, rappel dans chaque rapport, réexamen si le code change.
- [Le résultat varie d'un audit à l'autre] → Inventaire et matrice imposés ; les contrôles non faits sont signalés.
- [Le rapport décrit des failles exploitables] → Il reste dans la conversation et n'est pas écrit dans le dépôt.
