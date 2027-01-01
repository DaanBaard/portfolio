<?php
require __DIR__ . '/includes/db.php';
require_login();
$token = csrf_token();
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Loof</title>
<meta name="csrf-token" content="<?= e($token) ?>">
<link rel="stylesheet" href="<?= asset('assets/style.css') ?>">
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/icons/favicon.ico" sizes="any">
<link rel="icon" href="assets/icons/icon-192.png" type="image/png">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<meta name="theme-color" content="#4B6146">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Loof">
</head>
<body>
<header class="topbar">
  <div class="brand"><svg class="leaf" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4c-8 0-16 4-16 13 0 1.5.3 2.6.8 3.4C9 15 14 10 19 7c-4 4-8 9-10.6 12.6.8.3 1.7.4 2.6.4C20 20 20 8 20 4z"/></svg><span>Loof</span></div>
  <div class="search-wrap">
    <input type="search" id="search" placeholder="Zoek in je notities...">
  </div>
  <nav class="topnav">
    <button id="btn-archive-view" class="nav-link" type="button">Archief</button>
    <span class="username"><?= e($_SESSION['username'] ?? '') ?></span>
    <a href="logout.php" class="nav-link">Uitloggen</a>
  </nav>
</header>

<div class="app-body">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-pages" id="sidebar-pages"></div>
    <button type="button" id="add-page-btn" class="add-page-btn" title="Nieuwe pagina" aria-label="Nieuwe pagina">
      <span>+</span> Pagina
    </button>
  </aside>

  <main class="content">
  <section class="composer" id="composer">
    <div class="composer-collapsed" id="composer-collapsed">
      <span>Notitie maken&hellip;</span>
      <button type="button" id="composer-list-btn" title="Nieuwe checklist" aria-label="Nieuwe checklist">&#9776;</button>
    </div>
    <div class="composer-expanded" id="composer-expanded" hidden>
      <input type="text" id="composer-title" placeholder="Titel">
      <div id="composer-text-area">
        <textarea id="composer-content" placeholder="Notitie..." rows="3"></textarea>
      </div>
      <div id="composer-list-area" hidden>
        <ul id="composer-items"></ul>
        <div class="add-item-row">
          <span class="checkbox-dummy" aria-hidden="true"></span>
          <input type="text" id="composer-new-item" placeholder="Item toevoegen" enterkeyhint="done">
          <button type="button" id="composer-add-item-btn" class="add-item-btn" aria-label="Item toevoegen">+</button>
        </div>
      </div>
      <div class="attachments-area" id="composer-attachments"></div>
      <div class="composer-footer">
        <div class="footer-left">
          <div class="color-swatches" id="composer-colors" data-selected="default"></div>
          <button type="button" id="composer-attach-btn" class="icon-btn attach-btn" title="Bestand toevoegen" aria-label="Bestand toevoegen">
            <svg viewBox="0 0 24 24"><path d="M17 7l-7.5 7.5a2.5 2.5 0 0 0 3.54 3.54L21 10a4.5 4.5 0 0 0-6.36-6.36L6 12a1 1 0 0 0 1.41 1.41L15 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
          <input type="file" id="composer-file-input" multiple hidden accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt,.doc,.docx,.xls,.xlsx,.zip">
          <button type="button" id="composer-convert-btn" class="icon-btn" title="Wissel tussen tekst en checklist">Naar checklist</button>
        </div>
        <button type="button" id="composer-close">Sluiten</button>
      </div>
    </div>
  </section>

  <h2 class="section-title" id="section-title">Notities</h2>
  <div class="notes-grid" id="notes-grid"></div>
  <p class="empty-state" id="empty-state" hidden>
    <svg viewBox="0 0 200 160" class="sprout" aria-hidden="true">
      <path class="sprout-stem" d="M100 150 V90"/>
      <path class="sprout-leaf-l" d="M100 100c-25-5-40-25-38-48 22 3 38 20 38 48z"/>
      <path class="sprout-leaf-r" d="M100 85c25-5 40-23 38-45-22 3-38 19-38 45z"/>
    </svg>
    <span id="empty-text">Nog niets hier. Jouw eerste notitie wacht op je.</span>
  </p>
  </main>
</div>

<div class="modal-backdrop" id="modal-backdrop" hidden>
  <div class="modal" id="modal" role="dialog" aria-modal="true">
    <div class="modal-header">
      <input type="text" id="modal-title" placeholder="Titel">
      <button type="button" id="modal-maximize" class="icon-btn attach-btn" title="Maximaliseren" aria-label="Maximaliseren" aria-pressed="false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path class="icon-max" d="M14 4h6v6M20 4l-7 7M10 20H4v-6M4 20l7-7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path class="icon-min" d="M20 10h-6V4M14 10l6-6M4 14h6v6M10 14l-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </button>
    </div>
    <div id="modal-text-area">
      <textarea id="modal-content" placeholder="Notitie..." rows="6"></textarea>
    </div>
    <div id="modal-list-area" hidden>
      <ul id="modal-items"></ul>
      <div class="add-item-row">
        <span class="checkbox-dummy" aria-hidden="true"></span>
        <input type="text" id="modal-new-item" placeholder="Item toevoegen" enterkeyhint="done">
        <button type="button" id="modal-add-item-btn" class="add-item-btn" aria-label="Item toevoegen">+</button>
      </div>
    </div>
    <div class="attachments-area" id="modal-attachments"></div>
    <div class="calendar-panel" id="modal-calendar-panel" hidden>
      <input type="date" id="modal-cal-date" aria-label="Datum">
      <input type="time" id="modal-cal-time" aria-label="Tijd">
      <select id="modal-cal-duration" aria-label="Duur">
        <option value="30">30 minuten</option>
        <option value="60" selected>1 uur</option>
        <option value="120">2 uur</option>
        <option value="allday">Hele dag</option>
      </select>
      <button type="button" id="modal-cal-download">Downloaden (.ics)</button>
    </div>
    <div class="modal-footer">
      <div class="footer-left">
        <div class="color-swatches" id="modal-colors" data-selected="default"></div>
        <button type="button" id="modal-attach-btn" class="icon-btn attach-btn" title="Bestand toevoegen" aria-label="Bestand toevoegen">
          <svg viewBox="0 0 24 24"><path d="M17 7l-7.5 7.5a2.5 2.5 0 0 0 3.54 3.54L21 10a4.5 4.5 0 0 0-6.36-6.36L6 12a1 1 0 0 0 1.41 1.41L15 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <input type="file" id="modal-file-input" multiple hidden accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt,.doc,.docx,.xls,.xlsx,.zip">
        <button type="button" id="modal-convert-btn" class="icon-btn" title="Wissel tussen tekst en checklist">Naar checklist</button>
        <button type="button" id="modal-calendar-btn" class="icon-btn attach-btn" title="Exporteren als agenda-afspraak" aria-label="Exporteren als agenda-afspraak">
          <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 9.5h17M8 3v3.5M16 3v3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        </button>
      </div>
      <div class="modal-actions">
        <button type="button" id="modal-archive" class="icon-btn" title="Archiveren">Archiveren</button>
        <button type="button" id="modal-delete" class="icon-btn danger" title="Verwijderen">Verwijderen</button>
        <button type="button" id="modal-close">Sluiten</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= asset('assets/app.js') ?>"></script>
</body>
</html>
