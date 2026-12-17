# Portfolio Daan van Veen

PHP-portfolio (stijl "Zwitsers raster") met beheeromgeving. Live op https://daan.gitaarwinkels.com/.

## Structuur
- `site/` — alles wat op de server komt (PHP 8.1+, SQLite). Zie `site/LEESMIJ.md`.
- `.github/workflows/publiceer.yml` — elke push naar `main` die `site/` raakt, wordt via FTPS geüpload.
  Claude kan dit bestand niet pushen (geblokkeerd in de sessie-omgeving); wijzigingen eraan geeft Claude aan Daan,
  die ze zelf via github.com toevoegt.
  Er wordt nooit iets op de server verwijderd; `data/portfolio.sqlite` en `uploads/` op de server blijven staan.

## Regels voor publiceren
- **Push nooit naar `main` zonder dat Daan in de chat expliciet toestemming heeft gegeven** voor die specifieke wijziging
  (een push = live zetten). Vraag het als: "Zal ik dit publiceren naar daan.gitaarwinkels.com?"
- Test eerst lokaal (`php -S` in `site/`), en bij grotere wijzigingen ook onder Apache vanwege `.htaccess`.
- Releases: tag elke publicatie als `portfoliovNN` (volgnummer, na portfoliov02 komt portfoliov03).
  Daan wil daarnaast een zip `portfoliovNN.zip` met een map `portfoliovNN/` erin, net als bij Loof.
- Commit-tekst in het Nederlands, kort: wat er voor de bezoeker verandert.
- Inhoud (teksten, items) beheert Daan zelf via /beheer/; die staat in de database op de server, niet in deze repository.
  Wijzig de seed in `site/inc/bootstrap.php` alleen voor nieuwe installaties.

## Statusoverzicht
- https://daan.gitaarwinkels.com/status/ toont per site: online, versie (uit `versie.json` op de live site) en de datum van de
  laatste commit op main in de map van die site. De lijst met sites staat in `site/inc/status.php` (STATUS_SITES).
- Bij elke nieuwe versie van een site: werk `versie.json` in de map van die site bij (`site/` of `subdomeinen/<naam>/`),
  bij de portfolio ook `APP_VERSION` in `site/inc/bootstrap.php`.
- Nieuwe site in `subdomeinen/`? Zet er een `versie.json` in en voeg hem toe aan STATUS_SITES.
