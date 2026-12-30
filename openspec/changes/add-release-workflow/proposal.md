# Proposal

## Why

Le module n'a aujourd'hui ni tag, ni release, ni archive installable depuis Dolibarr : il faut télécharger le dépôt, renommer le dossier et le copier sur le serveur. Rien ne prévient non plus un administrateur qu'une version plus récente existe.

## What Changes

- Ajout d'un workflow GitHub Actions déclenché à la main depuis `main`, avec un champ de version. Il contrôle la version, lance les tests, inscrit la version dans le descripteur du module, crée le commit et le tag, fabrique le ZIP, puis publie la release GitHub.
- Versions acceptées : stables uniquement, au format `X.Y.Z` de [SemVer](https://semver.org/lang/fr/), et supérieures à la version en cours. Dolibarr refuse le nom d'un ZIP portant une préversion comme `1.1.0-rc.1`.
- Rien n'est poussé tant que les tests et le contrôle du ZIP n'ont pas réussi.
- Chaque release contient le ZIP installable, `module_shippinglabel-X.Y.Z.zip`, et un fichier `version.txt`.
- Le module déclare à Dolibarr où lire la dernière version publiée. Le bouton de Dolibarr qui recherche les mises à jour des modules le prend alors en compte.
- Le README décrit l'installation et la mise à jour par ZIP, ainsi que la publication d'une version.

Hors périmètre : préversions, lancement des tests sur les pull requests, publication sur DoliStore, installation automatique des mises à jour, alerte affichée sans action de l'administrateur.

## Capabilities

### New Capabilities

- `release-process` : publication d'une version du module, contrôles préalables, contenu de la release et reprise après un échec.
- `update-check` : signalement d'une nouvelle version dans la liste des modules de Dolibarr.

### Modified Capabilities

Aucune.

## Impact

- **Code** : nouveau workflow dans `.github/`, script de release et ses tests, une propriété dans le descripteur du module, `.gitattributes` et README. Les fonctions d'impression ne changent pas.
- **Version** : seul le workflow modifie la version du module. Les autres changements ne doivent plus l'augmenter à la main.
- **GitHub** : le workflow pousse directement un commit sur `main`, qui n'est pas protégée aujourd'hui. Si elle le devient, il faudra prévoir une exception.
- **Installations existantes** : les versions 1.1.0 et antérieures ne connaissent pas le contrôle de mise à jour. Elles doivent être mises à jour une première fois à la main.
- **Réseau** : la recherche de mises à jour fait appeler GitHub par le serveur Dolibarr, qui lui révèle son adresse IP. Dolibarr en avertit déjà l'administrateur. Aucune donnée du module n'est envoyée.
- **Prérequis à la première release** : remplacer le numéro de module provisoire `500100`. Le numéro `892299` a été tiré au hasard dans la plage supérieure à 500000, que Dolibarr laisse libre sans réservation. Un module de cette plage ne peut pas être proposé sur DoliStore.
