# Tasks

## 1. Écriture de l'adresse

- [x] 1.1 Adapter dans `ContentTest.php`, `AddressTest.php` et `HttpTest.php` les adresses attendues, et ajouter les cas de « Tirets, barres obliques et « & » », dont une ligne qui ne contient qu'un tiret ; vérifier que ces tests échouent avec le code actuel et que les noms attendus, comme `Société Générale d'Équipement`, ne changent pas
- [x] 1.2 Remplacer toute la ponctuation par des espaces dans `toPostalCapitals()`, retirer les conversions devenues inutiles et corriger son commentaire ; vérifier que les tests de 1.1 réussissent, ainsi que ceux des adresses à l'étranger sans modification
- [x] 1.3 Écrire `12 RUE DE L EGLISE` dans l'adresse d'exemple des deux fichiers de langue ; vérifier par une recherche qu'aucun texte affiché ne garde l'ancienne écriture
- [x] 1.4 Corriger la phrase sur les signes conservés dans `README.md` et `README-fr.md`, avec un exemple et un lien vers le guide de La Poste ; vérifier que les deux textes disent la même chose

## 2. Validation d'ensemble

- [x] 2.1 Lancer toutes les commandes de test documentées dans le README et vérifier qu'elles réussissent
