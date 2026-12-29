# Tasks

## 1. Lever les risques b-PAC

- [ ] 1.1 Lire le contrat du SDK Brother b-PAC et consigner dans la décision 2 de `design.md` s'il autorise la redistribution de `bpac.js` dans un module public ; en cas d'interdiction ou de doute, appliquer le repli de cette décision et adapter les tâches 1.2, 5.1 et 5.2 avant de continuer
- [ ] 1.2 Déposer une page de test temporaire utilisant `bpac-js` 3.0.0 sur le serveur Dolibarr en HTTPS et vérifier sur le poste de la QL-700 que l'extension est détectée et qu'une étiquette sort
- [ ] 1.3 Servir le même modèle par un script PHP sans connexion dont l'adresse finit par `.lbx` et vérifier que b-PAC l'ouvre ; en cas d'échec, revoir la décision 6 de `design.md` avant de continuer
- [ ] 1.4 Créer dans P-touch Editor le modèle par défaut DK-22205 (continu 62 mm) et le modèle DK-11208, avec les champs `destinataire` et `reference`, et vérifier par une impression qu'une adresse de sept lignes tient sans être coupée, et que le support lu par `GetMediaName` figure dans la liste de la QL-700
- [ ] 1.5 Retirer la page de test du serveur et vérifier que son adresse répond 404

## 2. Socle du module

- [ ] 2.1 Créer le descripteur du module (éditeur Dites Telecom, dépendance Expéditions, Dolibarr 24.0 minimum) et vérifier qu'il s'active et se désactive sans erreur sur un Dolibarr 24.0.3 de test
- [ ] 2.2 Ajouter les fichiers de langue français et anglais et vérifier par un test que les deux contiennent les mêmes clés
- [ ] 2.3 Mettre en place PHPUnit et les tests JavaScript, et vérifier que chaque commande documentée dans le README s'exécute
- [ ] 2.4 Documenter l'installation du module dans le README et vérifier la procédure sur une instance vierge

## 3. Modèles d'étiquette

- [ ] 3.1 Ajouter les deux modèles livrés et leur activation initiale, et vérifier que DK-22205 est seul actif et par défaut, puis qu'une réactivation conserve les changements
- [ ] 3.2 Développer la lecture et le contrôle des fichiers `.lbx` et vérifier par des tests les cas valide, dimensions lues, champ manquant, nom trop long, fichier non ZIP, XML invalide et fichier trop volumineux
- [ ] 3.3 Développer la gestion des modèles sur `llx_document_model` (activation, défaut, dépôt, remplacement, suppression) et vérifier par des tests chaque refus prévu par `label-templates`
- [ ] 3.4 Développer la modification d'un modèle livré et le retour à l'original, et vérifier par des tests que la version modifiée est servie, qu'un fichier invalide ne la remplace pas et qu'une mise à jour du module la conserve
- [ ] 3.5 Vérifier par un test que les modèles d'étiquette n'apparaissent pas dans la liste des modèles de bordereau
- [ ] 3.6 Développer l'accès aux fichiers des modèles et vérifier par des tests qu'un nom inconnu, un chemin détourné ou une autre entité répond 404
- [ ] 3.7 Documenter la création d'un modèle et la modification du modèle par défaut dans P-touch Editor, et vérifier les deux procédures sur une instance de test

## 4. Contenu de l'étiquette

- [ ] 4.1 Développer la composition du destinataire et vérifier par des tests chaque scénario de `shipping-label-content` sur le choix de l'adresse, le pays et les données exclues
- [ ] 4.2 Développer le point d'accès JSON et vérifier par des tests le refus pour un utilisateur sans droit, un utilisateur externe, une autre entité, un brouillon, un modèle inactif et une adresse incomplète
- [ ] 4.3 Comparer l'étiquette et le bordereau sur trois expéditions de test (contact de livraison, tiers seul, contact d'une autre société) et vérifier que nom et adresse concordent

## 5. Impression

- [ ] 5.1 Ajouter au module le fichier compilé de `bpac-js` 3.0.0, sa licence MIT et `THIRD_PARTY_NOTICES.md`, et vérifier que le fichier est identique à celui du paquet npm et qu'aucune page ne charge de script externe
- [ ] 5.2 Développer l'adaptateur (contrôle préalable, délai, messages traduits) et vérifier avec une extension simulée chaque cause d'échec de `label-printing`, le délai de 15 secondes et l'absence de l'adresse dans la console
- [ ] 5.3 Ajouter le bouton sur la fiche expédition et vérifier sa présence ou son absence pour chacun des cinq statuts
- [ ] 5.4 Développer la fenêtre d'impression et vérifier avec l'extension simulée les listes, les valeurs présélectionnées, l'étiqueteuse configurée absente, l'annulation et le poste sans b-PAC ; comparer sa présentation à celle de la fenêtre de validation
- [ ] 5.5 Relier « Imprimer » aux données et à l'adaptateur, et vérifier avec l'extension simulée la fermeture après succès, la fenêtre conservée après un échec, le blocage pendant l'impression et l'absence de mémorisation des choix
- [ ] 5.6 Documenter la préparation d'un poste et les messages d'erreur, et vérifier que chaque message de l'interface y figure

## 6. Panneau d'administration

- [ ] 6.1 Créer la page avec ses trois sections et vérifier son ouverture depuis la liste des modules, le refus d'un non-administrateur sur la page et sur chaque action, et le rejet d'une action sans jeton
- [ ] 6.2 Développer la section Imprimante et vérifier avec l'extension simulée la liste détectée, la saisie libre, le nom vide, et l'état en ligne, hors ligne ou absent
- [ ] 6.3 Développer le tableau des modèles et vérifier l'activation, le choix par défaut, le dépôt, le téléchargement, la suppression et le retour à l'original, et comparer sa présentation à celle des modèles de bordereau
- [ ] 6.4 Développer la section Options et vérifier les valeurs initiales et le refus hors de l'intervalle de 1 à 10
- [ ] 6.5 Ajouter l'aperçu, l'impression de test et la vérification du poste, et vérifier avec l'extension simulée que l'aperçu et la vérification n'appellent jamais `StartPrint`
- [ ] 6.6 Vérifier que tous les réglages restent modifiables depuis un navigateur sans l'extension b-PAC
- [ ] 6.7 Documenter le panneau d'administration dans le README et vérifier que chaque réglage y est décrit

## 7. Validation d'ensemble

- [ ] 7.1 Sur le poste de la QL-700, imprimer trois expéditions réelles avec le modèle par défaut DK-22205 et vérifier adresse, accents, coupe et absence de changement de statut
- [ ] 7.2 Télécharger le modèle par défaut, le modifier dans P-touch Editor, le redéposer et vérifier que l'étiquette imprimée reflète la modification, puis rétablir l'original
- [ ] 7.3 Activer DK-11208, changer le rouleau et choisir ce modèle dans la fenêtre d'impression, puis vérifier qu'une étiquette de 38 × 90 mm sort correctement
- [ ] 7.4 Débrancher l'imprimante puis désactiver l'extension, et vérifier que chaque message d'échec est le bon
