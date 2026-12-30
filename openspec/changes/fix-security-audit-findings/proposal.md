# Proposal

## Why

Le premier audit de sécurité du module a relevé neuf constats. Trois sont acceptés et inscrits dans le registre des risques. Les six autres sont à corriger : l'un expose les contacts privés sur certaines versions de Dolibarr, un autre permet à un modèle piégé d'exécuter du script dans la session d'un administrateur.

## What Changes

- **Contacts privés (élevé) :** le module vérifie lui-même qu'un contact privé appartient à l'utilisateur. Dolibarr 24.0.0 à 24.0.2 ne le fait pas dans la fonction utilisée. Les versions suivantes ne sont pas exposées.
- **Modèle piégé (moyen) :** les noms de champs d'un modèle s'affichent comme du texte dans l'infobulle des réglages, jamais comme du HTML.
- **Modèles publics (faible) :** l'aide au dépôt et le README avertissent qu'un modèle est lisible sans connexion, même inactif, et ne doit contenir aucune vraie adresse.
- **Antivirus (faible) :** un modèle déposé passe par l'antivirus configuré dans Dolibarr.
- **Adresse libre (faible) :** le README ne promet plus que rien n'est journalisé. Les suggestions de Dolibarr envoient la ville ou le code postal dans une URL.
- **Appel direct (faible) :** les fichiers de classes appelés par leur URL s'arrêtent sans erreur.

Hors périmètre : les trois risques acceptés, le blocage des modèles inactifs, dont l'aperçu et le test ont besoin, et le numéro de version, géré par la publication.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `address-label-printing` : protection des contacts privés sur toutes les versions acceptées.
- `label-templates` : affichage des noms de champs, antivirus et avertissement au dépôt.
- `module-settings` : appel direct des fichiers du module.

Ces capacités sont encore décrites par `add-shipping-label-printing` et `add-address-label-printing`. Ce changement doit être archivé après eux.

## Impact

- Code : `lib/shippinglabel.lib.php`, `admin/setup.php`, trois fichiers de `class/`, `core/modules/modShippingLabel.class.php`, `langs/`, `README.md` et version de Dolibarr dans `dev/docker-compose.yml`.
- Aucun changement de base de données, de réglage ou de version minimale de Dolibarr.
- Un antivirus activé mais mal configuré bloquera le dépôt des modèles, comme les autres dépôts de Dolibarr.
