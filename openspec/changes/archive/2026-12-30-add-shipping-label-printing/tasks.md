# Tasks

## 1. Lever les risques b-PAC

- [x] 1.1 Lire le contrat du SDK Brother b-PAC et consigner dans `design.md` s'il autorise la redistribution de `bpac.js` dans un module public ; résultat : conditions incompatibles avec Apache 2.0, repli appliqué (décision 2)
- [x] 1.2 Vérifier sur le poste de la QL-700, avec le serveur Dolibarr en HTTPS, que l'extension est détectée et qu'une étiquette sort ; résultat : vérifié directement avec le module 1.0.1, sans passer par la page de test temporaire
- [x] 1.3 Servir le même modèle par un script PHP sans connexion dont l'adresse finit par `.lbx` et vérifier que b-PAC l'ouvre ; en cas d'échec, revoir la décision 6 de `design.md` avant de continuer
- [x] 1.4 Imprimer sur la QL-700 le DK-22205 en paysage de 100 × 62 mm produit par la tâche 3.8, avant toute mise en service ; vérifier le sens de lecture, la coupe à 100 mm, qu'une adresse de sept lignes tient, qu'une ligne de 38 majuscules reste sur une seule ligne avec des lettres d'au moins 2,5 mm, et que le support lu par `GetMediaName` figure dans la liste de la QL-700 ; résultat : conforme, imprimé sur une QL-720NW et non sur la QL-700, essai accepté ; lettres d'environ 3,1 mm sur l'image rendue par b-PAC ; le support du modèle figure dans la liste des deux étiqueteuses
- [x] 1.5 S'assurer qu'aucune page de test ne reste sur le serveur ; résultat : sans objet, elle n'y a jamais été déposée

## 2. Socle du module

- [x] 2.1 Créer le descripteur du module (éditeur Dites Telecom, dépendance Expéditions, Dolibarr 24.0 minimum) et vérifier qu'il s'active et se désactive sans erreur sur un Dolibarr 24.0.3 de test
- [x] 2.2 Ajouter les fichiers de langue français et anglais et vérifier par un test que les deux contiennent les mêmes clés
- [x] 2.3 Mettre en place PHPUnit et les tests JavaScript, et vérifier que chaque commande documentée dans le README s'exécute
- [x] 2.4 Documenter l'installation du module dans le README et vérifier la procédure sur une instance vierge

## 3. Modèles d'étiquette

- [x] 3.1 Ajouter les deux modèles livrés et leur activation initiale, et vérifier que DK-22205 est seul actif et par défaut, puis qu'une réactivation conserve les changements
- [x] 3.2 Développer la lecture et le contrôle des fichiers `.lbx` et vérifier par des tests les cas valide, dimensions lues, champ manquant, nom trop long, fichier non ZIP, XML invalide et fichier trop volumineux
- [x] 3.3 Développer la gestion des modèles sur `llx_document_model` (activation, défaut, dépôt, remplacement, suppression) et vérifier par des tests chaque refus prévu par `label-templates`
- [x] 3.4 Développer la modification d'un modèle livré et le retour à l'original, et vérifier par des tests que la version modifiée est servie, qu'un fichier invalide ne la remplace pas et qu'une mise à jour du module la conserve
- [x] 3.5 Vérifier par un test que les modèles d'étiquette n'apparaissent pas dans la liste des modèles de bordereau
- [x] 3.6 Développer l'accès aux fichiers des modèles et vérifier par des tests qu'un nom inconnu, un chemin détourné ou une autre entité répond 404
- [x] 3.7 Documenter la création d'un modèle et la modification du modèle par défaut dans P-touch Editor, et vérifier les deux procédures sur une instance de test ; résultat : les deux procédures suivies dans P-touch Editor 5.4 ; un premier modèle en « Taille libre » coupait les lignes longues, le README précise donc le réglage, et le modèle refait affiche en entier sept lignes, dont une de 38 caractères
- [x] 3.8 Livrer DK-22205 en 100 × 62 mm avec des réglages contrôlés sur l'image rendue par b-PAC, adapter les tests qui attendent « 62 × 29 mm », et mettre à jour le README (format, modèle déjà modifié) ; vérifier que le panneau affiche « 100 × 62 mm »

## 4. Contenu de l'étiquette

- [x] 4.1 Développer la composition du destinataire et vérifier par des tests chaque scénario de `shipping-label-content` sur le choix de l'adresse, le pays et les données exclues
- [x] 4.2 Développer le point d'accès JSON et vérifier par des tests le refus pour un utilisateur sans droit, un utilisateur externe, une autre entité, un brouillon, un modèle inactif et une adresse incomplète
- [x] 4.3 Après la tâche 4.4, comparer l'étiquette et le bordereau sur trois expéditions de test (contact de livraison, tiers seul, contact d'une autre société) et vérifier que les noms sont identiques et que l'adresse est la même, à son écriture postale près
- [x] 4.4 Développer l'écriture postale de l'adresse et vérifier par des tests chaque scénario des exigences « Écriture de l'adresse en France », « Écriture de l'adresse à l'étranger » et « Données d'origine conservées », ainsi qu'une destination outre-mer et une ligne de plus de 38 caractères non tronquée

## 5. Impression

- [x] 5.1 Vérifier par un test qu'aucun fichier du module ne provient du SDK Brother et qu'aucune page ne charge de script externe
- [x] 5.2 Développer le client b-PAC (contrôle préalable, délai, messages traduits) et vérifier avec une extension simulée chaque cause d'échec de `label-printing`, le délai de 15 secondes et l'absence de l'adresse dans la console
- [x] 5.3 Ajouter le bouton sur la fiche expédition et vérifier sa présence ou son absence pour chacun des cinq statuts
- [x] 5.4 Développer la fenêtre d'impression et vérifier avec l'extension simulée les listes, les valeurs présélectionnées, l'étiqueteuse configurée absente, l'annulation et le poste sans b-PAC ; comparer sa présentation à celle de la fenêtre de validation
- [x] 5.5 Relier « Imprimer » aux données et au client b-PAC, et vérifier avec l'extension simulée la fermeture après succès, la fenêtre conservée après un échec, le blocage pendant l'impression et l'absence de mémorisation des choix
- [x] 5.6 Documenter la préparation d'un poste et les messages d'erreur, et vérifier que chaque message de l'interface y figure

## 6. Panneau d'administration

- [x] 6.1 Créer la page avec ses trois sections et vérifier son ouverture depuis la liste des modules, le refus d'un non-administrateur sur la page et sur chaque action, et le rejet d'une action sans jeton
- [x] 6.2 Développer la section Imprimante et vérifier avec l'extension simulée la liste détectée, la saisie libre, le nom vide, et l'état en ligne, hors ligne ou absent
- [x] 6.3 Développer le tableau des modèles et vérifier l'activation, le choix par défaut, le dépôt, le téléchargement, la suppression et le retour à l'original, et comparer sa présentation à celle des modèles de bordereau
- [x] 6.4 Développer la section Options et vérifier les valeurs initiales et le refus hors de l'intervalle de 1 à 10
- [x] 6.5 Ajouter l'aperçu, l'impression de test et la vérification du poste, et vérifier avec l'extension simulée que l'aperçu et la vérification n'appellent jamais `StartPrint`
- [x] 6.6 Vérifier que tous les réglages restent modifiables depuis un navigateur sans l'extension b-PAC
- [x] 6.7 Documenter le panneau d'administration dans le README et vérifier que chaque réglage y est décrit

## 7. Validation d'ensemble

- [x] 7.1 Sur le poste de la QL-700, imprimer trois expéditions réelles avec le modèle par défaut DK-22205 et vérifier adresse en majuscules, accents conservés dans les noms, coupe et absence de changement de statut ; résultat : conforme pour trois expéditions, imprimées sur une QL-720NW depuis ce poste, statuts inchangés
- [x] 7.2 Télécharger le modèle par défaut, le modifier dans P-touch Editor, le redéposer et vérifier que l'étiquette imprimée reflète la modification, puis rétablir l'original ; résultat : conforme sur une QL-720NW, texte en gras imprimé, puis fichier servi identique à l'original
- [x] 7.3 Activer DK-11208, changer le rouleau et choisir ce modèle dans la fenêtre d'impression, puis vérifier qu'une étiquette de 38 × 90 mm sort correctement ; résultat : conforme sur la QL-700 chargée en 38 × 90 mm, DK-22205 étant imprimé sur une QL-720NW
- [x] 7.4 Débrancher l'imprimante puis désactiver l'extension, et vérifier que chaque message d'échec est le bon ; résultat : QL-700 débranchée, message « hors ligne », fenêtre conservée et aucun travail en file ; extension absente de Chrome, message « n'est pas détectée » dans le panneau
