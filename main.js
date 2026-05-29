// ═══════════════════════════════════════════════════
//  SCHOLARA v2 — js/main.js
//  Fonctions partagées + Recherche avancée
// ═══════════════════════════════════════════════════

/* ── TOAST ── */
let toastTimeout;
function toast(msg, type = 'default') {
  const t = document.getElementById('toast');
  if (!t) return;
  const icons  = { success:'✅', error:'❌', warning:'⚠️', info:'ℹ️', default:'💡' };
  const ico = (msg.match(/^([\p{Emoji_Presentation}\p{Extended_Pictographic}])/u)||[])[1] || icons[type];
  document.getElementById('t-icon').textContent = ico;
  document.getElementById('t-msg').textContent  = msg.replace(/^[\p{Emoji_Presentation}\p{Extended_Pictographic}]\s*/u, '');
  t.classList.add('show');
  clearTimeout(toastTimeout);
  toastTimeout = setTimeout(() => t.classList.remove('show'), 3200);
}

/* ── MODAL ── */
function openModal(b) {
  const overlay  = document.getElementById('overlay');
  const modalBox = document.getElementById('modal-box');
  if (!overlay || !modalBox) return;
  modalBox.innerHTML = `
    <div class="modal-book-header">
      <div class="modal-thumb">
        <div class="book-thumb-inner" style="background:linear-gradient(160deg,${b.bg},color-mix(in srgb,${b.bg} 65%,black));height:100%;">
          <div class="book-thumb-title" style="font-size:11px;">${b.title}</div>
          <div class="book-thumb-author" style="font-size:9px;">${b.author}</div>
        </div>
      </div>
      <div class="modal-info">
        <h2>${b.title}</h2>
        <div class="modal-author">${b.author}</div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
          ${(b.tags||[]).map(t=>`<span style="font-size:10px;padding:2px 8px;border-radius:20px;background:var(--indigo-lt);color:var(--indigo);">${t}</span>`).join('')}
        </div>
        <div class="modal-stars">${b.rating}</div>
        <div style="font-size:11px;color:var(--muted);margin-top:4px;">${b.pages||''} · ${b.genre}</div>
      </div>
    </div>
    <p class="modal-desc">${b.desc || 'Aucune description disponible.'}</p>
    <div class="modal-actions">
      <button class="btn btn-primary" id="modal-read-btn">📖 Lire maintenant</button>
      <button class="btn btn-outline" onclick="toast('⭐ Ajouté aux favoris !','success')">⭐ Favoris</button>
      <button class="btn btn-outline" onclick="toast('📤 Lien copié !','success')">📤 Partager</button>
      <button class="btn btn-ghost" onclick="closeModal()">Fermer</button>
    </div>`;
  overlay.classList.add('open');
  document.getElementById('modal-read-btn').onclick = () => {
    window.location.href = 'book_details.php?id=' + (b.id || 1);
  };
}
function closeModal(e) {
  const ov = document.getElementById('overlay');
  if (!e || e.target === ov) ov?.classList.remove('open');
}

/* ── BOOK CARD ── */
function makeCard(b) {
  const el = document.createElement('div');
  el.className = 'book-card';
  let prog = '';
  if (b.progress > 0 && b.progress < 100) {
    prog = `<div class="book-progress-bar"><div class="book-progress-fill" style="width:${b.progress}%"></div></div>`;
  }
  el.innerHTML = `
    <div class="book-thumb">
      <div class="book-thumb-inner" style="background:linear-gradient(160deg,${b.bg} 0%,color-mix(in srgb,${b.bg} 65%,black) 100%);">
        <span class="book-sticker ${b.sticker||''}">${b.stickerTxt||''}</span>
        <div class="book-thumb-title">${b.title}</div>
        <div class="book-thumb-author">${b.author}</div>
        <div class="book-actions-hover">
          <button class="quick-act" onclick="event.stopPropagation();window.location.href='lecture.php?id=${b.id}'">📖 Lire</button>
          <button class="quick-act" onclick="event.stopPropagation();toast('⭐ Ajouté !','success')">⭐</button>
        </div>
      </div>
    </div>
    ${prog}
    <div class="book-name">${b.title}</div>
    <div class="book-by">${b.author}</div>
    <div class="book-meta"><span>${b.rating||''}</span><span class="dot"></span><span>${b.genre||''}</span></div>`;
  el.onclick = () => openModal(b);
  return el;
}

function fillGrid(id, books) {
  const g = document.getElementById(id);
  if (!g) return;
  g.innerHTML = '';
  if (!books.length) {
    g.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--muted);">
      <div style="font-size:32px;margin-bottom:10px;">📭</div>
      <div style="font-size:14px;font-weight:600;">Aucun livre trouvé</div>
      <div style="font-size:12px;margin-top:4px;">Essayez d'autres termes de recherche</div>
    </div>`;
    return;
  }
  books.forEach(b => g.appendChild(makeCard(b)));
}

/* ═══════════════════════════════════════════════════
   RECHERCHE AVANCÉE (inspirée novbook.net)
   - Suggestions en temps réel
   - Recherche par titre, auteur, genre, tag
   - Historique de recherche
   - Suggestions de catégories
═══════════════════════════════════════════════════ */
const SEARCH_HISTORY_KEY = 'scholara_search_history';

function getSearchHistory() {
  try { return JSON.parse(localStorage.getItem(SEARCH_HISTORY_KEY) || '[]'); }
  catch { return []; }
}
function saveSearchHistory(query) {
  if (!query.trim()) return;
  let h = getSearchHistory();
  h = [query, ...h.filter(q => q !== query)].slice(0, 6);
  localStorage.setItem(SEARCH_HISTORY_KEY, JSON.stringify(h));
}
function clearSearchHistory() {
  localStorage.removeItem(SEARCH_HISTORY_KEY);
  toast('🗑️ Historique effacé', 'info');
}

function initSearch(inputId, suggestionsId) {
  const input = document.getElementById(inputId);
  const sugg  = document.getElementById(suggestionsId);
  if (!input || !sugg) return;

  let debounceTimer;

  input.addEventListener('focus', () => {
    if (!input.value.trim()) showDefaultSuggestions(sugg);
    else                     showSearchSuggestions(input.value, sugg);
  });

  input.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      const q = input.value.trim();
      if (!q) showDefaultSuggestions(sugg);
      else    showSearchSuggestions(q, sugg);
    }, 200);
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      const q = input.value.trim();
      if (q) doSearch(q);
    }
    if (e.key === 'Escape') hideSuggestions(sugg);
  });

  document.addEventListener('click', (e) => {
    if (!input.contains(e.target) && !sugg.contains(e.target)) hideSuggestions(sugg);
  });
}

function showDefaultSuggestions(sugg) {
  const history = getSearchHistory();
  const popularTags = ['Machine Learning','Algorithmique','Réseaux','Data Science','NLP','Génie logiciel'];

  let html = '';

  if (history.length) {
    html += `<div class="sugg-section-title">🕐 Recherches récentes <span onclick="clearSearchHistory();hideSuggestions(document.getElementById('search-suggestions'))" style="float:right;cursor:pointer;color:var(--indigo);font-size:10px;font-weight:600;text-transform:none;letter-spacing:0;">Effacer</span></div>`;
    history.forEach(h => {
      html += `<div class="sugg-item" onclick="selectSuggestion('${h.replace(/'/g,"\\'")}')">
        <span style="font-size:14px;opacity:0.4;">🕐</span>
        <div><div class="sugg-title">${h}</div></div>
      </div>`;
    });
  }

  html += `<div class="sugg-section-title">🔥 Recherches populaires</div>
  <div class="search-tags">
    ${popularTags.map(t => `<span class="search-tag" onclick="selectSuggestion('${t}')">${t}</span>`).join('')}
  </div>`;

  html += `<div class="sugg-section-title">📂 Catégories</div>`;
  (GENRES_DATA||[]).slice(0,4).forEach(g => {
    html += `<div class="sugg-category-item" onclick="selectSuggestion('${g.name}')">
      <span class="sugg-cat-icon">${g.icon}</span>
      <div><div style="font-size:13px;font-weight:600;">${g.name}</div>
      <div style="font-size:11px;color:var(--muted);">${g.count.toLocaleString()} ressources</div></div>
    </div>`;
  });

  sugg.innerHTML = html;
  sugg.classList.add('open');
}

function showSearchSuggestions(q, sugg) {
  const ql = q.toLowerCase();

  // Chercher dans les livres
  const matchedBooks = (typeof BOOKS !== 'undefined' ? BOOKS : [])
    .filter(b => [b.title, b.author, b.genre, ...(b.tags||[])].some(s => s.toLowerCase().includes(ql)))
    .slice(0, 4);

  // Chercher les auteurs uniques
  const authors = [...new Set((typeof BOOKS !== 'undefined' ? BOOKS : [])
    .filter(b => b.author.toLowerCase().includes(ql))
    .map(b => b.author))].slice(0, 2);

  // Chercher les genres
  const genres = (typeof GENRES_DATA !== 'undefined' ? GENRES_DATA : [])
    .filter(g => g.name.toLowerCase().includes(ql)).slice(0, 2);

  let html = '';

  if (matchedBooks.length) {
    html += `<div class="sugg-section-title">📚 Livres</div>`;
    matchedBooks.forEach(b => {
      const highlighted = b.title.replace(new RegExp(`(${q})`, 'gi'), '<strong style="color:var(--indigo)">$1</strong>');
      html += `<div class="sugg-item" onclick="selectSuggestion('${b.title.replace(/'/g,"\\'")}')">
        <div class="sugg-thumb">
          <div class="sugg-thumb-inner" style="background:linear-gradient(160deg,${b.bg},color-mix(in srgb,${b.bg} 60%,black));"></div>
        </div>
        <div>
          <div class="sugg-title">${highlighted}</div>
          <div class="sugg-meta">${b.author} · ${b.genre}</div>
        </div>
      </div>`;
    });
  }

  if (authors.length) {
    html += `<div class="sugg-section-title">✍️ Auteurs</div>`;
    const colors = ['#3b4fd8','#c8952a','#1b7a4e','#c0392b'];
    authors.forEach((a, i) => {
      const initials = a.split(' ').map(w=>w[0]).join('').slice(0,2).toUpperCase();
      html += `<div class="sugg-author-item" onclick="selectSuggestion('${a.replace(/'/g,"\\'")}')">
        <div class="sugg-author-av" style="background:${colors[i%colors.length]}">${initials}</div>
        <div><div style="font-size:13px;font-weight:600;">${a}</div><div style="font-size:11px;color:var(--muted);">Auteur</div></div>
      </div>`;
    });
  }

  if (genres.length) {
    html += `<div class="sugg-section-title">📂 Catégories</div>`;
    genres.forEach(g => {
      html += `<div class="sugg-category-item" onclick="selectSuggestion('${g.name}')">
        <span class="sugg-cat-icon">${g.icon}</span>
        <div><div style="font-size:13px;font-weight:600;">${g.name}</div>
        <div style="font-size:11px;color:var(--muted);">${g.count.toLocaleString()} ressources</div></div>
      </div>`;
    });
  }

  if (!matchedBooks.length && !authors.length && !genres.length) {
    html = `<div style="padding:20px;text-align:center;color:var(--muted);">
      <div style="font-size:24px;margin-bottom:8px;">🔍</div>
      <div style="font-size:13px;font-weight:600;">Aucun résultat pour «${q}»</div>
      <div style="font-size:12px;margin-top:4px;">Essayez un autre mot-clé</div>
    </div>`;
  } else {
    html += `<div class="sugg-footer" onclick="doSearch('${q.replace(/'/g,"\\'")}')">Voir tous les résultats pour «${q}» →</div>`;
  }

  sugg.innerHTML = html;
  sugg.classList.add('open');
}

function hideSuggestions(sugg) {
  sugg?.classList.remove('open');
}

function selectSuggestion(value) {
  const input = document.querySelector('.search-bar input');
  if (input) input.value = value;
  hideSuggestions(document.getElementById('search-suggestions'));
  doSearch(value);
}

function doSearch(query) {
  if (!query.trim()) return;
  saveSearchHistory(query);
  window.location.href = 'bibliotheque.php?search=' + encodeURIComponent(query);
}

/* ── INIT ── */
document.addEventListener('DOMContentLoaded', () => {
  initSearch('searchInput', 'search-suggestions');

  // Highlight active nav
  const page = window.location.pathname.split('/').pop();
  document.querySelectorAll('.nav-btn').forEach(a => {
    if (a.getAttribute('href') === page) a.classList.add('active');
  });

  // Drag & drop upload zone
  const zone = document.querySelector('.upload-zone');
  if (zone) {
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
      e.preventDefault(); zone.classList.remove('drag-over');
      const files = e.dataTransfer.files;
      if (files.length) toast(`📁 ${files[0].name} — Import en cours...`, 'success');
    });
  }
});