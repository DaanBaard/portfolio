<?php
declare(strict_types=1);
require __DIR__ . '/../../inc/tools.php';

tool_start(
    'tools/teamslink/',
    'Teamslink — Teams-afspraak klaarzetten',
    'Maak een deeplink die de afsprakenplanner van Microsoft Teams opent, met titel, tijden en deelnemers al ingevuld.',
    'Teamslink.',
    'Een link die de afsprakenplanner van Microsoft Teams opent, met titel, tijden en deelnemers al ingevuld. Handig in een mail of op een dia.',
    'apps'
);
?>
  <section class="tool" aria-label="Generator">
    <form class="tool-form" id="tlForm" novalidate>
      <div class="field">
        <label for="tlSubject">Titel <span class="field-hint">optioneel</span></label>
        <input id="tlSubject" type="text" maxlength="250" placeholder="Bijv. Weekoverleg bovenbouw">
      </div>

      <div class="field-pair">
        <div class="field">
          <label for="tlStart">Start <span class="field-hint">optioneel</span></label>
          <input id="tlStart" type="datetime-local" step="300">
        </div>
        <div class="field">
          <label for="tlEnd">Einde <span class="field-hint">optioneel</span></label>
          <input id="tlEnd" type="datetime-local" step="300">
        </div>
      </div>
      <p class="field-note" id="tlTimeNote" hidden></p>

      <div class="field">
        <label for="tlAttendees">Deelnemers <span class="field-hint">optioneel, komma of regel per adres</span></label>
        <textarea id="tlAttendees" rows="5" spellcheck="false" placeholder="naam@school.nl, collega@school.nl"></textarea>
        <p class="field-stats" aria-live="polite">
          <span class="stat"><b id="tlCount">0</b> deelnemers</span>
          <span class="stat is-red" id="tlInvalidWrap" hidden><b id="tlInvalid">0</b> ongeldig</span>
        </p>
      </div>

      <div class="field">
        <label for="tlContent">Beschrijving <span class="field-hint">optioneel</span></label>
        <textarea id="tlContent" rows="3" maxlength="1000" placeholder="Agenda, link naar stukken…"></textarea>
      </div>

      <div class="tool-actions">
        <button class="btn btn-primary" id="tlOpen" type="submit">Open in Teams ↗</button>
        <button class="btn" id="tlCopy" type="button">Kopieer link</button>
        <button class="btn btn-quiet" id="tlClear" type="button">Leegmaken</button>
      </div>

      <div class="tool-output">
        <p class="mono-label">Link <span class="field-hint">werkt live mee</span></p>
        <output class="link-box" id="tlLink">https://teams.microsoft.com/l/meeting/new</output>
        <p class="tool-status" id="tlStatus" role="status"></p>
      </div>
    </form>

    <aside class="tool-aside">
      <div class="aside-block">
        <h2>Hoe het werkt</h2>
        <ol>
          <li>Vul in wat je weet. Alles is optioneel.</li>
          <li>Open of kopieer de link.</li>
          <li>Teams opent de afsprakenplanner met jouw gegevens al ingevuld.</li>
        </ol>
      </div>
      <div class="aside-block">
        <h2>Let op</h2>
        <p>Dit is geen deelnamelink. Je zet er een afspraak mee klaar; de uitnodiging en de echte vergaderlink verstuur je daarna vanuit Teams.</p>
        <p>Werkt met werk- en schoolaccounts. Tijden gaan mee in jouw tijdzone.</p>
      </div>
      <div class="aside-block">
        <h2>Privacy</h2>
        <p>Alles gebeurt in je eigen browser. Er wordt niets verstuurd of opgeslagen.</p>
      </div>
      <div class="aside-block">
        <h2>Ook handig</h2>
        <p><a class="inline-link" href="../teamschat/">Teams groepschat</a>: in één keer een groepschat met de hele klas.</p>
      </div>
    </aside>
  </section>

  <section class="tool-credits">
    <p class="mono-label">Niet-officiële tool, niet gelinkt aan Microsoft.</p>
  </section>
<?php tool_end(['assets/tools/teams.js', 'assets/tools/teamslink.js']);
