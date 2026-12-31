# Proposal

## Why

Le modèle DK-11208 coupe en deux une ligne d'adresse trop large au lieu de réduire le texte : `12 AVENUE DU PRESIDENT ROOSEVELT` y occupe deux lignes, alors que ses 32 caractères respectent la limite de 38 de La Poste. Or La Poste attend le numéro et le nom de la voie sur une même ligne.

## What Changes

- DK-11208 imprime chaque ligne de l'adresse sur une seule ligne et réduit le texte lorsqu'une ligne est trop large, comme DK-22205.
- En contrepartie, une adresse dont une ligne est longue est imprimée en caractères un peu plus petits. Les autres adresses ne changent pas.
- Le README signale qu'un DK-11208 déjà modifié par un administrateur garde l'ancien comportement jusqu'à « Rétablir le modèle d'origine ».

Hors périmètre :

- l'ordre des lignes : le bâtiment reste à l'endroit où il est saisi dans l'adresse Dolibarr ;
- DK-22205, qui ne coupe déjà plus les lignes, et les modèles déposés par un administrateur ;
- les dimensions de l'étiquette et le numéro d'expédition.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `label-templates` : les modèles livrés gardent chaque ligne d'adresse entière, et une taille minimale de texte est fixée pour DK-11208.

`shipping-label-content` ne change pas : l'adresse reste complète, sans texte coupé ni superposé au numéro d'expédition.

## Impact

- `dev/build_templates.py` et `templates/DK-11208.lbx`, régénéré.
- `test/phpunit/LbxFileTest.php`, `README.md` et `README-fr.md`.
- Aucun changement de code PHP ou JavaScript, de base de données ou de réglage.
