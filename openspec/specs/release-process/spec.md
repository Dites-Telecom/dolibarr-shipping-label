# release-process Specification

## Purpose
Permet de publier une version du module en une seule action, avec des contrôles qui empêchent de diffuser une version incorrecte, non testée ou impossible à installer.

## Requirements

### Requirement: Déclenchement manuel
Le processus de release SHALL être lancé à la main depuis GitHub, avec la version à publier comme seule saisie. Il MUST refuser toute autre branche que `main`.

#### Scenario: Lancement depuis main
- **WHEN** un mainteneur lance le workflow sur `main` avec la version `1.1.0`
- **THEN** la publication de la version 1.1.0 commence

#### Scenario: Lancement depuis une autre branche
- **WHEN** un mainteneur lance le workflow sur une autre branche
- **THEN** le workflow échoue avec un message qui demande de choisir `main`
- **AND** rien n'est publié

### Requirement: Format de la version
Le processus MUST n'accepter que les versions stables de SemVer 2.0.0, au format `X.Y.Z`, sans préfixe, préversion ni métadonnées.

#### Scenario: Version valide
- **WHEN** la version saisie est `1.10.0`
- **THEN** son format est accepté

#### Scenario: Version invalide
- **WHEN** la version saisie est `v1.1.0`, `1.1`, `01.1.0`, `1.1.0-rc.1`, `1.1.0+5` ou un texte quelconque
- **THEN** le workflow échoue avant les tests, avec un message qui rappelle le format attendu
- **AND** rien n'est publié

### Requirement: Progression de la version
Le processus MUST refuser une version qui n'est pas strictement supérieure à celle du module et à la plus haute version déjà taguée, selon l'ordre de SemVer.

#### Scenario: Version supérieure
- **WHEN** la dernière version est `1.9.0` et la version saisie `1.10.0`
- **THEN** la version est acceptée

#### Scenario: Version déjà publiée ou inférieure
- **WHEN** la version saisie est égale ou inférieure à la dernière version
- **THEN** le workflow échoue avant les tests, avec un message qui indique la dernière version
- **AND** rien n'est publié

#### Scenario: Première release
- **WHEN** aucun tag n'existe et que le module est en version `1.0.1`
- **THEN** `1.0.2` est acceptée et `1.0.1` est refusée

### Requirement: Tests obligatoires
Le processus MUST lancer tous les tests PHP et JavaScript du module et s'arrêter si l'un d'eux échoue.

#### Scenario: Échec d'un test
- **WHEN** un test échoue
- **THEN** le workflow échoue
- **AND** aucun commit, tag ni release n'est publié

### Requirement: Version unique
La version saisie MUST être identique dans le descripteur du module, le nom du ZIP et le fichier `version.txt`. Le tag MUST être cette version précédée de `v`, posé sur le commit qui inscrit la version.

#### Scenario: Publication de la version 1.1.0
- **WHEN** la version 1.1.0 est publiée
- **THEN** le tag `v1.1.0` désigne un commit de `main` où le module déclare la version `1.1.0`
- **AND** le ZIP s'appelle `module_shippinglabel-1.1.0.zip` et `version.txt` contient `1.1.0`

### Requirement: Publication du commit et du tag
Le processus MUST pousser le commit et le tag ensemble, ou aucun des deux, et seulement après la création et le contrôle du ZIP.

#### Scenario: ZIP incorrect
- **WHEN** le contrôle du ZIP échoue
- **THEN** ni le commit ni le tag ne sont poussés

#### Scenario: main modifiée pendant la release
- **WHEN** un commit est ajouté à `main` entre le lancement et l'envoi
- **THEN** l'envoi est refusé, sans écraser ce commit
- **AND** ni le tag ni la release ne sont publiés

### Requirement: ZIP installable
Le ZIP MUST pouvoir être installé depuis la page de Dolibarr qui déploie un module externe. Il MUST contenir un seul dossier racine, `shippinglabel`, avec les fichiers nécessaires au module et sa licence, sans les tests, les outils de développement ni les spécifications.

#### Scenario: Installation
- **WHEN** un administrateur dépose le ZIP d'une release dans un Dolibarr 24.0 qui autorise ce déploiement
- **THEN** le module est installé, apparaît dans la liste avec la version de la release et peut être activé

#### Scenario: Mise à jour
- **WHEN** un administrateur dépose le ZIP d'une version plus récente que celle installée
- **THEN** la nouvelle version remplace l'ancienne
- **AND** les réglages et les modèles déposés ou modifiés sont conservés

#### Scenario: Fichiers de développement
- **WHEN** on liste le contenu du ZIP
- **THEN** il ne contient ni test, ni outil de développement, ni spécification, ni fichier de configuration du dépôt

### Requirement: Release GitHub
Le processus SHALL publier, pour chaque version, une release GitHub liée au tag, avec des notes générées, le ZIP et `version.txt` en pièces jointes. La release MUST n'être visible du public qu'une fois ces fichiers joints.

#### Scenario: Release publiée
- **WHEN** toutes les étapes réussissent
- **THEN** la release est la dernière version du dépôt et propose les deux fichiers

### Requirement: Reprise de la publication
Si la création de la release échoue après l'envoi du tag, le processus SHALL permettre de relancer cette seule étape, avec le ZIP déjà contrôlé.

#### Scenario: Panne pendant la création de la release
- **WHEN** la création de la release échoue, puis que le mainteneur relance l'étape en échec
- **THEN** la release est publiée avec le même tag et le même ZIP
- **AND** aucun nouveau commit ni tag n'est créé

### Requirement: Une release à la fois
Le processus MUST empêcher deux releases de s'exécuter en même temps.

#### Scenario: Deuxième lancement
- **WHEN** un mainteneur lance une release alors qu'une autre est en cours
- **THEN** la seconde attend la fin de la première sans l'interrompre
