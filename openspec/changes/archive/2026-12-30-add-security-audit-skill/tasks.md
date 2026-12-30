# Tasks

## 1. Références

- [x] 1.1 Écrire `references/dolibarr-24.md` avec les comportements listés à la décision 4 du design. Vérifier que chaque fait cite un fichier et une fonction, retrouvés dans le code de Dolibarr 24.0.3.
- [x] 1.2 Écrire `references/controles.md`, un thème par exigence de contrôle de la spécification. Vérifier que chaque scénario de contrôle correspond à au moins un point de la liste.
- [x] 1.3 Créer `references/risques-acceptes.md`, sans entrée, avec les champs attendus et la règle d'ajout. Vérifier qu'aucun risque n'y est accepté d'avance.

## 2. Skill

- [x] 2.1 Écrire `SKILL.md` : déclenchement, périmètre, lecture seule, déroulé, niveaux de preuve et format du rapport. Vérifier que `dolibarr-security-audit` apparaît dans la liste des skills d'une nouvelle session et que les liens vers les références sont valides.
- [x] 2.2 Ajouter au README une section sur l'audit : lancement, portée et limites. Vérifier que la commande indiquée lance le skill.
- [x] 2.3 Vérifier avec `git archive`, sur un commit contenant le skill, que `.claude` reste absent de l'archive du module.

## 3. Validation sur des failles connues

- [x] 3.1 Préparer hors du dépôt une copie du module avec une faille par cas : droit retiré, restriction au commercial retirée, utilisateur externe admis, action de réglage sans jeton, écriture dans le dossier du module, nom de fichier non filtré, affichage non échappé, adresse écrite dans un journal. Vérifier que la liste des failles n'est pas dans la copie.
- [x] 3.2 Faire auditer la copie par un agent neuf, sans lui parler des failles. Vérifier que toutes sont trouvées avec le bon fichier ; sinon, corriger le skill et recommencer avec un nouvel agent.
- [x] 3.3 Auditer le module intact. Vérifier que chaque constat résiste à une relecture du code, que le contact de livraison lu depuis une expédition est traité, que les écritures de modèles ne donnent aucun constat, et que `git status` est inchangé.
- [x] 3.4 Auditer un seul fichier, puis une cible inexistante. Vérifier que le rapport annonce son périmètre dans le premier cas et que l'audit s'arrête dans le second.
- [x] 3.5 Présenter au mainteneur les constats du module intact. Vérifier que chacun a une décision : à corriger dans un autre changement, accepté dans le registre, ou écarté.
