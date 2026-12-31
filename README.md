# Shipping labels for Dolibarr

**English** | [Français](README-fr.md)

Dolibarr module published by **Dites Telecom**. It prints shipping and address labels on a Brother QL-700 label printer connected by USB to the user's computer: from a shipment, a third party, a contact, or with any address.

> **Status: validated on real label printers.** The module is tested on Dolibarr 24.0.4 with a simulated b-PAC extension. It was also tried on Dolibarr 24.0.0 with b-PAC 3.4: `DK-22205` printed on a QL-720NW, `DK-11208` on a QL-700.

## How it works

Printing starts from the browser, not from the server, so it works even if the Dolibarr server cannot reach the label printer.

1. On a validated, in progress or closed shipment, the user clicks "Print label".
2. They choose the label printer, the template and the number of copies in a dialog, then click "Print". "Label preview" shows the result first, without printing.
3. Dolibarr provides the name and address of the recipient, and the shipment number. If the third party is an individual and the shipment has a delivery contact, only the contact is printed, while the shipping note holds both names.
4. The page passes them to the Brother b-PAC browser extension, which fills in a `.lbx` label template and prints it.

### Loaded roll

The label printer cannot print a template made for another roll than its own. The dialog therefore reads its roll when it opens and each time the label printer changes, then shows it.

- Templates made for another roll are greyed out, and "Print" is disabled if the chosen template is one of them.
- If no roll is found, printing is disabled too. Turn the label printer on or load a roll, then click the icon next to the roll to read it again. With a network label printer that is off, reading takes about 4 seconds.
- A roll that the module does not know, such as the two-colour tape of the QL-800 series, blocks nothing.

### Print the address of a third party or a contact

On a computer, a printer icon precedes the address in three places: the card of a third party, the card of a contact, and each line of the contact list of a third party ("Address" column). It opens the same dialog as the shipment.

- The label holds the name and address saved on the record, without a reference. For a contact, the name of its third party is printed above, unless the type of this third party is "Individual": set this type on its card to avoid printing the name twice. To correct the address before printing, use the page below.
- The icon only appears if the record has a street or a town.
- The user must be internal and able to read the record: permission to read third parties for a third party, permission to read contacts for a contact. A user limited to their own third parties can only print those. The permission to read shipments is not needed.

### Print any address

**Tools > Print labels** opens a form available to all internal users. The module does not save the address typed in and writes it to no log. However, the suggestions of Dolibarr send the postal code or the town in a URL while typing: the web server may keep a trace of it in its access log.

| Individual | Company |
|---|---|
| Title, first name, last name | Company name |
| Apartment, floor | Recipient or department |
| Building, residence | Building, residence |
| Number and street | Number and street |
| Locality, PO box | Locality, PO box |
| Postal code, town | Postal code, town |
| Country | Country |

- **Required fields:** the last name or company name, the street (or the locality or PO box), the town, and the postal code in France and its overseas territories.
- **State or province:** only asked for countries whose addresses include it, such as the United States or Italy.
- **Start from a third party:** choosing a third party, then one of its contacts, fills in the form. Everything can still be changed, and the record is not modified. A new choice replaces everything typed in. Only the third parties and contacts that the user can read are offered.
- **Lines of the address taken over:** the first line starting with a number becomes the street, except "2e étage" and other ordinals; if there is none, it is the last line. Check how the lines were split before printing.
- **Length:** a warning reports lines longer than 38 characters, without preventing printing.

### Check an address with La Poste

In the forms that create or modify a third party or a contact, the link "Check the address" is under the Address field. It appears if the chosen country is France and if an administrator has [enabled the address check](#address-check).

1. The user clicks the link. Dolibarr shows the close addresses known by La Poste, the French postal service, with their building or residence if it is known.
2. They choose an address, which fills in the address, the zip code and the town, in capitals and without accents as La Poste writes them.
3. They read the address again, then save the record as usual. Nothing is saved before that.

- **Lines kept:** the floor and the other lines that La Poste does not know stay in place. "Bât. A" is replaced if La Poste writes the same building more fully. A different building is kept: remove the wrong one.
- **Name:** it is never changed.
- **CEDEX:** the CEDEX code and town replace the zip code and the town.
- **Choice:** the first address is not always the right one, check the number above all. La Poste is not good at correcting mistakes in the name of the street or of the town.
- **Overseas territories and other countries:** the check is not offered.

## Requirements

| Where | What |
|---|---|
| Server | Dolibarr 24.0 or later, over HTTPS, with PHP 8.1 or later and its `zip` and `dom` extensions |
| Printing computer | Windows, QL-700 driver, [32-bit b-PAC client component](https://support.brother.com/g/s/es/dev/en/bpac/download/index.html) |
| Browser | Brother b-PAC extension (Edge, Chrome or Firefox) |

## Installation

1. Download `module_shippinglabel-X.Y.Z.zip` from the [latest release](https://github.com/Dites-Telecom/dolibarr-shipping-label/releases/latest). Do not rename it: Dolibarr checks its name.
2. In Dolibarr, open **Setup > Modules/Applications**, then the "Deploy/install external app/module" tab, and upload the ZIP there.
3. In the module list, look for "Shipping labels" and enable the module. It also enables the Shipments module if needed.
4. Click the settings icon of the module to open its setup page.

If the tab says that installation is impossible, it gives the reason: the `htdocs/custom` directory is not writable, or there is an `installmodules.lock` file in the documents directory of Dolibarr. You can also unzip the archive into `htdocs/custom` on the server. The file `htdocs/custom/shippinglabel/core/modules/modShippingLabel.class.php` must then exist.

### Updating

Upload the ZIP of the new version in the same place, then disable and enable the module again. Settings and uploaded or modified templates are kept. Without this step, the address icon and the entry of the Tools menu do not appear after updating to version 1.1.

To find out whether a new version exists, click the "Check for external modules updates" icon in the module list. Dolibarr does not do it by itself, and only checks enabled modules. Its server then reads the latest version number on GitHub, which sees its IP address; no other data is sent. Without Internet access, Dolibarr may answer that no update was found.

Versions 1.1.0 and earlier do not report updates: install the new version by hand once.

### Access to the templates

b-PAC downloads the templates from an address such as `…/custom/shippinglabel/public/template.php/1/DK-22205.lbx`, without logging in to Dolibarr. Anyone who knows or guesses this address can therefore read a template, even a disabled one. The shipped templates hold no customer data. In yours, leave no real address and nothing confidential, sample texts included. Apache accepts this form of address by default. With nginx, the PHP block must handle `PATH_INFO`, with `fastcgi_split_path_info`.

To check it, run this command from a printing computer, with the address of your Dolibarr. It must print `200`:

```shell
curl.exe -s -o NUL -w "%{http_code}" https://dolibarr.example.com/custom/shippinglabel/public/template.php/1/DK-22205.lbx
```

Trying in the browser is not enough: it can answer an SSO authentication by itself, even in private browsing, whereas b-PAC cannot.

**With SSO authentication in front of Dolibarr**, on the web server or on a proxy, exclude the path `/custom/shippinglabel/public/template.php` and everything that follows it. b-PAC downloads the templates itself, without going through the browser: it has neither its session nor its authentication. With Apache and Kerberos or OpenID Connect SSO, add this block after the one that enables SSO:

```apache
<Location "/custom/shippinglabel/public/template.php">
    AuthType None
    Require all granted
</Location>
```

Adapt the path if Dolibarr is in a subdirectory. Exclude nothing else: the rest of the module must stay behind SSO. To limit access to your computers, replace `Require all granted` with `Require ip` followed by their addresses.

## Preparing a printing computer

1. Connect the QL-700, install its driver, and check that it appears among the Windows printers. If the "Editor Lite" light is on, turn it off by holding down its button.
2. Install the **32-bit** b-PAC client component, even on 64-bit Windows.
3. Install the Brother b-PAC extension in the browser, then reload Dolibarr.
4. An administrator can open the setup page of the module on this computer and click "Check without printing". Every step must be ticked. The template checked is the one the print dialog would select, and its roll must be in the label printer.

Give the label printer the same Windows name on every computer, so that it is selected everywhere.

## Setup page

The page has two tabs: "Labels" and "Address check".

### Labels

| Setting | Effect |
|---|---|
| Default label printer | Windows name of the label printer selected at first. The label printers found are suggested; another name can be typed. |
| Status | An enabled template is offered when printing. |
| Default | Template selected at first. Choosing it enables it. |
| Choose the template by the loaded roll | Off at first. The template selected at first becomes the one of the roll in the chosen label printer, instead of the "Default" template. Each roll gets its own default template. If a single enabled template fits, it is taken automatically; if several fit and no default is chosen, the user chooses. |
| Upload a template (.lbx) | Adds a template, or replaces the one with the same name after confirmation. |
| Number of copies (1 to 10) | Number of labels suggested for each print, which can be changed when printing. The test print only makes one. |
| Automatic cut | Cuts the roll after each label. |

The "Preview" icon shows the label without printing it. The "Test" icon **prints** a label with a sample address. In the "File" column, you can download a template, delete an uploaded template or restore a shipped one.

Detection, preview, test and check need b-PAC on the computer. Settings can be saved without it.

### Address check

| Setting | Effect |
|---|---|
| Enable the address check | Disabled at first. Shows "Check the address" in the forms of third parties and contacts, if a key is saved. Disabling it keeps the key. |
| Key of the La Poste API | Key that identifies your company to La Poste. Dolibarr encrypts it in its database, and the page never shows it afterwards. |

To get a key, create a "Compte Pro La Poste" account, then subscribe to a [ControlAdresse](https://developer.laposte.fr/catalog-apis/controladresse@latest) plan. At the end of 2026, the "Freemium" plan is free up to 2,000 calls a year. A check uses one for the search and one for the chosen address: count on about 1,000 checks a year.

The Dolibarr server calls `https://api.laposte.fr` itself: allow it in its firewall. The proxy set up in Dolibarr is used.

**Data sent:** the street, the building, the zip code and the town, at each click. The name of the record is never sent, nor are the other lines, such as "chez M. Dupont". If no line starts with a number, the last one is taken for the street and sent. The address of an individual is still personal data: mention that it is sent to La Poste in your record of processing activities. The module writes neither the address nor the key in the logs.

## Label templates

| Shipped template | Label | Initial status |
|---|---|---|
| `DK-22205` | 62 mm continuous roll, 100 × 62 mm label in landscape | Enabled, default |
| `DK-11208` | 38 × 90 mm die-cut labels | Disabled |

**Change a shipped template:** download it from the setup page, edit it in P-touch Editor, save it as `.lbx` under the same name, then upload it again and confirm the replacement. "Restore the original template" undoes your changes. A shipped template that you modified keeps its format and settings when the module is updated: restore the original to get the new one, for example `DK-22205`, which went from 62 × 29 mm to 100 × 62 mm, or `DK-11208`, which no longer splits a long address line in two. Likewise, a shipped template that you modified keeps the address in Arial, while the originals now print it in Verdana.

**Create a template:** the easiest way is to start from a copy of `DK-22205`, whose `destinataire` field is already set up, and save it under another name. Otherwise:

1. In P-touch Editor, choose the label printer and the roll.
2. Add two text objects. In their properties, name them exactly `destinataire` (recipient) and `reference`.
3. In the text properties of `destinataire`, choose the fixed frame size and the automatic reduction of the text, then enlarge the frame to hold seven lines, over the full width of the label. With the free size, long lines are cut off when printing, without any message. Choose the Verdana font, at most 12 points: La Poste lists it among the fonts it recognizes, from 9 to 12 points, and Windows includes it. A font missing from the printing computer is replaced with Arial, without any message.
4. Save as `.lbx`. The name of the file, at most 50 characters long and without accents, becomes the name of the template.
5. Upload the file on the setup page, check the preview, then enable the template.
6. Print an address of seven lines, one of them 38 characters long, and check that it is complete: the sample address of the preview is too short to show it.

## How the address is written

The address is printed according to the [rules of La Poste](https://aide.laposte.fr/kb/guide/fr/comment-saisir-correctement-une-destination-CqmMXgvqbs), the French postal service (page in French). The records of Dolibarr are not modified.

| Element | France and overseas territories | Other countries |
|---|---|---|
| Names (company, contact, department) | Unchanged | Unchanged |
| Address | Capitals, without accents or punctuation | Unchanged |
| Town | Capitals, without accents or punctuation | Capitals |
| Country, if different from that of your company | Capitals | Capitals |

Each punctuation mark becomes a space, apostrophes and hyphens included, as required by the [mail guide of La Poste](https://www.laposte.fr/entreprise-collectivites/sites/default/files/tools-services/Guide_Courrier_2025_0.pdf) (in French): `59650 Villeneuve-d'Ascq` becomes `59650 VILLENEUVE D ASCQ`. La Poste allows 6 lines in France, 7 abroad, and 38 characters per line: beyond that, the address is printed in full. Only the "Print labels" page warns about a line that is too long.

## Error messages

`%s` is replaced with a name or a value.

On the printing computer:

| Message | What to do |
|---|---|
| The Brother b-PAC extension was not found. Install it in this browser, then reload the page. | Install the b-PAC extension and reload. |
| The extension cannot reach b-PAC. Quit the browser completely, reopen it and try again. If the error persists, install the 32-bit b-PAC client component on this computer. | b-PAC is missing or stops as it starts. In Edge, `edge://restart` quits everything and reopens the tabs; closing the window is not always enough. |
| b-PAC did not answer within 15 seconds. Check the label printer before trying again. | See whether the label came out before trying again. |
| Label printer "%s" is not installed on this computer. Choose another one. | Choose an installed label printer. |
| Label printer "%s" is offline. Check its power supply and cable. | Check the power supply and the cable. |
| b-PAC cannot open template "%s". Check that this computer can reach Dolibarr. | Check the address of the template and its exclusion from any SSO, see "Access to the templates". |
| The label printer does not support the roll of template "%s" (%s). Choose another template. | Choose a template made for this label printer. |
| Template "%s" has no field "%s". Contact your administrator. | Correct the template in P-touch Editor. |
| Template "%s" does not accept the text of field "%s". Contact your administrator. | The named object must be a text. |
| The label printer refused to print. Check the roll and the cover, then try again. | Check the roll and the cover. |
| The preview of template "%s" failed. | Check the template in P-touch Editor. |
| No roll found in "%s". Check that it is on, that it holds a roll and that the cover is closed, then read the roll again. | Correct the cause, then click the icon next to the roll. |
| Template "%s" needs roll %s, but the label printer holds roll %s. Choose another template or change the roll. | Choose a template that is not greyed out, another label printer, or change the roll then read it again. |
| No enabled template is made for roll %s. Change the roll or contact your administrator. | Change the roll, or enable a template made for it. |
| An unexpected error occurred. Reload the page and try again. | Reload the page. |
| Dolibarr did not return the address. Reload the page and try again. | Reload the page; the session may have expired. |
| No compatible Brother label printer is installed on this computer. | Install the driver of the label printer. |
| The expected label printer, "%s", is not installed on this computer. Choose one. | Choose one from the list. |
| Line "%s" is longer than the 38 characters allowed by La Poste. | Shorten the line if possible; printing is still allowed. |
| Dolibarr did not return the data of this record. Try again or type the address. | Choose the third party again; the session may have expired. |

In Dolibarr:

| Message | What to do |
|---|---|
| You do not have access to this shipment. | Ask for the permission to read shipments. |
| You do not have access to this record. | Ask for the permission to read this third party or its contacts. |
| You are not allowed to check an address, or the address check is disabled. | Ask for the permission to create or modify third parties or contacts. If you have it, the address check has been disabled: reload the page. |
| Fill in the address, and the zip code or the town, before checking. | The search needs a street or a locality, and a zip code or a town. |
| La Poste refuses the key of the address check. Tell your administrator. | Save a valid key in the "Address check" tab of the setup page. |
| La Poste refuses the request: the number of calls allowed is exceeded, or the key does not give access to ControlAdresse. Tell your administrator. | See your usage and your plan on developer.laposte.fr. |
| The address service of La Poste is unavailable. Try again later, or save the record without checking. | If the error persists, check that the server can reach `https://api.laposte.fr`. The Dolibarr logs give the error code. |
| This address is no longer valid. Check the address again. | La Poste only keeps its addresses for a limited time. |
| The key must have no space and no accent, and 255 characters at most. | Copy the key again from developer.laposte.fr, without any text around it. |
| The address of this record has neither street nor town. Complete it before printing. | Complete the address of the third party or contact. |
| Fill in the field "%s". | Fill in the field of the address that the message names. |
| The request is not valid. Reload the page and try again. | Reload the page. |
| A label can only be printed for a validated, in progress or closed shipment. Reload the page. | Validate the shipment. |
| This label template is no longer enabled. Reload the page to choose another one. | Reload the page. |
| The delivery address has neither street nor town. Complete it before printing. | Correct the delivery contact or the third party. |
| The module needs the PHP extensions zip and dom. | Install them on the server. |
| Saving failed. See the Dolibarr logs. | Read the logs of Dolibarr. |
| Enter the name of the label printer. | Enter a name. |
| The number of copies must be between 1 and 10. | Correct the value. |
| No file received, or file too large for the server. | Choose a file, or raise the upload limit of PHP. |
| Dolibarr's antivirus refused this file, or could not scan it. See the Dolibarr logs. | Check the file, then the antivirus configuration in the security settings of Dolibarr. |
| The template is too large (%s MB at most). | Make the images of the template lighter. |
| This file is not a readable P-touch template (.lbx). | Save it as `.lbx` in P-touch Editor. |
| The field "%s" is missing from the template. | Name the text object in P-touch Editor. |
| The file name is longer than %s characters, extension excluded. | Rename the file. |
| The file name may only hold unaccented letters, digits, spaces, dots, dashes and underscores. | Rename the file. |
| Template %s already exists. Confirm its replacement. | Confirm, or rename the file. |
| This template does not exist. | Reload the page. |
| This is the default template. Choose another default template first. | Change the default template first. |
| This is the default template of roll %s. Choose another one for this roll first. | Change the default template of this roll first. |
| One of the chosen templates is no longer enabled or is not made for this roll. Reload the page and try again. | Reload the page. |
| A template shipped with the module cannot be deleted. | Disable it. |
| This template is already in its original version. | Nothing to do. |

## Development

You need Docker and Node.js 24. Run these commands from Git Bash or a Linux terminal. The test Dolibarr can only be reached from this computer, and its data disappears when it is taken down.

```shell
docker run --rm -v "/$PWD:/app" composer:2 install --ignore-platform-reqs
docker compose -f dev/docker-compose.yml up -d
sh dev/phpunit.sh
node --test test/js/*.test.js
docker compose -f dev/docker-compose.yml down
```

The first start takes one to two minutes. The PHP tests enable and disable the module: do not run them while testing by hand. The `DOLIBARR_VERSION` variable selects another version of Dolibarr, if its image contains PHP 8.3 or later. `python dev/build_templates.py` generates the two shipped templates again.

The README exists in English (`README.md`) and in French (`README-fr.md`), which Dolibarr shows to its French-speaking users. Change both together: a test checks that each one explains every error message in its language.

### Publishing a version

Only the "Release" GitHub workflow changes the version of the module: do not change it by hand.

1. On GitHub, open **Actions > Release > Run workflow**.
2. Keep the `main` branch and enter the version, in the `X.Y.Z` format of [SemVer](https://semver.org/), for example `1.2.0`. It must be higher than the previous one. Pre-releases such as `1.2.0-rc.1` are not accepted, because Dolibarr refuses their ZIP.

| Step | If it fails |
|---|---|
| Check the version | Nothing is published. Correct the version or the branch, then run the workflow again. |
| Run the tests | Nothing is published. Fix `main`, then run the workflow again. |
| Build the ZIP and push the tag | Nothing is published. If `main` changed in the meantime, run the workflow again. |
| Publish the release | The tag is already published. Open the run and click **Re-run failed jobs**, without running the whole workflow again. |

A published version cannot be changed: to fix a mistake, publish a higher version.

To try building the ZIP without publishing anything, run `node dev/release.js build 1.2.0 dist` in a copy of the repository: the command creates a commit and a tag there.

## Security audit

In Claude Code, the `dolibarr-security-audit` skill checks that the module follows the security rules of Dolibarr and PHP:

```text
/dolibarr-security-audit
/dolibarr-security-audit ajax/label.php
```

The first command audits the whole module, the second one a file or a directory. The audit reads the code without changing or running anything: it needs neither Docker nor Dolibarr. The report is shown in the conversation, in French.

It does not replace a penetration test. Findings marked "à confirmer" (to be confirmed) and the server configuration must be checked by hand. The risks that you accept are recorded in [risques-acceptes.md](.claude/skills/dolibarr-security-audit/references/risques-acceptes.md) (in French).

## Specifications

The project uses [OpenSpec](https://github.com/Fission-AI/OpenSpec). The specifications are written in French:

```shell
openspec list --specs
openspec show label-printing --type spec
openspec validate --specs --strict
```

## License

Copyright 2026 Dites Telecom.

Distributed under the [Apache License 2.0](LICENSE). Brother, b-PAC and P-touch are trademarks of Brother Industries, Ltd. This project is not affiliated with Brother.
