# Tasks

## 1. Script de release

- [x] 1.1 Créer `dev/release.js` avec la commande `check` (format et progression de la version) et vérifier par `test/js/release.test.js` chaque exemple des exigences « Format de la version » et « Progression de la version », dont `1.10.0` après `1.9.0` et la première release sans tag
- [x] 1.2 Ajouter la commande `build` (descripteur, commit, tag, ZIP et `version.txt`), exclure `/.github` dans `.gitattributes`, et vérifier par un test dans un dépôt git temporaire que la version est identique partout et que seule la ligne de version du descripteur change
- [x] 1.3 Ajouter le contrôle du ZIP et vérifier par des tests qu'il refuse un dossier de développement non exclu, une racine incorrecte et un descripteur absent ou d'une autre version
- [x] 1.4 Fabriquer un ZIP de test, l'installer depuis la page de déploiement d'un Dolibarr 24.0.3 jetable, puis installer une version supérieure par-dessus ; vérifier la version affichée, l'activation et la conservation d'un réglage et d'un modèle déposé
- [x] 1.5 Remplacer dans le README l'installation par copie de dossier par l'installation et la mise à jour par ZIP, y compris l'autorisation du déploiement dans Dolibarr et la réactivation du module, et vérifier la procédure pendant la tâche 1.4

## 2. Recherche de mises à jour

- [x] 2.1 Définir `url_last_version` dans le descripteur et vérifier par des tests PHP, avec des adresses de test, les cas version plus récente, version identique et fichier introuvable
- [x] 2.2 Documenter dans le README la recherche de mises à jour, son déclenchement par l'administrateur, l'appel à GitHub et le cas d'un serveur sans accès à Internet, et vérifier que les libellés cités sont ceux de Dolibarr 24.0.3 en français

## 3. Workflow GitHub

- [x] 3.1 Créer `.github/workflows/release.yml` avec le champ de version, la limitation à `main`, l'exécution unique, les droits minimaux et les jobs `check` et `test` ; vérifier le fichier avec `actionlint` et les commandes de test sur un poste, depuis une copie neuve du dépôt
- [x] 3.2 Ajouter le job `tag` (préparation, dépôt de l'artefact, envoi atomique) et vérifier avec un dépôt distant local qu'une branche `main` avancée fait refuser à la fois le commit et le tag
- [x] 3.3 Ajouter le job `publish` (release à partir de l'artefact, notes générées, reprise après un brouillon) et vérifier avec `actionlint` et une relecture qu'une release déjà publiée n'est jamais modifiée
- [x] 3.4 Documenter dans le README la publication d'une version et la reprise après un échec, et vérifier que chaque étape correspond aux noms affichés par le workflow

## 4. Première release

- [x] 4.1 Remplacer le numéro de module provisoire `500100` par un numéro tiré au hasard dans la plage libre de Dolibarr, `892299`, et vérifier que le module s'active et garde ses réglages après la mise à jour depuis la 1.1.0
- [x] 4.2 Une fois le changement fusionné dans `main`, lancer le workflow avec une version invalide, puis depuis une autre branche, et vérifier que les deux échouent sans rien publier
- [ ] 4.3 Publier la première version et vérifier le tag, le commit, les notes et les deux fichiers de la release, puis installer le ZIP téléchargé depuis GitHub
- [ ] 4.4 Sur un Dolibarr de test, vérifier avec l'adresse réelle qu'une version installée plus ancienne est signalée et que la dernière ne l'est pas
