<?php
declare(strict_types=1);
require __DIR__ . '/../../inc/tools.php';

tool_start(
    'tools/teamschat/',
    'Teams groepschat generator',
    'Maak in één keer een Microsoft Teams-groepschat met de hele klas of het hele team: plak de e-mailadressen, kies een naam en open de chat.',
    'Teams groepschat.',
    'Plak e-mailadressen (rechtstreeks uit Outlook of Excel mag), geef de groep een naam en open de chat in Microsoft Teams. Iedereen zit er meteen in.',
    'apps'
);
?>
  <section class="tool" aria-label="Generator">
    <form class="tool-form" id="tcForm" novalidate>
      <div class="field">
        <label for="tcName">Groepsnaam <span class="field-hint">bijv. Team Bovenbouw</span></label>
        <input id="tcName" type="text" autocomplete="off" maxlength="200" placeholder="Naam van de groep">
      </div>

      <div class="field">
        <label for="tcEmails">Groepsleden <span class="field-hint">komma's, puntkomma's of regeleinden</span></label>
        <textarea id="tcEmails" rows="8" spellcheck="false" placeholder="P. Peeters &lt;ppeeters@school.nl&gt;; docent@school.nl, klas3a@school.nl"></textarea>
        <p class="field-stats" aria-live="polite">
          <span class="stat"><b id="tcCount">0</b> adressen</span>
          <span class="stat is-red" id="tcInvalidWrap" hidden><b id="tcInvalid">0</b> ongeldig</span>
          <span class="stat" id="tcDupWrap" hidden><b id="tcDup">0</b> dubbel, weggelaten</span>
        </p>
      </div>

      <div class="tool-actions">
        <button class="btn btn-primary" id="tcOpen" type="submit" disabled>Open in Teams ↗</button>
        <button class="btn" id="tcCopy" type="button" disabled>Kopieer link</button>
        <button class="btn btn-quiet" id="tcClear" type="button">Leegmaken</button>
      </div>

      <div class="tool-output">
        <p class="mono-label">Link <span class="field-hint">werkt live mee</span></p>
        <output class="link-box" id="tcLink" for="tcName tcEmails">https://teams.microsoft.com/l/chat/0/0</output>
        <p class="tool-status" id="tcStatus" role="status"></p>
      </div>
    </form>

    <aside class="tool-aside">
      <div class="aside-block">
        <h2>Hoe het werkt</h2>
        <p>Plak elke mix van adressen: losse <code>naam@school.nl</code> of <em>Naam &lt;naam@school.nl&gt;</em>. Geldige adressen worden eruit gefilterd, dubbele weggelaten.</p>
      </div>
      <div class="aside-block">
        <h2>Privacy</h2>
        <p>Alles gebeurt in je eigen browser. Er wordt niets verstuurd of opgeslagen.</p>
      </div>
      <div class="aside-block">
        <h2>Tips</h2>
        <p>Ctrl+Enter (of Cmd+Enter) opent de chat meteen. Werkt alleen met werk- of schoolaccounts in dezelfde organisatie.</p>
        <p class="mono-label">teams.microsoft.com/l/chat/0/0?users=a,b&amp;topicName=Groep</p>
      </div>
      <div class="aside-block">
        <h2>Ook handig</h2>
        <p><a class="inline-link" href="../teamslink/">Teamslink</a>: een Teams-afspraak klaarzetten met titel, tijden en deelnemers.</p>
      </div>
    </aside>
  </section>

  <section class="tool-credits">
    <p class="mono-label">Gebaseerd op code van Chris Barth (<a href="https://codepen.io/cjbarth/pen/ZEeJBvN" rel="noopener">codepen.io/cjbarth</a>), MIT-licentie. Niet-officiële tool, niet gelinkt aan Microsoft.</p>
    <details class="license">
      <summary class="mono-label">Licentie tonen</summary>
      <p>Copyright (c) 2025 by Chris Barth (https://codepen.io/cjbarth/pen/ZEeJBvN)</p>
      <p>Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:</p>
      <p>The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.</p>
      <p>THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.</p>
    </details>
  </section>
<?php tool_end(['assets/tools/teams.js', 'assets/tools/teamschat.js']);
