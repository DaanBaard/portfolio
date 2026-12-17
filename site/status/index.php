<?php
declare(strict_types=1);
require __DIR__ . '/../inc/tools.php';
require __DIR__ . '/../inc/status.php';

header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
$overview = status_overview();

tool_start(
    'status/',
    'Status van mijn sites',
    'Welke sites van Daan online zijn, welke versie erop staat en wanneer ze voor het laatst zijn bijgewerkt.',
    'Status.',
    'Welke sites online zijn, welke versie erop staat en wanneer ze voor het laatst zijn bijgewerkt. Ververst zichzelf elke minuut.'
);
?>
  <section class="st" aria-label="Overzicht">
    <div class="st-bar">
      <p class="st-summary" id="stSummary" aria-live="polite"><?= e(status_summary($overview)) ?></p>
      <p class="st-checked mono-label">Gecontroleerd om <time id="stChecked" datetime="<?= e(date('c', $overview['checked_at'])) ?>"><?= e(date('H:i:s', $overview['checked_at'])) ?></time></p>
      <button class="btn" type="button" id="stRefresh" hidden>Nu controleren</button>
    </div>
    <table class="st-table">
      <thead>
        <tr><th scope="col">Site</th><th scope="col">Status</th><th scope="col">Versie</th><th scope="col">Bijgewerkt</th></tr>
      </thead>
      <tbody id="stRows">
<?= status_rows_html($overview) ?>
      </tbody>
    </table>
    <p class="st-note mono-label">
      Versie: uit <code>versie.json</code> op de live site. Bijgewerkt: laatste wijziging op GitHub
      (elke wijziging op main wordt automatisch gepubliceerd).
    </p>
  </section>
<?php
tool_end(['assets/tools/status.js']);
