# Proposal

## Why

Les adresses des tiers et des contacts sont saisies à la main dans Dolibarr. Une faute de frappe, un mauvais code postal ou un CEDEX oublié ne se voit qu'au retour du courrier. La Poste propose une API publique, ControlAdresse, qui reconnaît une adresse française, en précise le bâtiment et en donne l'écriture postale, la plus proche de celle que ses machines liront sur le pli.

## What Changes

- Un lien « Vérifier l'adresse » apparaît sous le champ Adresse des formulaires de création et de modification d'un tiers ou d'un contact, lorsque le pays choisi est la France. Aucun bouton n'est ajouté à côté de Modifier, Cloner, Fusionner ou Supprimer.
- Un clic affiche les adresses proches connues de La Poste. L'utilisateur en choisit une, ce qui remplit l'adresse, le code postal et la ville du formulaire. Rien n'est enregistré avant qu'il n'enregistre lui-même la fiche.
- Le bâtiment, la résidence ou l'entrée connus de La Poste sont proposés et repris dans l'adresse. Les autres lignes saisies, comme l'étage, sont conservées et le nom n'est jamais modifié.
- Le panneau d'administration est réparti en deux onglets : « Étiquettes », avec les réglages actuels, et « Contrôle d'adresse », pour activer ou non la vérification et enregistrer la clé de l'API La Poste. La vérification est désactivée au départ, et absente sans clé.
- Le README explique comment obtenir la clé, le quota gratuit et les données envoyées à La Poste.

Hors périmètre :

- la vérification depuis une fiche en lecture, en masse ou pendant la saisie ;
- la page d'étiquette libre du menu Outils ;
- l'outre-mer et l'étranger ;
- un refus d'enregistrer une adresse non reconnue.

## Capabilities

### New Capabilities

- `address-verification` : vérification d'une adresse française auprès de La Poste depuis le formulaire d'un tiers ou d'un contact, choix d'une proposition et remplissage du formulaire.

### Modified Capabilities

- `module-settings` : le panneau d'administration est réparti en deux onglets, dont un nouveau pour activer le contrôle d'adresse et enregistrer la clé de l'API La Poste.

## Impact

- **Code** : `class/actions_shippinglabel.class.php`, `admin/setup.php`, `lib/shippinglabel.lib.php` et les deux fichiers de langue ; une page dans `admin/`, un point d'accès dans `ajax/`, une classe et un script nouveaux.
- **Service externe** : `https://api.laposte.fr/controladresse/v2`, appelé par le serveur Dolibarr, qui doit pouvoir sortir en HTTPS. L'offre Freemium est gratuite jusqu'à 2 000 appels par an. L'offre suivante coûte 50 € HT par mois, plus le prix de chaque contrôle.
- **Données personnelles** : la rue, le bâtiment, le code postal et la ville sont transmis à La Poste, sans le nom du tiers ou du contact.
- **Base de données** : deux constantes de plus, aucune table.
- **Prérequis** : un compte sur developer.laposte.fr, à créer par l'administrateur.
