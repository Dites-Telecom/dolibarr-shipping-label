# Tasks

## 1. Police des modèles livrés

- [x] 1.1 Ajouter à `test/phpunit/LbxFileTest.php` un test qui vérifie, dans les deux modèles livrés, que `destinataire` est en Verdana de 12 points, noir, sans gras, italique ni souligné, aux deux endroits où `label.xml` répète la police ; vérifier qu'il échoue pour les deux modèles actuels
- [x] 1.2 Dans `dev/build_templates.py`, donner à `text()` le nom de la police, choisir Verdana et 12 points pour `destinataire`, garder Arial pour `reference`, mettre à jour les commentaires et régénérer les modèles ; vérifier que le test 1.1 réussit et que, dans `label.xml`, seuls la police et la taille de `destinataire` ont changé
- [x] 1.3 Compléter `README.md` et `README-fr.md` : un modèle livré déjà modifié reste en Arial tant que l'original n'est pas rétabli, et un nouveau modèle devrait utiliser Verdana en 12 points au plus, car une police absente du poste est remplacée par Arial sans message ; vérifier que les deux textes disent la même chose

## 2. Validation d'ensemble

- [x] 2.1 Exporter en image avec b-PAC, sans imprimer, les deux modèles livrés remplis avec chaque adresse des scénarios de `specs/label-templates/spec.md` et avec une ligne de 51 caractères ; vérifier que chaque ligne est entière, que les majuscules mesurent au moins 2,3 mm (DK-11208) et 2,5 mm (DK-22205) dans les limites de La Poste, qu'au moins 1 mm sépare les lignes et que rien ne touche le numéro d'expédition
- [x] 2.2 Lancer toutes les commandes de test documentées dans le README et vérifier qu'elles réussissent
