<?php
declare(strict_types=1);
require __DIR__ . '/../../inc/tools.php';

// [nummer, stelling, omgekeerd scoren]
$items = [
    [1, 'Als ik in gesprekken voor mij onbekende woorden hoor, zoek ik de betekenis op.', false],
    [2, 'Ik vind het plezierig om samen met anderen samen te werken aan oplossingen van problemen.', false],
    [3, 'Als ik ergens het antwoord niet op weet, vind ik het niet vervelend om hiernaar te vragen.', false],
    [4, 'Ik voel me prettig bij veranderingen in mijn werk.', false],
    [5, 'Nieuwe ervaringen ervaar ik niet als een leerervaring.', true],
    [6, 'Ik verwerk gemakkelijk nieuwe informatie.', false],
    [7, 'Ook onder veranderende omstandigheden kan ik mijn werk goed uitvoeren.', false],
    [8, 'Ik sta positief tegenover het leren van nieuwe dingen.', false],
    [9, 'Ik besteed niet te veel tijd aan het leren van mijn fouten.', true],
    [10, 'Problemen of vraagstukken pak ik zeer systematisch aan.', false],
    [11, 'Ik kan goed omgaan met veranderingen van werktempo.', false],
    [12, 'Ik weet wat voor mij de beste manier is om nieuwe dingen te leren.', false],
    [13, 'Ik vind het prettig om nieuwe informatie op te zoeken.', false],
    [14, 'Ik vraag om feedback op mijn vaardigheden en competenties.', false],
    [15, 'Ik accepteer informatie van iemand anders niet automatisch als waar.', false],
    [16, 'Ik leg gemakkelijk een lopend project neer als het nodig is om een ander project te starten.', false],
    [17, 'Ik vind het erg prettig om zaken uit te zoeken en me hierin te verdiepen.', false],
    [18, 'Als een bepaalde manier van probleemoplossing niet werkt, probeer ik een andere methode.', false],
    [19, 'Ik zoek mensen op die met heel andere dingen in het werk bezig zijn dan ik om hiervan te leren.', false],
    [20, 'Ik vind het niet prettig om opdrachten uit te voeren die mij dwingen om nieuwe taken te leren.', true],
    [21, 'Ik vind altijd wel een manier om dingen voor elkaar te krijgen, ook als het doel niet geheel duidelijk is.', false],
    [22, 'Ik zoek mensen op die me kunnen leren om dingen efficiënter en effectiever aan te pakken.', false],
    [23, 'Ik houd ervan om dingen van anderen te leren.', false],
    [24, 'Ik zoek naar nieuwe manieren om kennis te vergaren.', false],
    [25, 'Mensen komen vaak naar mij toe als ze hulp nodig hebben om problemen op te lossen.', false],
];
$scale = [1 => 'Bijna nooit', 2 => 'Af en toe', 3 => 'Regelmatig', 4 => 'Vaak', 5 => 'Altijd'];
$reflect = [
    'Sluit de score aan bij je zelfbeeld?',
    'Sluit de score aan bij je persoonlijkheid?',
    'Herken je de uitkomsten in je gedrag in relatie tot werkrelaties en beroepsgenoten?',
    'Wat betekenen de uitkomsten voor de wendbaarheid van je leiderschapsrol in de organisatie?',
];

function la_count_text(int $n): string
{
    return $n === 1 ? '1 keer ingevuld' : number_format($n, 0, ',', '.') . ' keer ingevuld';
}

tool_start(
    'tools/learning-agility/',
    'Scan leerverandervermogen (Learning Agility Scan)',
    'Vul de Learning Agility Scan in en zie direct je score op Mental, People, Change en Results agility.',
    'Learning Agility Scan.',
    'Hoe wendbaar leer je? Beantwoord 25 stellingen en zie direct je leerverandervermogen op vier dimensies. De omgekeerde vragen worden automatisch verrekend.',
    'onderwijs'
);
?>
  <section class="tool tool-narrow" aria-label="Vragenlijst">
    <form class="tool-form" id="laForm" novalidate autocomplete="off">
      <p class="la-meta mono-label">Versie <?= e(LA_VERSION) ?> · <span id="laCount" data-count="<?= la_count() ?>"><?= e(la_count_text(la_count())) ?></span></p>
      <div class="field">
        <label for="laNaam">Naam <span class="field-hint">optioneel, komt op je afdruk</span></label>
        <input type="text" id="laNaam" name="naam" maxlength="80" autocomplete="name">
      </div>

      <div class="la-scale" aria-hidden="true">
        <?php foreach ($scale as $v => $label): ?><span><b><?= $v ?></b> <?= e($label) ?></span><?php endforeach; ?>
      </div>

      <?php foreach ($items as [$n, $text, $rev]): ?>
      <fieldset class="la-item" data-q="<?= $n ?>">
        <legend><span class="la-nr mono-label"><?= sprintf('%02d', $n) ?></span> <?= e($text) ?><?php if ($rev): ?> <span class="la-rev">(Reverse)</span><?php endif; ?></legend>
        <div class="la-options">
          <?php foreach ($scale as $v => $label): ?>
          <label class="la-opt">
            <input type="radio" name="q<?= $n ?>" value="<?= $v ?>">
            <span><b><?= $v ?></b><small><?= e($label) ?></small></span>
          </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endforeach; ?>

      <div class="tool-actions la-actions">
        <button type="submit" class="btn btn-primary" id="laSubmit">Bereken mijn score</button>
        <button type="button" class="btn btn-quiet" id="laReset">Opnieuw beginnen</button>
        <p class="tool-status" id="laStatus" role="status">0 van 25 beantwoord</p>
      </div>
      <p class="field-note">Je antwoorden worden niet verstuurd of opgeslagen; alleen het aantal keer dat de scan is ingevuld wordt geteld. Bij elk bezoek begin je met een leeg formulier. Druk de uitslag dus af of sla hem op als pdf voordat je de pagina sluit.</p>
    </form>
  </section>

  <section class="tool tool-narrow la-result" id="laResult" aria-labelledby="laResultTitle" hidden tabindex="-1">
    <div class="tool-form">
      <p class="mono-label is-red">Uitslag<span id="laWho"></span></p>
      <h2 id="laResultTitle" class="la-title">Jouw leerverandervermogen</h2>
      <div class="la-dims" id="laDims"></div>

      <table class="la-legend">
        <caption class="mono-label">Betekenis score</caption>
        <tbody>
          <tr><th>18 punten of lager</th><td><b>Gering leerverandervermogen.</b> Je probeert activiteiten die gericht zijn op het versterken van het leerverandervermogen en competenties te vermijden, omdat deze investering en geduld vereisen.</td></tr>
          <tr><th>19–24 punten</th><td><b>Gemiddeld leerverandervermogen.</b> Je hebt geen weerstand tegen werken aan het leerverandervermogen, maar het moet wel passen in jouw manier van competentieontwikkeling. Met enige inzet versterk je het leerverandervermogen en dit ervaar je als prettig.</td></tr>
          <tr><th>25–31 punten</th><td><b>Hoog leerverandervermogen.</b> Werken aan het eigen leerverandervermogen en competenties ervaar je als gewoon. Je hebt een hoge mate van zelfbewustzijn en vertrouwen in de ontwikkeling, en bent bereid om anderen hierin te ondersteunen.</td></tr>
        </tbody>
      </table>
      <p class="field-note">Results agility telt 7 vragen (maximaal 35 punten), de andere dimensies 6 (maximaal 30). De bron gebruikt voor alle vier dezelfde grenzen; boven de 31 punten telt hier ook als hoog. Self-awareness heeft in deze scan geen eigen vragen.</p>

      <div class="la-reflect">
        <h3>Reflectievragen</h3>
        <?php foreach ($reflect as $i => $q): ?>
        <div class="field">
          <label for="laR<?= $i + 1 ?>"><?= $i + 1 ?>. <?= e($q) ?></label>
          <textarea id="laR<?= $i + 1 ?>" rows="3" placeholder="Typ hier je antwoord…"></textarea>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="tool-actions la-actions">
        <button type="button" class="btn btn-primary" id="laPrint">Afdrukken of opslaan als pdf</button>
        <button type="button" class="btn" id="laCopy">Scores kopiëren</button>
        <p class="tool-status" id="laCopyStatus" role="status"></p>
      </div>
    </div>
  </section>

  <section class="tool-credits">
    <p class="mono-label">Bron · Learning Agility Scan versie <?= e(LA_VERSION) ?></p>
    <p>Scan leerverandervermogen (Learning Agility Scan), Boom uitgevers. Gebaseerd op Gravett, L. S., &amp; Caldwell, S. A. (2016). <i>Learning agility: The impact on recruitment and retention</i>. Palgrave Macmillan.</p>
  </section>
<?php tool_end(['assets/tools/learning-agility.js']);
