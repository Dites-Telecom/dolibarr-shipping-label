# Design

## Context

Motivation et périmètre : voir `proposal.md`.

`ShippingLabelContent` compose les noms à deux endroits, `build()` pour une expédition et `buildForRecord()` pour un tiers ou un contact : d'abord `pdfBuildThirdpartyName()`, comme le bordereau, puis le nom complet du contact. Aucun des deux ne lit le type du tiers.

`ShippingLabelAddress::fromRecord()`, qui préremplit la page « Imprimer des étiquettes », reconnaît déjà un particulier à son code de type, `typent_code`, qui commence par `TE_PRIVATE`.

## Goals / Non-Goals

**Goals:**

- Une seule définition du particulier dans le module, et une seule règle de composition des noms.

**Non-Goals:**

- Comparer les noms du tiers et du contact, ou deviner le type d'un tiers qui n'en a pas.
- Modifier le bordereau de Dolibarr.

## Decisions

### 1. Se fier au type enregistré sur la fiche

Un tiers est un particulier si son `typent_code` commence par `TE_PRIVATE`. Le test quitte `ShippingLabelAddress` pour une méthode de `ShippingLabelContent`, utilisée par les deux classes.

*Alternatives écartées* :

- `Societe::isACompany()` : sans numéro de TVA ni identifiant professionnel, elle considère par défaut un tiers sans type comme un particulier. Le nom de sociétés dont la fiche est incomplète disparaîtrait. À l'inverse, un particulier avec un numéro de TVA garderait le doublon.
- Comparer les noms : `MARTIN` et `Monsieur Paul Martin` se ressemblent, mais la règle serait imprévisible avec un nom d'usage, un accent ou une société qui porte le nom de son gérant.

### 2. Le type examiné est celui du tiers dont le nom serait imprimé

Une méthode commune reçoit ce tiers et le contact, et renvoie les lignes de nom. Pour une expédition, le tiers est choisi comme aujourd'hui, réglage `MAIN_USE_COMPANY_NAME_OF_CONTACT` compris : c'est celui de l'expédition ou celui du contact. Un particulier livré à son travail garde donc le nom de la société de son contact.

Le nom du tiers n'est omis que si le contact a lui-même un nom, pour ne jamais imprimer une étiquette sans destinataire.

### 3. Le contact l'emporte, même si son nom est différent

Pour un particulier livré chez une autre personne, seul le contact est imprimé, comme dans la page « Imprimer des étiquettes » : c'est lui qui reçoit le colis.

*Alternative écartée* : garder les deux noms s'ils diffèrent, ce qui demanderait la comparaison écartée plus haut.

## Risks / Trade-offs

- [L'étiquette d'expédition n'a plus les mêmes noms que le bordereau] → Voulu, pour les particuliers seulement ; le README le signale.
- [Un tiers particulier sans type garde le doublon] → Le README indique de renseigner le type sur la fiche.
- [Une société enregistrée par erreur comme particulier perd son nom sur l'étiquette de ses contacts] → Visible dans l'aperçu ; corriger le type sur la fiche.
- [Un contact dont le nom ne figure pas sur la boîte aux lettres] → L'utilisateur peut imprimer depuis la fiche du tiers ou corriger dans la page « Imprimer des étiquettes ».
