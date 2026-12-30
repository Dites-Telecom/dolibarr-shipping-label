# Proposal

## Why

Le module lit des tiers, des contacts et des expéditions, et sert un fichier sans connexion. Une erreur de contrôle d'accès exposerait des données personnelles. La commande `/security-review` n'examine que les changements en cours et ne connaît pas les règles de Dolibarr : rien ne permet aujourd'hui de vérifier tout le module de façon répétable.

## What Changes

- Ajout d'un skill de projet, `dolibarr-security-audit`, qui audite tout le module, ou seulement un fichier ou un dossier donné.
- Audit en lecture seule : ni Docker, ni requête vers un Dolibarr, ni modification de fichier.
- Contrôles propres à Dolibarr :
  - code et données accessibles sans connexion, fichiers du module accessibles par URL ;
  - contournement des sécurités de Dolibarr ;
  - permissions, commerciaux, utilisateurs externes, contacts privés, entités et accès indirects ;
  - jetons anti-CSRF ;
  - fichiers écrits uniquement dans le dossier documents de Dolibarr.
- Contrôles généraux : injections, fichiers déposés, données personnelles, poste d'impression, dépendances, secrets, contenu de l'archive et tests de refus manquants.
- Constats classés par gravité, qui distinguent ce que le code établit de ce qui reste à confirmer.
- Référence des comportements de sécurité de Dolibarr 24.0.3, jointe au skill.
- Registre versionné des risques acceptés, vide au départ.

Hors périmètre : correction des failles, essais d'attaque, audit du cœur de Dolibarr ou d'autres modules, lancement automatique en intégration continue, recherche en ligne des vulnérabilités des dépendances. Les points déjà repérés dans le module ne sont pas corrigés par ce changement.

## Capabilities

### New Capabilities

- `security-audit` : périmètre, contrôles, niveau de preuve et rapport de l'audit de sécurité du module.

### Modified Capabilities

Aucune.

## Impact

- **Code** : nouveau dossier `.claude/skills/dolibarr-security-audit/` et une section dans le README. Le code du module ne change pas.
- **Installation** : aucun effet. `.claude` est déjà exclu de l'archive du module.
- **Dépendances** : aucune. Le code public de Dolibarr peut être consulté en ligne quand la référence jointe ne suffit pas.
- **Confidentialité** : le rapport reste dans la conversation. Aucun extrait du module n'est envoyé à un service en ligne par une recherche.
