# Proposal

## Why

Les modèles livrés impriment l'adresse en Arial, jusqu'à 14 points. Le [Guide pratique courrier de La Poste](https://www.laposte.fr/entreprise-collectivites/sites/default/files/tools-services/Guide_Courrier_2025_0.pdf) (janvier 2025, page 21) ne cite pas Arial parmi les polices reconnues et indique une taille de 9 à 12 points pour la plupart d'entre elles. Sa liste est dite non exhaustive, mais il rend ces polices obligatoires pour le tarif format mécanisable.

## What Changes

- DK-11208 et DK-22205 impriment l'adresse en Verdana, police citée par La Poste et fournie avec Windows.
- La taille maximale de l'adresse passe de 14 à 12 points. Les adresses courtes sont donc un peu plus petites : environ 3,1 mm de haut au lieu de 3,6 mm. Les adresses aux limites de La Poste gardent au moins la même hauteur.
- Le README indique qu'un modèle livré déjà modifié par un administrateur reste en Arial jusqu'à « Rétablir le modèle d'origine », et conseille Verdana pour créer un modèle.

Hors périmètre :

- le numéro d'expédition, qui reste en Arial gras : il ne fait pas partie de l'adresse ;
- les modèles déposés par un administrateur, dont la police n'est ni contrôlée ni modifiée ;
- les dimensions des étiquettes, la position des champs et le contenu de l'adresse.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `label-templates` : la police, la taille maximale et l'espace entre les lignes de l'adresse sont fixés pour les modèles livrés. Les hauteurs minimales déjà exigées ne changent pas.

## Impact

- `dev/build_templates.py`, `templates/DK-11208.lbx` et `templates/DK-22205.lbx`, régénérés.
- `test/phpunit/LbxFileTest.php`, `README.md` et `README-fr.md`.
- Aucun changement de code PHP ou JavaScript, de base de données ou de réglage, et rien à installer sur les postes d'impression.
