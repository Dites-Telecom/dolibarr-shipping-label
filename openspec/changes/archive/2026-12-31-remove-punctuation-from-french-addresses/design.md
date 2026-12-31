# Design

## Context

Motivation et périmètre : voir `proposal.md`.

`ShippingLabelContent::toPostalCapitals()` écrit toute adresse en France. Elle convertit d'abord les apostrophes et tirets typographiques, réunit les sigles (`B.P. 18` devient `BP 18`), puis remplace la ponctuation par des espaces, sauf `'`, `/`, `&` et `-`. Cette exception suivait un exemple de l'aide en ligne de La Poste, « 25 RUE DE L'EGLISE ».

Source : [Guide pratique courrier, janvier 2025](https://www.laposte.fr/entreprise-collectivites/sites/default/files/tools-services/Guide_Courrier_2025_0.pdf).

| Règle | Page | Portée |
|---|---|---|
| Ligne 6 en majuscules non accentuées et sans ponctuation, « le tiret étant un caractère de ponctuation » | 18, 19, 38 | Obligatoire |
| Dès la ligne 3, majuscules non accentuées, chiffres ou espaces, sans virgules, tirets ni caractères spéciaux | 38 | Recommandé |

## Goals / Non-Goals

**Non-Goals:**

- Retirer la ponctuation des noms, imprimés tels qu'ils sont saisis : le guide ne vise que les lignes 3 et suivantes.
- Traiter les symboles qui ne sont pas de la ponctuation, comme `°` ou `+`.
- Changer la police, l'espacement des lettres ou la place du numéro d'expédition, autres écarts relevés avec ce guide.

## Decisions

### 1. Toute l'adresse, et pas seulement la ville

Supprimer l'exception de l'expression régulière suffit : toute la ponctuation devient une espace. Une seule règle pour toutes les lignes est plus simple à expliquer, et suit la recommandation du guide.

*Alternative écartée* : ne traiter que la ligne du code postal, seule obligatoire. L'adresse aurait mêlé deux écritures, `RUE DE L'EGLISE` et `VILLENEUVE D ASCQ`.

### 2. Une espace à la place du signe

`D'ASCQ` devient `D ASCQ`, et non `DASCQ`, qui changerait le mot. Les espaces doubles sont déjà réduites après cette étape. Les sigles restent réunis avant, pour garder `BP 18`.

La conversion des apostrophes et des tirets typographiques devient inutile : ces caractères sont aussi de la ponctuation. Celle des ligatures reste nécessaire.

## Risks / Trade-offs

- [`12/14` devient `12 14`, moins lisible qu'un intervalle] → Écriture demandée par le guide ; l'aperçu la montre avant l'impression.
- [La page « Imprimer des étiquettes » compte les 38 caractères sur la saisie, donc un signe entouré d'espaces compte trois caractères au lieu d'un] → Accepté : l'avertissement est au pire trop prudent et n'empêche pas l'impression.
- [L'étiquette s'éloigne un peu plus de l'adresse du bordereau] → Seule l'écriture change ; les fiches et le bordereau restent intacts.
- [Les tests de la PR nº 14, encore ouverte, attendent l'ancienne écriture] → Partir d'une branche qui la contient, ou de `main` après sa fusion.
