# Tasks

## 1. Lever les risques b-PAC

- [ ] 1.1 Déposer une page de test temporaire sur le serveur Dolibarr en HTTPS et vérifier sur le poste de la QL-700 que l'extension est détectée et qu'une étiquette sort
- [ ] 1.2 Servir le même modèle par un script PHP sans connexion dont l'adresse finit par `.lbx` et vérifier que b-PAC l'ouvre ; en cas d'échec, revoir la décision 6 de `design.md` avant de continuer
- [ ] 1.3 Créer dans P-touch Editor les modèles DK-11208 et DK-22205 avec les champs `destinataire` et `reference`, et vérifier par une impression qu'une adresse de sept lignes tient sans être coupée
- [ ] 1.4 Retirer la page de test du serveur et vérifier que son adresse répond 404

## 2. Socle du module

- [ ] 2.1 Créer le descripteur du module (éditeur Dites Telecom, dépendance Expéditions, Dolibarr 24.0 minimum) et vérifier qu'il s'active et se désactive sans erreur sur un Dolibarr 24.0.3 de test
- [ ] 2.2 Ajouter les fichiers de langue français et anglais et vérifier par un test que les deux contiennent les mêmes clés
- [ ] 2.3 Mettre en place PHPUnit et les tests JavaScript, et vérifier que chaque commande documentée dans le README s'exécute
- [ ] 2.4 Documenter l'installation du module dans le README et vérifier la procédure sur une instance vierge

## 3. Formats d'étiquette

- [ ] 3.1 Créer la table des formats et l'insertion des deux formats livrés, et vérifier qu'une réactivation conserve les modifications
- [ ] 3.2 Développer le contrôle des fichiers `.lbx` et vérifier par des tests les cas valide, champ manquant, fichier non ZIP, XML invalide et fichier trop volumineux
- [ ] 3.3 Développer l'accès aux modèles enregistrés et vérifier par des tests qu'un identifiant inconnu ou un chemin détourné répond 404
- [ ] 3.4 Développer l'ajout, la modification et la suppression des formats, et vérifier que le format par défaut ne peut pas être supprimé
- [ ] 3.5 Documenter la création d'un modèle dans P-touch Editor et vérifier la procédure en ajoutant un troisième format

## 4. Contenu de l'étiquette

- [ ] 4.1 Développer la composition du destinataire et vérifier par des tests chaque scénario de `shipping-label-content` sur le choix de l'adresse, le pays et les données exclues
- [ ] 4.2 Développer le point d'accès JSON et vérifier par des tests le refus pour un utilisateur sans droit, un utilisateur externe, une autre entité, un brouillon et une adresse incomplète
- [ ] 4.3 Comparer l'étiquette et le bordereau sur trois expéditions de test (contact de livraison, tiers seul, contact d'une autre société) et vérifier que nom et adresse concordent

## 5. Impression

- [ ] 5.1 Développer le client b-PAC et vérifier avec une extension simulée l'ordre des appels, le délai de 15 secondes et chaque cause d'échec de `label-printing`
- [ ] 5.2 Ajouter le bouton sur la fiche expédition et vérifier sa présence ou son absence pour chacun des cinq statuts
- [ ] 5.3 Relier le bouton aux données et au client, et vérifier avec l'extension simulée la confirmation, le blocage du double clic et la réactivation du bouton après un échec
- [ ] 5.4 Ajouter le choix de l'imprimante du poste et vérifier qu'il prime sur le réglage général puis s'efface
- [ ] 5.5 Documenter la préparation d'un poste et les messages d'erreur, et vérifier que chaque message de l'interface y figure

## 6. Réglages

- [ ] 6.1 Développer la page de réglages généraux et vérifier les valeurs initiales, le refus hors de l'intervalle de 1 à 10 et le refus d'un non-administrateur
- [ ] 6.2 Ajouter la vérification du poste et l'impression de test par format, et vérifier avec l'extension simulée que la vérification n'appelle jamais `StartPrint`

## 7. Validation d'ensemble

- [ ] 7.1 Sur le poste de la QL-700, imprimer trois expéditions réelles en DK-11208 et vérifier adresse, accents, coupe et absence de changement de statut
- [ ] 7.2 Changer le rouleau et le format par défaut pour DK-22205, puis vérifier qu'une étiquette de 62 × 29 mm sort correctement
- [ ] 7.3 Débrancher l'imprimante puis désactiver l'extension, et vérifier que chaque message d'échec est le bon
