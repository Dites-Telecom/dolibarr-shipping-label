# Tasks

## 1. Lever le risque b-PAC

- [x] 1.1 Dans un navigateur équipé de l'extension, lire le rouleau de la QL-700 et de la QL-720NW par `SetPrinter`, `GetPrinter` et `GetMediaId`, sans modèle ouvert et sans imprimer ; relever la réponse et sa durée dans quatre cas : rouleau en place, rouleau changé, étiqueteuse éteinte, étiqueteuse sans rouleau ; consigner les résultats dans `design.md` et vérifier que le premier cas donne 272 et 259, ou les numéros des rouleaux alors en place ; résultat : 272 et 259, puis 258 après changement de rouleau et 0 sans rouleau ou éteinte ; une étiqueteuse réseau éteinte est annoncée en ligne et répond en 4 secondes
- [x] 1.2 Créer avec b-PAC un modèle au format `62mm x 2`, vérifier le numéro inscrit dans son fichier et l'imprimer sur un ruban continu de 62 mm ; consigner dans `design.md` si le rouleau est bien le même, et retirer ces formats de la table prévue dans le cas contraire

## 2. Rouleau attendu par les modèles

- [x] 2.1 Ajouter la table des formats QL et la lecture du format dans `LbxFile`, avec les noms de rouleaux en français et en anglais ; vérifier par des tests PHPUnit les deux modèles livrés, un ruban, une étiquette prédécoupée, un rond, un format en plusieurs bandes et un format inconnu
- [x] 2.2 Afficher le rouleau attendu et la taille de l'étiquette dans la liste du panneau, et mettre à jour le tableau des modèles du README ; vérifier par un test HTTP les deux modèles livrés et un modèle remplacé par une version d'un autre rouleau

## 3. Option et modèles par défaut par rouleau

- [x] 3.1 Ajouter à `ShippingLabelTemplates` la lecture et l'enregistrement des modèles par défaut par rouleau, ainsi que la protection contre la désactivation et la suppression, avec le message en français et en anglais et son explication dans le README ; vérifier par des tests PHPUnit chaque scénario de « Modèle par défaut par rouleau » et de « Protection du modèle par défaut d'un rouleau »
- [x] 3.2 Ajouter au panneau l'interrupteur et une ligne par rouleau, avec leurs textes en français et en anglais, et décrire l'option dans le README ; vérifier par des tests HTTP chaque scénario de « Option de choix du modèle selon le rouleau », le refus d'un non-administrateur et celui d'une demande sans jeton

## 4. Lecture du rouleau et règles de choix

- [x] 4.1 Créer `js/rolls.js` avec la compatibilité à quatre états et le choix du modèle, et vérifier par des tests Node.js chaque ligne du tableau de la décision 2 et chaque scénario de « Présélection selon le rouleau chargé », option active et inactive
- [x] 4.2 Ajouter la lecture du rouleau au client b-PAC et à l'extension simulée ; vérifier par des tests Node.js un rouleau lu, une étiqueteuse hors ligne ou absente, un numéro nul, une réponse négative et l'absence de réponse
- [x] 4.3 Refuser dans le client b-PAC une impression dont le rouleau ne correspond pas, avec le message en français et en anglais et son explication dans le README ; vérifier par des tests Node.js que `StartPrint` n'est jamais appelé en cas de discordance, qu'elle ne l'est pas non plus sans rouleau, qu'un état indéterminé laisse imprimer et que l'erreur ne contient pas l'adresse

## 5. Fenêtre et page d'impression

- [x] 5.1 Transmettre aux scripts les rouleaux, l'option et les modèles par défaut, puis afficher le rouleau attendu dans la liste des modèles et le rouleau chargé sous l'étiqueteuse, avec l'icône de relecture ; vérifier par un test HTTP la configuration transmise à la fenêtre et à la page, et dans un navigateur avec l'extension simulée chaque scénario de « Rouleau chargé » et de « Rouleau attendu dans la liste des modèles »
- [x] 5.2 Appliquer la présélection et sa réévaluation, et désactiver « Imprimer » en cas de discordance, avec les messages en français et en anglais et leur explication dans le README ; vérifier dans un navigateur, avec l'extension simulée, chaque scénario de « Présélection selon le rouleau chargé », de « Réévaluation du modèle présélectionné » et de « Impression refusée avec un autre rouleau », ainsi que deux changements d'étiqueteuse rapprochés
- [x] 5.3 Mettre en commun le dessin de l'aperçu avec le panneau, puis ajouter la section pliable à la fenêtre et la décrire dans le README ; vérifier dans un navigateur, avec l'extension simulée, chaque scénario de « Aperçu avant impression », l'usage au clavier et une fenêtre de faible hauteur
- [x] 5.4 Ajouter l'aperçu à la page d'adresse libre et vérifier dans un navigateur, avec l'extension simulée, chaque scénario de « Aperçu de l'adresse libre » et de « Impression depuis la page », ainsi que l'absence de l'adresse dans les URL demandées

## 6. Panneau : test et vérification du poste

- [x] 6.1 Faire porter la vérification du poste sur le modèle qui serait présélectionné et afficher son nom, puis vérifier dans un navigateur, avec l'extension simulée, chaque scénario de « Vérification du poste » et de « Impression de test », option active et inactive ; mettre à jour la section du README sur la préparation d'un poste

## 7. Validation d'ensemble

- [x] 7.1 Vérifier la mise à jour depuis la version précédente, sans réactivation et sans changer la version à la main, que seul le workflow « Release » modifie : option inactive, réglages et modèles conservés
- [x] 7.2 Lancer toutes les commandes de test documentées dans le README et vérifier qu'elles réussissent
- [x] 7.3 Avec la QL-700 chargée en 38 × 90 mm, la QL-720NW en 62 mm et l'option active, vérifier depuis une expédition, un contact et la page d'adresse libre que le modèle suit l'étiqueteuse choisie, que l'aperçu correspond à l'étiquette imprimée et que l'impression est refusée après un changement de rouleau
