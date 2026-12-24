# Portfolio Daan van Veen — portfoliov15

Portfolio in de stijl van "Zwitsers raster" (versie 12), met een eigen beheeromgeving.
Geen database-server nodig: alles staat in één SQLite-bestand.

## Wat je nodig hebt

- PHP 8.1 of nieuwer, met de extensies `pdo_sqlite` en `fileinfo` (bij vrijwel elke hoster standaard aan)
- Apache-hosting (de meeste Nederlandse hosters). De `.htaccess`-bestanden schermen de privémappen af.
  Draait je hosting op Nginx, laat de hoster dan de mappen `data/` en `inc/` blokkeren, en PHP uitzetten in `uploads/`.

## Installeren

1. Upload de **inhoud** van deze map (dus niet de map zelf) naar de webmap van je (sub)domein,
   bijvoorbeeld `daan.whjdsv.nl`. Neem de verborgen `.htaccess`-bestanden mee.
   In FileZilla zet je die aan via Server → Verborgen bestanden tonen.
2. Zorg dat de mappen `data/` en `uploads/` schrijfbaar zijn voor de webserver (rechten 755; lukt dat niet, dan 775).
3. Open de site in je browser. Bij dit eerste bezoek wordt de database aangemaakt en gevuld met al je teksten.
4. Open via FTP of het bestandsbeheer van je hoster het bestand `data/INSTALLATIECODE.txt` en kopieer de code.
5. Ga naar `/beheer/`, vul de code in en kies een wachtwoord van minstens 10 tekens. Het codebestand verdwijnt daarna vanzelf.

## Beheer

- **Inhoud**: alle afdelingen en items in de volgorde van de site.
  - Met ↑ en ↓ verander je de volgorde.
  - Met ja/nee bij *Zichtbaar* verberg je iets of zet je het terug.
  - Bewerken en verwijderen doe je via *Bewerken*.
- **+ Afdeling**: een nieuwe afdeling met titel, intro, een optionele link en een weergave:
  - *Lijst*: zoals Games, Apps en Overig.
  - *Tegels*: zoals Sites; de domeinnaam verschijnt automatisch.
  - *Blokken*: zoals Onderwijs, met het label boven de titel.
- **+ Item**: titel, omschrijving, link, een optioneel rood label (bijv. "Materiaal") en optioneel een extra tekstje rechts (bijv. "v1.4").
  Je kunt ook een afbeelding uploaden (JPG, PNG, WebP of GIF, max. 5 MB). Afbeeldingen zijn te zien bij de weergaven Tegels en Blokken.
- **Teksten & wachtwoord**: de kop, de intro, de voettekst en de links in de voet (één per regel: `tekst | https://adres`).
  Hier zet je ook de knop "Beheer" op de site aan of uit, en wijzig je je wachtwoord.

## Blog

- **Beheer → Blog → + Nieuw artikel**.
  - Typ je tekst of plak hem rechtstreeks uit Word of Google Docs. Koppen, vet, schuin, lijsten, links en citaten gaan mee; kleuren en lettertypes niet, zodat alles in de huisstijl blijft.
  - Afbeeldingen voeg je toe met de afbeeldingsknop, of je plakt of sleept ze in de tekst. Ze komen dan op je eigen server terecht.
  - Plaatjes uit Google Docs staan vaak nog op een server van Google; de editor waarschuwt dan. Sla zo'n plaatje op en sleep het opnieuw in de tekst.
- **Status**:
  - *Concept* is alleen voor jou zichtbaar, via de knop Voorbeeld.
  - *Gepubliceerd* staat meteen online. Kies je een datum in de toekomst, dan verschijnt het artikel pas op dat moment.
- Artikelen staan op `/blog/titel-van-het-artikel`. De laatste 5 verschijnen automatisch in de afdeling Blog op de homepage.
- Er is ook een RSS-feed op `/blog/rss.php`.
- Ctrl+S (of Cmd+S op een Mac) slaat op. Verlaat je de pagina met onopgeslagen wijzigingen, dan waarschuwt je browser.

## Tools op je eigen site

Drie tools draaien nu op je eigen site in plaats van op whjdsv.nl. Alles gebeurt in de browser van de bezoeker;
er wordt niets naar de server gestuurd of opgeslagen.

- `/tools/teamschat/`: Teams groepschat. Plak e-mailadressen, kies een naam, open de groepschat in Teams.
- `/tools/teamslink/`: Teamslink. Zet een Teams-afspraak klaar met titel, tijden, deelnemers en beschrijving.
- `/tools/positief-persona/`: Positief Persona Pedagogiek. Leerlingen vullen het formulier in en downloaden een pdf
  om naar hun docent te mailen. De pdf wordt gemaakt met jsPDF (MIT-licentie, `assets/vendor/jspdf/`), dat nu op je
  eigen server staat in plaats van bij cdnjs.

- `/tools/learning-agility/`: Learning Agility Scan (scan leerverandervermogen). 25 stellingen; de score per dimensie
  (Mental, People, Change, Results) wordt direct berekend, vraag 5, 9 en 20 worden omgedraaid. Er wordt niets bewaard: elk bezoek
  begint met een leeg formulier. De uitslag kan worden afgedrukt of als pdf opgeslagen. De pagina toont de versie van de scan (`LA_VERSION` in `inc/bootstrap.php`, nu 0.2) en
  hoe vaak de scan volledig is ingevuld. Die teller (`tools/learning-agility/teller.php`) bewaart alleen een getal in de
  database (instelling `learning_agility_count`), geen antwoorden. Bij de update naar portfoliov07 komt er
  één keer een item voor onder Onderwijs; daarna beheer je het zelf.

Bij de eerste keer laden na de update zet de site items die nog naar de oude adressen
(`whjdsv.nl/teamschat/`, `whjdsv.nl/teamslink/` en `onderwijs.whjdsv.nl/uploads/positief-persona-formulier.html`)
één keer om naar de interne adressen hierboven. Andere items blijven zoals ze zijn. Wil je een tool ergens anders
laten zien, gebruik dan in het beheer als link bijvoorbeeld `tools/teamschat/`.

## Statusoverzicht

Op `/status/` zie je per site (portfolio, whjdsv, Huub, Jitse) of hij online is, welke versie erop staat en wanneer hij
voor het laatst is bijgewerkt. De pagina ververst zichzelf elke minuut; met *Nu controleren* kan het meteen.
- De versie komt uit `versie.json` op elke site. Staat er op GitHub al een nieuwere, dan zie je dat de publicatie nog loopt of misging.
- De datum is die van de laatste wijziging op GitHub (elke wijziging op main wordt automatisch gepubliceerd).
- De uitkomsten worden kort bewaard in `data/status-cache.json` (sites eens per minuut, GitHub eens per 10 minuten).
- De pagina staat niet in zoekmachines en er staat geen link naar op de site. Wil je hem in je portfolio, voeg dan een item met link `status/` toe.

## Bezoekersteller

Rechtsonder in de voet staat het aantal bezoekers, geteld vanaf 323.451 (`VISITOR_START` in `inc/bootstrap.php`).
Met de muis erop (of een tik op mobiel) verschijnt "echt? zo veel?". Een browser telt hooguit één keer per dag mee, op de homepage en het blog.
De tools en het statusoverzicht tonen de stand wel, maar tellen niet mee. Bekende bots worden overgeslagen.
De teller (`teller.php`) bewaart alleen een getal in de database (instelling `visitor_count`), geen IP-adressen en geen cookies;
in de browser van de bezoeker staat alleen de datum waarop hij voor het laatst is geteld.

## Vindbaarheid (SEO)

- `/robots.txt` en `/sitemap.xml` worden automatisch gemaakt (`robots.php`, `sitemap.php`). In de sitemap staan de homepage,
  het blogoverzicht, alle gepubliceerde artikelen en de tools onder `/tools/`. Nieuwe artikelen komen er vanzelf in.
- Elke pagina heeft een canonical-adres, Open Graph-tags (mooie voorvertoning bij delen op LinkedIn, WhatsApp enz.) en
  structured data (JSON-LD): Person en WebSite op de homepage, BlogPosting bij artikelen, WebApplication bij de tools.
- Deelafbeelding: `assets/og-image.png` (1200×630). Een artikel met een omslagfoto gebruikt die foto.
- De titel en beschrijving van de homepage stel je in via Beheer → Teksten. De beschrijving van een artikel is de samenvatting;
  laat je die leeg, dan worden de eerste zinnen gebruikt. Houd een samenvatting rond de 150 tekens.
- Meld de site één keer aan bij Google Search Console en geef daar `https://daan.gitaarwinkels.com/sitemap.xml` op.

## Wachtwoord kwijt

Zet via FTP een leeg bestand `RESET-WACHTWOORD.txt` in de map `data/` en open `/beheer/`.
Je krijgt een nieuwe code in `data/INSTALLATIECODE.txt` en stelt opnieuw een wachtwoord in.
Je inhoud blijft gewoon staan.

## Back-up

Download af en toe:
- `data/portfolio.sqlite`: alle teksten en instellingen
- de map `uploads/`: je afbeeldingen

## Bijwerken naar een nieuwe versie

Overschrijf alle bestanden behalve `data/portfolio.sqlite` en de inhoud van `uploads/`.

## Beveiliging in het kort

- Het wachtwoord wordt gehasht opgeslagen.
- Na 5 foute pogingen wordt inloggen 15 minuten geblokkeerd.
- Na 2 uur zonder activiteit word je automatisch uitgelogd.
- Na een wachtwoordwissel zijn alle andere sessies uitgelogd.
- Alle formulieren zijn beschermd tegen CSRF.
- Uploads worden gecontroleerd op echt beeldmateriaal en krijgen een willekeurige naam.
- Links moeten met http(s) beginnen; `javascript:`-links worden geweigerd.
- De lettertypes staan op je eigen server, dus er gaan geen verzoeken naar Google.
  Licenties: SIL Open Font License, zie `assets/fonts/`.
