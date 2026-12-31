# Tasks

## 1. Modèle DK-11208

- [x] 1.1 Ajouter à `test/phpunit/LbxFileTest.php` un test qui vérifie, dans les deux modèles livrés, que `destinataire` a un cadre fixe, réduit son texte et ne revient pas à la ligne ; vérifier qu'il échoue pour DK-11208 et réussit pour DK-22205
- [x] 1.2 Retirer l'option `wrap` des modèles dans `dev/build_templates.py`, mettre à jour ses commentaires et régénérer les modèles ; vérifier que le test 1.1 réussit et que `git status` signale `DK-11208.lbx` comme modifié, mais pas `DK-22205.lbx`
- [x] 1.3 Compléter `README.md` et `README-fr.md` : un DK-11208 déjà modifié coupe encore les lignes longues tant que l'original n'est pas rétabli ; vérifier que les deux textes disent la même chose

## 2. Validation d'ensemble

- [x] 2.1 Exporter en image avec b-PAC, sans imprimer, le modèle livré rempli avec chaque adresse des scénarios de `specs/label-templates/spec.md` et avec une adresse de sept lignes ; vérifier que chaque ligne est entière, que les hauteurs minimales sont respectées et que rien ne touche le numéro d'expédition
- [x] 2.2 Lancer toutes les commandes de test documentées dans le README et vérifier qu'elles réussissent
- [x] 2.3 Valider le rendu de l'adresse du premier scénario sur l'image produite par b-PAC, considérée comme conforme à l'étiquette imprimée (décision 3 de `design.md`) ; vérifier que la voie tient sur une ligne et que rien n'est coupé
