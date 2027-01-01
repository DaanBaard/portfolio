// Loof — front-end logica (vanilla JS, geen build-stap nodig)
(function () {
  'use strict';

  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  const COLORS = ['default', 'sage', 'moss', 'mist', 'sand', 'clay'];
  const COLOR_LABELS = {
    default: 'Standaard', sage: 'Salie', moss: 'Mos', mist: 'Nevel', sand: 'Zand', clay: 'Klei'
  };

  let notes = [];
  let viewingArchive = false;
  let editingId = null; // note being edited in modal
  let pages = [];
  let activePageId = null;

  const grid = document.getElementById('notes-grid');
  const emptyState = document.getElementById('empty-state');
  const emptyText = document.getElementById('empty-text');
  const sectionTitle = document.getElementById('section-title');
  const searchInput = document.getElementById('search');
  const archiveBtn = document.getElementById('btn-archive-view');
  const sidebarPages = document.getElementById('sidebar-pages');
  const addPageBtn = document.getElementById('add-page-btn');

  async function api(action, body, { keepalive = false } = {}) {
    const opts = {
      method: body === undefined ? 'GET' : 'POST',
      headers: { 'Content-Type': 'application/json' },
    };
    if (body !== undefined) {
      opts.headers['X-CSRF-Token'] = csrfToken;
      opts.body = JSON.stringify(body);
    }
    if (keepalive) {
      // Laat de browser dit verzoek afmaken ook als de pagina meteen
      // daarna wordt gesloten/verlaten (bijv. telefoon vergrendelen vlak
      // na het indrukken van "Sluiten"). Zonder dit kan zo'n opslag
      // stilletjes worden afgebroken.
      opts.keepalive = true;
    }
    try {
      const res = await fetch(`api.php?action=${action}`, opts);
      if (res.status === 401) { window.location.href = 'login.php'; return { error: 'Niet ingelogd.' }; }
      let data;
      try {
        data = await res.json();
      } catch (parseErr) {
        // De server gaf geen geldige JSON terug (bijv. een PHP-foutpagina).
        return { error: `Onverwachte serverfout (status ${res.status}).` };
      }
      if (!res.ok && !data.error) {
        data.error = `Er ging iets mis (status ${res.status}).`;
      }
      return data;
    } catch (networkErr) {
      // fetch() zelf faalde: geen verbinding, verkeerd pad, CORS, etc.
      return { error: 'Kon geen verbinding maken met de server.' };
    }
  }

  function fmtDate(iso) {
    const d = new Date(iso.replace(' ', 'T'));
    return d.toLocaleDateString('nl-NL', { day: 'numeric', month: 'short' });
  }

  function fmtBytes(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
    if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return bytes + ' B';
  }

  async function uploadFile(noteId, file) {
    const form = new FormData();
    form.append('note_id', noteId);
    form.append('file', file);
    const res = await fetch('upload.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrfToken },
      body: form,
    });
    if (res.status === 401) { window.location.href = 'login.php'; return null; }
    return res.json();
  }

  function fileIconSvg() {
    return '<svg viewBox="0 0 24 24" width="16" height="16"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M14 3v5h5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>';
  }

  // Bouwt een bewerkbare bijlagenlijst (met verwijderknop), gebruikt in
  // composer en modal.
  function renderAttachmentsEditable(container, attachments, onDelete) {
    container.innerHTML = '';
    if (!attachments.length) return;
    const wrap = document.createElement('div');
    wrap.className = 'attachment-list';
    attachments.forEach((att) => {
      const isImage = att.mime_type.startsWith('image/');
      const chip = document.createElement('div');
      chip.className = 'attachment-chip' + (isImage ? ' is-image' : '');

      if (isImage) {
        const img = document.createElement('img');
        img.src = `file.php?id=${att.id}`;
        img.alt = att.original_name;
        chip.appendChild(img);
      } else {
        const icon = document.createElement('span');
        icon.className = 'file-icon';
        icon.innerHTML = fileIconSvg();
        const label = document.createElement('span');
        label.className = 'file-label';
        label.textContent = `${att.original_name} · ${fmtBytes(att.size)}`;
        chip.appendChild(icon);
        chip.appendChild(label);
      }

      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'attachment-remove';
      remove.setAttribute('aria-label', 'Bijlage verwijderen');
      remove.textContent = '\u00d7';
      remove.addEventListener('click', async (e) => {
        e.stopPropagation();
        await api('delete_attachment', { id: att.id });
        onDelete(att.id);
      });
      chip.appendChild(remove);
      wrap.appendChild(chip);
    });
    container.appendChild(wrap);
  }

  // Bouwt de (niet-bewerkbare) preview op een notitiekaart in de grid.
  function renderAttachmentsReadonly(card, attachments) {
    const images = attachments.filter((a) => a.mime_type.startsWith('image/'));
    const files = attachments.filter((a) => !a.mime_type.startsWith('image/'));

    if (images.length) {
      const grid2 = document.createElement('div');
      grid2.className = 'note-thumbs';
      images.forEach((att) => {
        const img = document.createElement('img');
        img.src = `file.php?id=${att.id}`;
        img.alt = att.original_name;
        img.loading = 'lazy';
        grid2.appendChild(img);
      });
      card.appendChild(grid2);
    }

    if (files.length) {
      const list = document.createElement('div');
      list.className = 'note-files';
      files.forEach((att) => {
        const a = document.createElement('a');
        a.href = `file.php?id=${att.id}&dl=1`;
        a.className = 'note-file-chip';
        a.innerHTML = fileIconSvg();
        const span = document.createElement('span');
        span.textContent = att.original_name;
        a.appendChild(span);
        a.addEventListener('click', (e) => e.stopPropagation());
        list.appendChild(a);
      });
      card.appendChild(list);
    }
  }

  function buildColorSwatches(container, selected, onPick) {
    container.innerHTML = '';
    container.dataset.selected = selected;
    COLORS.forEach((c) => {
      const sw = document.createElement('button');
      sw.type = 'button';
      sw.className = 'swatch';
      sw.style.background = `var(--note-${c})`;
      sw.title = COLOR_LABELS[c];
      sw.dataset.color = c;
      sw.dataset.active = String(c === selected);
      sw.addEventListener('click', () => {
        container.dataset.selected = c;
        [...container.children].forEach((el) => el.dataset.active = String(el.dataset.color === c));
        onPick(c);
      });
      container.appendChild(sw);
    });
  }

  async function loadNotes() {
    const params = new URLSearchParams();
    if (viewingArchive) params.set('archived', '1');
    if (activePageId !== null) params.set('page_id', activePageId);
    const data = await api(`list&${params.toString()}`);
    notes = data.notes || [];
    render();
  }

  function render() {
    const q = searchInput.value.trim().toLowerCase();
    grid.innerHTML = '';
    const activePage = pages.find((p) => p.id === activePageId);
    const pageLabel = activePage ? activePage.name : 'Notities';
    sectionTitle.textContent = viewingArchive ? `Archief — ${pageLabel}` : pageLabel;
    archiveBtn.textContent = viewingArchive ? 'Terug naar notities' : 'Archief';

    const filtered = notes.filter((n) => {
      if (!q) return true;
      const inTitle = n.title.toLowerCase().includes(q);
      const inContent = (n.content || '').toLowerCase().includes(q);
      const inItems = (n.items || []).some((it) => it.text.toLowerCase().includes(q));
      return inTitle || inContent || inItems;
    });

    if (filtered.length === 0) {
      emptyState.hidden = false;
      emptyText.textContent = viewingArchive
        ? 'Het archief is leeg.'
        : (q ? 'Niets gevonden.' : 'Nog niets hier. Jouw eerste notitie wacht op je.');
      return;
    }
    emptyState.hidden = true;

    filtered.forEach((note) => grid.appendChild(renderCard(note)));
  }

  // ---------------- Pagina's ("tabs") in de zijbalk ----------------
  const LAST_PAGE_STORAGE_KEY = 'loof_active_page';

  async function loadPages() {
    const data = await api('list_pages');
    pages = data.pages || [];

    const remembered = Number(localStorage.getItem(LAST_PAGE_STORAGE_KEY));
    const rememberedExists = pages.some((p) => p.id === remembered);
    activePageId = rememberedExists ? remembered : (pages[0] ? pages[0].id : null);

    renderPageTabs();
  }

  function renderPageTabs() {
    sidebarPages.innerHTML = '';
    pages.forEach((page) => {
      const tab = document.createElement('div');
      tab.className = 'page-tab' + (page.id === activePageId ? ' active' : '');
      tab.dataset.pageId = page.id;

      const name = document.createElement('span');
      name.className = 'page-tab-name';
      name.textContent = page.name;
      name.title = 'Dubbelklik om te hernoemen';

      name.addEventListener('click', () => {
        if (name.isContentEditable) return; // niet schakelen tijdens hernoemen
        if (page.id !== activePageId) {
          activePageId = page.id;
          localStorage.setItem(LAST_PAGE_STORAGE_KEY, String(activePageId));
          viewingArchive = false;
          renderPageTabs();
          loadNotes();
        }
      });

      name.addEventListener('dblclick', (e) => {
        e.stopPropagation();
        startRenamingTab(name, page);
      });

      const del = document.createElement('button');
      del.type = 'button';
      del.className = 'page-tab-delete';
      del.setAttribute('aria-label', `Pagina "${page.name}" verwijderen`);
      del.textContent = '\u00d7';
      del.addEventListener('click', async (e) => {
        e.stopPropagation();
        if (pages.length <= 1) {
          alert('Je kunt de laatste pagina niet verwijderen.');
          return;
        }
        if (!confirm(`Pagina "${page.name}" verwijderen? De notities erin verhuizen naar een andere pagina.`)) return;
        const result = await api('delete_page', { id: page.id });
        if (result && result.error) {
          alert(result.error);
          return;
        }
        const wasActive = page.id === activePageId;
        await loadPages();
        if (wasActive) loadNotes();
      });

      tab.appendChild(name);
      tab.appendChild(del);
      sidebarPages.appendChild(tab);
    });
  }

  function startRenamingTab(nameEl, page) {
    nameEl.contentEditable = 'true';
    nameEl.focus();
    document.execCommand('selectAll', false, null);

    const finish = async (save) => {
      nameEl.contentEditable = 'false';
      nameEl.removeEventListener('blur', onBlur);
      nameEl.removeEventListener('keydown', onKeydown);
      const newName = nameEl.textContent.trim();
      if (save && newName && newName !== page.name) {
        page.name = newName;
        await api('rename_page', { id: page.id, name: newName });
        if (page.id === activePageId) render();
      } else {
        nameEl.textContent = page.name;
      }
    };

    const onBlur = () => finish(true);
    const onKeydown = (e) => {
      if (e.key === 'Enter') { e.preventDefault(); nameEl.blur(); }
      if (e.key === 'Escape') { e.preventDefault(); finish(false); }
    };

    nameEl.addEventListener('blur', onBlur);
    nameEl.addEventListener('keydown', onKeydown);
  }

  addPageBtn.addEventListener('click', async () => {
    const name = prompt('Naam van de nieuwe pagina:', 'Nieuwe pagina');
    if (name === null) return; // geannuleerd
    const result = await api('create_page', { name: name.trim() || 'Nieuwe pagina' });
    if (result && result.error) {
      alert(result.error);
      return;
    }
    await loadPages();
    activePageId = result.id;
    localStorage.setItem(LAST_PAGE_STORAGE_KEY, String(activePageId));
    renderPageTabs();
    viewingArchive = false;
    loadNotes();
  });

  function renderCard(note) {
    const card = document.createElement('article');
    card.className = 'note-card';
    card.dataset.color = note.color;
    card.dataset.pinned = String(note.pinned);
    card.tabIndex = 0;

    const tag = document.createElement('div');
    tag.className = 'note-leaf-tag';
    card.appendChild(tag);

    if (note.attachments && note.attachments.length) {
      renderAttachmentsReadonly(card, note.attachments);
    }

    if (note.title) {
      const h = document.createElement('h3');
      h.className = 'note-title';
      h.textContent = note.title;
      card.appendChild(h);
    }

    if (note.type === 'list') {
      const ul = document.createElement('ul');
      ul.className = 'note-items';
      (note.items || []).forEach((item, idx) => {
        const li = document.createElement('li');
        li.className = 'note-item' + (item.checked ? ' checked' : '');
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = item.checked;
        cb.addEventListener('click', async (e) => {
          e.stopPropagation();
          await api('toggle_item', { id: note.id, index: idx });
          loadNotes();
        });
        const span = document.createElement('span');
        span.textContent = item.text;
        li.appendChild(cb);
        li.appendChild(span);
        ul.appendChild(li);
      });
      card.appendChild(ul);
    } else if (note.content) {
      const p = document.createElement('p');
      p.className = 'note-content';
      p.textContent = note.content;
      card.appendChild(p);
    }

    const meta = document.createElement('div');
    meta.className = 'note-meta';
    meta.textContent = fmtDate(note.updated_at);
    card.appendChild(meta);

    const toolbar = document.createElement('div');
    toolbar.className = 'note-toolbar';

    const pinBtn = document.createElement('button');
    pinBtn.type = 'button';
    pinBtn.textContent = note.pinned ? 'Losmaken' : 'Vastzetten';
    pinBtn.addEventListener('click', async (e) => {
      e.stopPropagation();
      await api('toggle_pin', { id: note.id });
      loadNotes();
    });
    toolbar.appendChild(pinBtn);

    const archBtn = document.createElement('button');
    archBtn.type = 'button';
    archBtn.textContent = note.archived ? 'Herstellen' : 'Archiveren';
    archBtn.addEventListener('click', async (e) => {
      e.stopPropagation();
      await api('toggle_archive', { id: note.id });
      loadNotes();
    });
    toolbar.appendChild(archBtn);

    card.appendChild(toolbar);

    card.addEventListener('click', () => openModal(note));
    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') openModal(note);
    });

    return card;
  }

  // Tekstvakken laten meegroeien met de tekst. Moderne browsers doen dit
  // zelf via "field-sizing: content" in de css; dit is voor de andere.
  if (!CSS.supports('field-sizing', 'content')) {
    document.querySelectorAll('#composer-content, #modal-content').forEach((el) => {
      const grow = () => {
        el.style.minHeight = '';
        const max = parseFloat(getComputedStyle(el).maxHeight) || Infinity;
        el.style.minHeight = Math.min(el.scrollHeight, max) + 'px';
      };
      el.addEventListener('input', grow);
      // Ook bij openen, maximaliseren en een andere vensterbreedte.
      let width = 0;
      new ResizeObserver(() => {
        if (el.clientWidth === width) return;
        width = el.clientWidth;
        if (width) grow();
      }).observe(el);
    });
  }

  // ---------------- Composer ----------------
  const composerCollapsed = document.getElementById('composer-collapsed');
  const composerExpanded = document.getElementById('composer-expanded');
  const composerTitle = document.getElementById('composer-title');
  const composerContent = document.getElementById('composer-content');
  const composerTextArea = document.getElementById('composer-text-area');
  const composerListArea = document.getElementById('composer-list-area');
  const composerItemsEl = document.getElementById('composer-items');
  const composerNewItem = document.getElementById('composer-new-item');
  const composerColors = document.getElementById('composer-colors');
  const composerListBtn = document.getElementById('composer-list-btn');
  const composerAttachBtn = document.getElementById('composer-attach-btn');
  const composerFileInput = document.getElementById('composer-file-input');
  const composerAttachmentsEl = document.getElementById('composer-attachments');

  let composerType = 'text';
  let composerItems = [];
  let composerColor = 'default';
  let composerNoteId = null;
  let composerAttachments = [];

  function renderComposerAttachments() {
    renderAttachmentsEditable(composerAttachmentsEl, composerAttachments, (deletedId) => {
      composerAttachments = composerAttachments.filter((a) => a.id !== deletedId);
      renderComposerAttachments();
    });
  }

  // Zorgt dat de notitie een id heeft in de database, zodat er bijlagen
  // aan gekoppeld kunnen worden (net als bij Keep: een concept wordt
  // stilletjes opgeslagen zodra je een bijlage toevoegt).
  async function ensureComposerNoteSaved() {
    if (composerNoteId !== null) return composerNoteId;
    const res = await api('create', {
      title: composerTitle.value,
      content: composerContent.value,
      type: composerType,
      items: composerItems,
      color: composerColor,
      page_id: activePageId,
    });
    composerNoteId = res.id;
    return composerNoteId;
  }

  composerAttachBtn.addEventListener('click', () => composerFileInput.click());

  composerFileInput.addEventListener('change', async () => {
    const files = [...composerFileInput.files];
    composerFileInput.value = '';
    if (!files.length) return;
    const noteId = await ensureComposerNoteSaved();
    for (const file of files) {
      const result = await uploadFile(noteId, file);
      if (result && result.error) {
        alert(result.error);
      } else if (result) {
        composerAttachments.push(result);
      }
    }
    renderComposerAttachments();
  });

  buildColorSwatches(composerColors, composerColor, (c) => (composerColor = c));

  function openComposer(asList) {
    composerCollapsed.hidden = true;
    composerExpanded.hidden = false;
    composerType = asList ? 'list' : 'text';
    composerTextArea.hidden = asList;
    composerListArea.hidden = !asList;
    updateComposerConvertLabel();
    if (asList) composerNewItem.focus(); else composerContent.focus();
  }

  function renderComposerItems() {
    composerItemsEl.innerHTML = '';
    composerItems.forEach((item, idx) => {
      composerItemsEl.appendChild(buildEditableItemRow(item, idx, composerItems, renderComposerItems));
    });
  }

  function buildEditableItemRow(item, idx, arr, rerender) {
    const li = document.createElement('li');
    li.className = 'edit-item-row';
    const cb = document.createElement('input');
    cb.type = 'checkbox';
    cb.checked = item.checked;
    cb.addEventListener('change', () => { arr[idx].checked = cb.checked; });
    const input = document.createElement('input');
    input.type = 'text';
    input.value = item.text;
    input.addEventListener('input', () => { arr[idx].text = input.value; });
    const remove = document.createElement('button');
    remove.className = 'remove-item';
    remove.type = 'button';
    remove.textContent = '\u00d7';
    remove.addEventListener('click', () => { arr.splice(idx, 1); rerender(); });
    li.appendChild(cb); li.appendChild(input); li.appendChild(remove);
    return li;
  }

  composerListBtn.addEventListener('click', () => openComposer(true));
  composerCollapsed.addEventListener('click', () => openComposer(false));

  const composerConvertBtn = document.getElementById('composer-convert-btn');

  function updateComposerConvertLabel() {
    composerConvertBtn.textContent = composerType === 'list' ? 'Naar tekst' : 'Naar checklist';
  }

  composerConvertBtn.addEventListener('click', () => {
    if (composerType === 'text') {
      const lines = composerContent.value.split(/\r\n|\r|\n/).map((l) => l.trim()).filter((l) => l.length);
      composerItems = lines.map((text) => ({ text, checked: false }));
      composerContent.value = '';
      composerType = 'list';
      composerTextArea.hidden = true;
      composerListArea.hidden = false;
      renderComposerItems();
    } else {
      composerContent.value = composerItems.map((i) => i.text).join('\n');
      composerItems = [];
      composerType = 'text';
      composerTextArea.hidden = false;
      composerListArea.hidden = true;
      renderComposerItems();
    }
    updateComposerConvertLabel();
  });

  function addComposerItemFromInput() {
    const text = composerNewItem.value.trim();
    if (!text) return;
    composerItems.push({ text, checked: false });
    composerNewItem.value = '';
    renderComposerItems();
    composerNewItem.focus();
  }

  composerNewItem.addEventListener('keydown', (e) => {
    // e.keyCode === 13 vangt Android-schermtoetsenborden op die bij
    // voorspellende tekst soms e.key als 'Unidentified' doorgeven in
    // plaats van 'Enter' — zonder deze fallback werkt de Enter-toets daar
    // niet betrouwbaar en lijkt het alsof toegevoegde items nergens
    // terechtkomen.
    if (e.key === 'Enter' || e.keyCode === 13) {
      e.preventDefault();
      addComposerItemFromInput();
    }
  });
  document.getElementById('composer-add-item-btn').addEventListener('click', addComposerItemFromInput);

  async function resetComposer() {
    composerTitle.value = '';
    composerContent.value = '';
    composerItems = [];
    composerColor = 'default';
    composerNoteId = null;
    composerAttachments = [];
    buildColorSwatches(composerColors, composerColor, (c) => (composerColor = c));
    renderComposerItems();
    renderComposerAttachments();
    updateComposerConvertLabel();
    composerExpanded.hidden = true;
    composerCollapsed.hidden = false;
  }

  document.getElementById('composer-close').addEventListener('click', () => {
    const hasContent = composerTitle.value.trim() || composerContent.value.trim() || composerItems.length;
    const pending = {
      noteId: composerNoteId,
      title: composerTitle.value,
      content: composerContent.value,
      type: composerType,
      items: composerItems,
      color: composerColor,
      hadAttachments: composerAttachments.length > 0,
      pageId: activePageId,
    };

    // Sluit/reset de balk meteen — niet wachten op de server, dat voelde
    // aan als vastlopen bij een tragere verbinding. Opslaan gebeurt hierna
    // op de achtergrond.
    resetComposer();

    (async () => {
      let result;
      if (pending.noteId !== null) {
        // Notitie bestond al in de database (door een bijlage-upload) —
        // altijd bijwerken, en verwijderen als er verder niets is ingevuld.
        if (hasContent) {
          result = await api('update', {
            id: pending.noteId,
            title: pending.title,
            content: pending.content,
            type: pending.type,
            items: pending.items,
            color: pending.color,
          }, { keepalive: true });
        } else if (!pending.hadAttachments) {
          result = await api('delete', { id: pending.noteId }, { keepalive: true });
        }
        loadNotes();
      } else if (hasContent) {
        result = await api('create', {
          title: pending.title,
          content: pending.content,
          type: pending.type,
          items: pending.items,
          color: pending.color,
          page_id: pending.pageId,
        }, { keepalive: true });
        loadNotes();
      }
      if (result && result.error) alert('Opslaan is niet gelukt: ' + result.error);
    })();
  });

  // ---------------- Modal (bewerken) ----------------
  const backdrop = document.getElementById('modal-backdrop');
  const modalEl = document.getElementById('modal');
  const modalMaximizeBtn = document.getElementById('modal-maximize');

  function setModalMaximized(on) {
    const label = on ? 'Verkleinen' : 'Maximaliseren';
    modalEl.classList.toggle('is-maximized', on);
    modalMaximizeBtn.setAttribute('aria-pressed', String(on));
    modalMaximizeBtn.setAttribute('aria-label', label);
    modalMaximizeBtn.title = label;
  }
  modalMaximizeBtn.addEventListener('click', () => {
    setModalMaximized(!modalEl.classList.contains('is-maximized'));
  });

  const modalTitle = document.getElementById('modal-title');
  const modalContent = document.getElementById('modal-content');
  const modalTextArea = document.getElementById('modal-text-area');
  const modalListArea = document.getElementById('modal-list-area');
  const modalItemsEl = document.getElementById('modal-items');
  const modalNewItem = document.getElementById('modal-new-item');
  const modalColors = document.getElementById('modal-colors');
  const modalArchiveBtn = document.getElementById('modal-archive');
  const modalDeleteBtn = document.getElementById('modal-delete');
  const modalAttachBtn = document.getElementById('modal-attach-btn');
  const modalFileInput = document.getElementById('modal-file-input');
  const modalAttachmentsEl = document.getElementById('modal-attachments');
  const modalConvertBtn = document.getElementById('modal-convert-btn');

  function updateModalConvertLabel() {
    modalConvertBtn.textContent = modalType === 'list' ? 'Naar tekst' : 'Naar checklist';
  }

  modalConvertBtn.addEventListener('click', () => {
    if (modalType === 'text') {
      const lines = modalContent.value.split(/\r\n|\r|\n/).map((l) => l.trim()).filter((l) => l.length);
      modalItems = lines.map((text) => ({ text, checked: false }));
      modalContent.value = '';
      modalType = 'list';
      modalTextArea.hidden = true;
      modalListArea.hidden = false;
      renderModalItems();
    } else {
      modalContent.value = modalItems.map((i) => i.text).join('\n');
      modalItems = [];
      modalType = 'text';
      modalTextArea.hidden = false;
      modalListArea.hidden = true;
      renderModalItems();
    }
    updateModalConvertLabel();
  });

  // ---------------- Exporteren als agenda-afspraak (.ics) ----------------
  const modalCalendarBtn = document.getElementById('modal-calendar-btn');
  const modalCalendarPanel = document.getElementById('modal-calendar-panel');
  const modalCalDate = document.getElementById('modal-cal-date');
  const modalCalTime = document.getElementById('modal-cal-time');
  const modalCalDuration = document.getElementById('modal-cal-duration');

  modalCalendarBtn.addEventListener('click', () => {
    if (modalCalendarPanel.hidden) {
      const suggestion = new Date();
      suggestion.setMinutes(0, 0, 0);
      suggestion.setHours(suggestion.getHours() + 1);
      const pad = (n) => String(n).padStart(2, '0');
      modalCalDate.value = `${suggestion.getFullYear()}-${pad(suggestion.getMonth() + 1)}-${pad(suggestion.getDate())}`;
      modalCalTime.value = `${pad(suggestion.getHours())}:00`;
    }
    modalCalendarPanel.hidden = !modalCalendarPanel.hidden;
  });

  document.getElementById('modal-cal-download').addEventListener('click', () => {
    if (!modalCalDate.value) {
      alert('Kies eerst een datum.');
      return;
    }
    const params = new URLSearchParams({
      id: editingId,
      date: modalCalDate.value,
      time: modalCalTime.value || '09:00',
      duration: modalCalDuration.value,
    });
    window.location.href = `ics.php?${params.toString()}`;
    modalCalendarPanel.hidden = true;
  });

  let modalType = 'text';
  let modalItems = [];
  let modalColor = 'default';
  let modalAttachments = [];

  function renderModalAttachments() {
    renderAttachmentsEditable(modalAttachmentsEl, modalAttachments, (deletedId) => {
      modalAttachments = modalAttachments.filter((a) => a.id !== deletedId);
      renderModalAttachments();
    });
  }

  modalAttachBtn.addEventListener('click', () => modalFileInput.click());

  modalFileInput.addEventListener('change', async () => {
    const files = [...modalFileInput.files];
    modalFileInput.value = '';
    if (!files.length || editingId === null) return;
    for (const file of files) {
      const result = await uploadFile(editingId, file);
      if (result && result.error) {
        alert(result.error);
      } else if (result) {
        modalAttachments.push(result);
      }
    }
    renderModalAttachments();
  });

  function renderModalItems() {
    modalItemsEl.innerHTML = '';
    modalItems.forEach((item, idx) => {
      modalItemsEl.appendChild(buildEditableItemRow(item, idx, modalItems, renderModalItems));
    });
  }

  function addModalItemFromInput() {
    const text = modalNewItem.value.trim();
    if (!text) return;
    modalItems.push({ text, checked: false });
    modalNewItem.value = '';
    renderModalItems();
    modalNewItem.focus();
  }

  modalNewItem.addEventListener('keydown', (e) => {
    // Zie toelichting bij composerNewItem: Android-toetsenborden geven bij
    // voorspellende tekst soms geen betrouwbare e.key='Enter' door.
    if (e.key === 'Enter' || e.keyCode === 13) {
      e.preventDefault();
      addModalItemFromInput();
    }
  });
  document.getElementById('modal-add-item-btn').addEventListener('click', addModalItemFromInput);

  let modalHistoryPushed = false;

  function openModal(note) {
    editingId = note.id;
    setModalMaximized(false);
    modalTitle.value = note.title;
    modalType = note.type;
    modalColor = note.color;
    modalTextArea.hidden = modalType === 'list';
    modalListArea.hidden = modalType !== 'list';
    modalContent.value = note.content || '';
    modalItems = JSON.parse(JSON.stringify(note.items || []));
    renderModalItems();
    modalAttachments = JSON.parse(JSON.stringify(note.attachments || []));
    renderModalAttachments();
    updateModalConvertLabel();
    modalCalendarPanel.hidden = true;
    buildColorSwatches(modalColors, modalColor, (c) => (modalColor = c));
    modalArchiveBtn.textContent = note.archived ? 'Herstellen' : 'Archiveren';
    backdrop.hidden = false;
    modalTitle.focus();

    // Op mobiel is dit venster volledig-scherm; mensen sluiten zo'n scherm
    // vaak met de terug-knop/veeggebaar van het toestel in plaats van de
    // "Sluiten"-knop. Door hier een history-state te pushen, vangen we die
    // terugnavigatie op via popstate hieronder en slaan we alsnog op, in
    // plaats van de wijziging stilletjes te verliezen.
    if (!modalHistoryPushed) {
      history.pushState({ loofModal: true }, '');
      modalHistoryPushed = true;
    }
  }

  async function closeModalAndSave(opts = {}) {
    const fromPopstate = opts.fromPopstate === true;
    if (editingId === null) {
      backdrop.hidden = true;
      return;
    }

    const payload = {
      id: editingId,
      title: modalTitle.value,
      content: modalContent.value,
      type: modalType,
      items: modalItems,
      color: modalColor,
    };

    // Sluit meteen — niet wachten op de server. Bij een tragere verbinding
    // voelde het venster anders aan alsof het vastliep. De opslag zelf
    // gebeurt hierna op de achtergrond.
    backdrop.hidden = true;
    editingId = null;
    if (modalHistoryPushed) {
      modalHistoryPushed = false;
      // Alleen zelf terugnavigeren als we NIET al door popstate (de
      // terug-knop) hierheen zijn gekomen — anders ontstaat een lus.
      if (!fromPopstate) history.back();
    }

    try {
      const result = await api('update', payload, { keepalive: true });
      if (result && result.error) alert('Opslaan is niet gelukt: ' + result.error);
    } finally {
      loadNotes();
    }
  }

  window.addEventListener('popstate', () => {
    if (!backdrop.hidden) {
      closeModalAndSave({ fromPopstate: true });
    }
  });

  document.getElementById('modal-close').addEventListener('click', () => closeModalAndSave());
  backdrop.addEventListener('click', (e) => { if (e.target === backdrop) closeModalAndSave(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !backdrop.hidden) closeModalAndSave(); });

  modalArchiveBtn.addEventListener('click', async () => {
    await api('toggle_archive', { id: editingId }, { keepalive: true });
    backdrop.hidden = true;
    editingId = null;
    loadNotes();
  });

  modalDeleteBtn.addEventListener('click', async () => {
    if (confirm('Deze notitie definitief verwijderen?')) {
      await api('delete', { id: editingId }, { keepalive: true });
      backdrop.hidden = true;
      editingId = null;
      loadNotes();
    }
  });

  // ---------------- Zoeken & archiefweergave ----------------
  searchInput.addEventListener('input', render);
  archiveBtn.addEventListener('click', () => {
    viewingArchive = !viewingArchive;
    loadNotes();
  });

  (async () => {
    await loadPages();
    loadNotes();
  })();
})();
