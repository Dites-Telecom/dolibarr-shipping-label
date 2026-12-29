# Étiquettes d'expédition pour Dolibarr

Module Dolibarr édité par **Dites Telecom**. Il imprime une étiquette d'expédition sur une imprimante Brother QL-700 branchée en USB au poste de l'utilisateur, depuis la fiche expédition.

> **État : en conception.** Le module n'est pas encore développé. Les spécifications se trouvent dans [`openspec/changes/add-shipping-label-printing`](openspec/changes/add-shipping-label-printing).

## Fonctionnement prévu

L'impression part du navigateur, pas du serveur : elle fonctionne donc même si l'imprimante n'est pas accessible depuis le serveur Dolibarr.

1. L'utilisateur choisit l'étiqueteuse et le modèle dans une fenêtre, puis clique sur « Imprimer ».
2. Dolibarr fournit l'adresse du destinataire et le numéro d'expédition.
3. La page les transmet à l'extension de navigateur Brother b-PAC.
4. b-PAC remplit un modèle d'étiquette `.lbx` et l'imprime.

L'imprimante et les modèles d'étiquette se règlent dans le panneau d'administration du module. Le modèle par défaut, livré avec le module, correspond à un rouleau continu de 62 mm (DK-22205). Il peut être téléchargé, modifié dans P-touch Editor et redéposé.

## Prérequis

| Où | Quoi |
|---|---|
| Serveur | Dolibarr 24.0 ou supérieur, en HTTPS |
| Poste d'impression | Windows, pilote de la QL-700, [composant client b-PAC 32 bits](https://support.brother.com/g/s/es/dev/en/bpac/download/index.html) |
| Navigateur | Extension Brother b-PAC (Edge, Chrome ou Firefox) |

## Spécifications

Le projet utilise [OpenSpec](https://github.com/Fission-AI/OpenSpec) :

```shell
openspec show add-shipping-label-printing
openspec validate add-shipping-label-printing --strict
```

## Licence

Copyright 2026 Dites Telecom.

Distribué sous [licence Apache 2.0](LICENSE). Brother, b-PAC et P-touch sont des marques de Brother Industries, Ltd. Ce projet n'est pas affilié à Brother.
