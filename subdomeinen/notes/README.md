# Loof — zelfgehoste notitie-app

Een lichte, self-hosted notitie-app in de stijl van Google Keep, gebouwd op
kale PHP + MySQL zodat hij op vrijwel elke gedeelde (shared) webhosting draait.
Geen Docker, geen Node.js, geen shell-toegang nodig.

## Bijwerken

Deze map wordt bij elke wijziging op `main` automatisch naar
notes.gitaarwinkels.com geüpload. `config.php`, de bijlagen in
`storage/uploads/` en de back-upstatus staan alleen op de server en blijven
daar staan. Zet die bestanden nooit in deze (openbare) repository.

## Vereisten

- PHP 8.0 of hoger
- MySQL of MariaDB
- Apache met `.htaccess`-ondersteuning (mod_rewrite hoeft niet aan)

## Installatie

1. **Upload** alle bestanden naar een map op je webhosting (bijv. via FTP of
   de bestandsbeheerder van je hostingpaneel).
2. **Maak een database aan** in cPanel/Plesk, met een eigen gebruiker die
   volledige rechten heeft op die database.
3. **Importeer het schema**: open phpMyAdmin, kies je database, en importeer
   `db.sql`.
4. **Configureer**: kopieer `config.sample.php` naar `config.php` en vul je
   databasegegevens in. Zet `force_https` op `true` zodra je site via https
   bereikbaar is.
5. **Ga naar `setup.php`** in je browser (bijv. `https://jouwsite.nl/setup.php`)
   en maak je account aan. Dit scherm sluit zichzelf automatisch af zodra er
   een account bestaat, dus je hoeft het bestand niet handmatig te verwijderen.
6. **Log in** via `login.php` — klaar.

## Nieuw: bestanden en foto's toevoegen

Je kunt aan elke notitie bestanden koppelen (foto's, pdf's, Word/Excel-
documenten, zip-bestanden). Klik op het paperclip-icoon in de notitie-editor.

- Toegestane bestandstypes en de maximale grootte per bestand stel je in via
  het `uploads`-blok in `config.php`.
- Bestanden staan in `storage/uploads/` **buiten** webtoegang (afgeschermd
  via `.htaccess`) en worden altijd via `file.php` opgevraagd, dat controleert
  of jij de eigenaar bent.
- Zorg dat de map `storage/uploads/` beschrijfbaar is voor de webserver
  (meestal automatisch goed via FTP-upload, anders rechten op 755 zetten).
- Let op je hostingslimiet: als uploads mislukken bij grotere bestanden,
  controleer dan ook `upload_max_filesize` en `post_max_size` in de
  PHP-instellingen van je hostingpaneel (vaak in te stellen via "Select PHP
  Version" → "Options" in cPanel, of via een `.user.ini`-bestand als je host
  dat ondersteunt).

## Mobiele weergave

De app is los getest op smartphone-breedtes: de notitie-editor opent op een
telefoon volledig-scherm (zoals in de Google Keep-app), knoppen zijn
groter voor aanraakbediening, en de kaarten-layout valt terug naar één kolom.

## Pagina's ("tabs")

Aan de linkerkant (bovenaan op mobiel) zie je een zijbalk met pagina's —
losse werkbladen met elk hun eigen verzameling notities. Handig om
bijvoorbeeld "Werk" en "Privé" gescheiden te houden.

- **Nieuwe pagina**: klik op "+ Pagina" onderaan de zijbalk.
- **Hernoemen**: dubbelklik op de naam van een pagina.
- **Verwijderen**: klik op het kruisje dat verschijnt zodra je over een
  pagina zweeft (op mobiel: altijd zichtbaar). De notities van een
  verwijderde pagina gaan **niet** verloren — ze verhuizen automatisch naar
  een andere pagina. De allerlaatste pagina kan niet verwijderd worden.
- Nieuwe notities komen altijd op de op dat moment actieve pagina terecht.
- Welke pagina je het laatst bekeek, wordt per browser onthouden.

Had je de app al draaien vóór deze functie er was? Geen probleem: bij het
eerste bezoek na de update krijgen al je bestaande notities automatisch een
pagina "Notities" toegewezen — er gaat niets verloren, en dit gebeurt
volledig automatisch (geen handmatige database-actie nodig).

## Checklists (afvinklijstjes)

Klik op het lijst-icoon (☰) naast "Notitie maken…" om direct met een
checklist te beginnen, of gebruik de knop **"Naar checklist"** / **"Naar
tekst"** onderin een notitie om een bestaande notitie om te zetten — net als
in Google Keep.

## Exporteren als agenda-afspraak

Open een notitie en klik op het kalender-icoon onderin. Kies een datum, tijd
en duur (of "Hele dag") en klik op **"Downloaden (.ics)"**. Het gedownloade
bestand kun je openen of importeren in Google Agenda, Outlook, Apple Agenda
of vrijwel elke andere agenda-app — de titel van de notitie wordt de titel
van de afspraak, en de inhoud (of checklist, met afvinkstatus) komt in de
omschrijving terecht.

## Automatische back-up per e-mail (dagelijks of maandelijks)

Op een vast moment (elke dag, of elke 1e van de maand — jouw keuze) kan de
app automatisch een Word-document met al je notities (van alle accounts,
inclusief checklists en archief) mailen naar het adres dat je instelt in
`config.php`. Bijlagen (foto's/bestanden) worden **niet** in het
Word-document ingesloten — hun bestandsnamen worden wel vermeld bij de
betreffende notitie.

**Instellen:**

1. Vul in `config.php`, onder `'backup'`:
   - `frequency`: `'daily'` voor elke dag, of `'monthly'` (standaard) voor
     alleen de 1e van de maand
   - `to_email`: waar de back-up naartoe moet
   - `from_email`: **moet een adres op je eigen domein zijn** (bijv.
     `backup@jouwdomein.nl`) — hosts weigeren of filteren mail vaak als het
     afzenderadres niet bij het domein van de server hoort
   - `cron_token`: verzin een eigen geheime waarde (nodig als je optie B
     hieronder gebruikt)

2. Zet in cPanel een **Cron Job** klaar (te vinden onder "Cron Jobs"),
   met een schema dat past bij je gekozen `frequency`:

   **Optie A — als je hosting PHP via de command line aanbiedt (meestal wel,
   ook zonder volledige SSH-toegang):**
   ```
   # frequency = 'monthly' — elke 1e van de maand om 03:00
   0 3 1 * * php /home/jouwaccount/public_html/pad/naar/loof/cron/backup.php

   # frequency = 'daily' — elke dag om 03:00
   0 3 * * * php /home/jouwaccount/public_html/pad/naar/loof/cron/backup.php
   ```
   Het exacte pad naar `php` verschilt per host — cPanel toont dit vaak zelf
   bij het aanmaken van de cronjob.

   **Optie B — als je hosting alleen een URL kan aanroepen:**
   ```
   # frequency = 'monthly'
   0 3 1 * * curl -s "https://jouwsite.nl/cron/backup.php?token=JOUW_GEHEIME_TOKEN" > /dev/null

   # frequency = 'daily'
   0 3 * * * curl -s "https://jouwsite.nl/cron/backup.php?token=JOUW_GEHEIME_TOKEN" > /dev/null
   ```

3. **Test het meteen**, zonder op de volgende geplande dag te wachten:
   - Via SSH/terminal: `php cron/backup.php --force`
   - Via de browser: `https://jouwsite.nl/cron/backup.php?token=JOUW_GEHEIME_TOKEN&force=1`

   Kijk of de mail aankomt. Komt er niets aan? Controleer of je hosting
   `mail()` vanuit PHP toestaat (sommige hosts vereisen hiervoor eerst een
   verificatiestap in cPanel, of bieden een aparte SMTP-instelling).

Het script onthoudt zelf (in `storage/last_backup.txt`) of de back-up voor
de huidige periode (dag of maand, afhankelijk van je instelling) al is
verstuurd, zodat je nooit twee keer dezelfde back-up krijgt — ook niet als
de cronjob per ongeluk vaker draait dan gepland.

## Beveiliging die al is ingebouwd

- Wachtwoorden worden gehasht met bcrypt (`password_hash`), nooit als platte
  tekst opgeslagen.
- Alle database-queries gebruiken **prepared statements** (PDO) — geen
  SQL-injectie mogelijk.
- Alle tekst die wordt getoond gaat door `htmlspecialchars()` — geen
  XSS-injectie via notities.
- **CSRF-bescherming** op elke actie die data wijzigt (aanmaken, bewerken,
  verwijderen), via een token dat serverside wordt gecontroleerd.
- Sessiecookies staan op `httponly`, `samesite=Lax`, en `secure` zodra je
  site https gebruikt. Na inloggen wordt het sessie-ID vernieuwd
  (`session_regenerate_id`) om session fixation te voorkomen.
- **Bruteforce-bescherming**: na 5 mislukte inlogpogingen wordt een account
  10 minuten geblokkeerd.
- `config.php`, `db.sql`, `README.md` en de map `includes/` zijn via
  `.htaccess` afgeschermd van directe webtoegang.
- Foutmeldingen worden nooit aan bezoekers getoond (`display_errors = 0`).
- **Bestandsuploads** worden op twee manieren gecontroleerd: de extensie
  moet op de whitelist staan, én de werkelijke inhoud van het bestand wordt
  gecontroleerd (via `fileinfo`) — een `.php`-bestand dat hernoemd is naar
  `.jpg` wordt dus geweigerd, ook al zegt de bestandsnaam iets anders.
  Bestanden krijgen bovendien een willekeurige naam op de server en worden
  buiten de rechtstreeks toegankelijke webruimte bewaard.

## Zelf nog te doen

- **HTTPS**: vraag in je hostingpaneel een gratis Let's Encrypt-certificaat
  aan en zet `force_https` op `true` in `config.php`.
- **PHP-versie**: zet in cPanel ("Select PHP Version" of vergelijkbaar) de
  nieuwste beschikbare PHP 8.x-versie.
- **Back-ups**: laat je host regelmatig een back-up maken van de database
  (de meeste cPanel-hosts bieden dit onder "Back-up" of "JetBackup").
- Wil je met meerdere mensen gebruikmaken van dezelfde installatie? Voeg dan
  handmatig extra rijen toe aan de `users`-tabel (met een bcrypt-hash), of
  vraag om een registratiepagina.

## Bestandsoverzicht

```
loof/
├── config.sample.php   → kopiëren naar config.php
├── db.sql              → database-schema, importeren via phpMyAdmin
├── setup.php           → eenmalig: account aanmaken
├── login.php / logout.php
├── index.php           → de hoofdpagina (notities)
├── api.php             → alle create/update/delete-acties (JSON)
├── upload.php          → verwerkt bestandsuploads
├── file.php            → levert een bijlage (met eigenaarscontrole)
├── cron/backup.php     → maandelijkse back-up per e-mail (via cronjob)
├── ics.php             → levert een notitie als .ics-agendabestand
├── includes/db.php     → database, sessies, CSRF, hulpfuncties
├── includes/backup.php → genereert het .docx-bestand en verstuurt de mail
├── includes/ics.php    → bouwt het .ics-bestand voor de agenda-export
├── assets/style.css    → vormgeving (groentinten, mobiel-vriendelijk)
├── assets/app.js       → alle interactie in de app
├── storage/uploads/    → opslag van bijlagen (afgeschermd, buiten webtoegang)
└── .htaccess           → blokkeert gevoelige bestanden
```
