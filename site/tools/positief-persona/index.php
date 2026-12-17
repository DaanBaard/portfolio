<?php
declare(strict_types=1);
require __DIR__ . '/../../inc/tools.php';

$sections = [
    ['quote', 'Favoriete quote', 'Noem hier een quote die voor jou belangrijk is.'],
    ['kwaliteiten', 'Kwaliteiten', 'Welke kwaliteiten heb je in huis?'],
    ['vaardigheden', 'Vaardigheden', 'Wat kun je goed? Denk aan alles uit je leven waar je goed in bent. Denk niet in hokjes: of je goed kunt feesten, schaken, programmeren, instagrammen enzovoort.'],
    ['hulpbronnen', 'Hulpbronnen', 'Wat zijn voor jou belangrijke hulpbronnen? Bij wie kun je altijd terecht? Wie maakt je vrolijk? Waar ga je naartoe om tot rust te komen? Wat zorgt voor rust in je hoofd? Sport?'],
    ['motivatie', 'Motivatie / drive', 'Wat zorgt ervoor dat je je bed uit komt? Waar word je blij en gelukkig van? Wat maakt dat je in een flow zit?'],
    ['complimenten', 'Complimenten', 'Wat zijn belangrijke complimenten die je onlangs hebt gekregen? Wat is je bijgebleven?'],
];

tool_start(
    'tools/positief-persona/',
    'Positief Persona Pedagogiek',
    'Vul je positieve persona in en download het resultaat als pdf om naar je docent te mailen.',
    'Positief Persona.',
    'Vul het formulier helemaal in. Aan het eind maak je er een pdf van, die je naar je docent mailt.',
    'onderwijs'
);
?>
  <section class="tool tool-narrow" aria-label="Formulier">
    <form class="tool-form" id="ppForm" novalidate>
      <fieldset class="pp-identity">
        <legend class="mono-label is-red">01 — Over jou</legend>
        <label class="photo-drop" id="ppPhotoDrop" for="ppPhoto">
          <span class="photo-hint" id="ppPhotoHint"><b>Foto uploaden</b><br>klik of sleep hier</span>
          <img class="photo-preview" id="ppPhotoPreview" alt="" hidden>
          <span class="photo-change" id="ppPhotoChange" hidden>Wijzig foto</span>
          <input type="file" id="ppPhoto" accept="image/*">
        </label>
        <div class="pp-fields">
          <div class="field">
            <label for="ppVoornaam">Voornaam <span class="req">*</span></label>
            <input type="text" id="ppVoornaam" name="voornaam" required autocomplete="given-name" maxlength="80">
          </div>
          <div class="field">
            <label for="ppAchternaam">Achternaam <span class="req">*</span></label>
            <input type="text" id="ppAchternaam" name="achternaam" required autocomplete="family-name" maxlength="80">
          </div>
          <div class="field">
            <label for="ppGeboortedatum">Geboortedatum <span class="req">*</span></label>
            <input type="date" id="ppGeboortedatum" name="geboortedatum" required>
          </div>
        </div>
      </fieldset>

      <?php foreach ($sections as $i => [$name, $title, $help]): ?>
      <div class="field pp-section">
        <label for="pp-<?= e($name) ?>"><span class="mono-label is-red"><?= sprintf('%02d', $i + 2) ?> —</span> <?= e($title) ?> <span class="req">*</span></label>
        <p class="field-help" id="pp-<?= e($name) ?>-help"><?= e($help) ?></p>
        <textarea id="pp-<?= e($name) ?>" name="<?= e($name) ?>" data-title="<?= e(mb_strtoupper($title)) ?>" rows="4" required aria-describedby="pp-<?= e($name) ?>-help" placeholder="Typ hier je antwoord…"></textarea>
      </div>
      <?php endforeach; ?>

      <div class="tool-actions">
        <button type="submit" class="btn btn-primary" id="ppSubmit">Download pdf</button>
        <p class="tool-status" id="ppStatus" role="status"></p>
      </div>
      <p class="field-note">Je antwoorden blijven op je eigen computer: de pdf wordt in je browser gemaakt en er wordt niets verstuurd of opgeslagen.</p>
    </form>

    <div class="pp-done" id="ppDone" hidden tabindex="-1">
      <p class="mono-label is-red">Klaar</p>
      <h2>Je pdf is gedownload.</h2>
      <p>Het bestand <code id="ppFilename"></code> staat in je downloads. Rond het zo af:</p>
      <ol>
        <li>Open je mailprogramma met de knop hieronder. Onderwerp en tekst staan al klaar.</li>
        <li>Voeg de pdf toe als bijlage.</li>
        <li>Vul het e-mailadres van je docent in en verstuur de mail.</li>
      </ol>
      <div class="tool-actions">
        <a href="#" id="ppMail" class="btn btn-primary">Mail naar je docent</a>
        <button type="button" class="btn" id="ppAgain">Pdf nog een keer downloaden</button>
        <button type="button" class="btn btn-quiet" id="ppReset">Nieuw formulier</button>
      </div>
    </div>
  </section>
<?php tool_end(['assets/vendor/jspdf/jspdf.umd.min.js', 'assets/tools/positief-persona.js']);
