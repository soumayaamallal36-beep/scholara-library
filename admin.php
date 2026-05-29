<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'config.php';
session_start();
requireAdmin();

// Stats globales
$totalBooks = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();


$totalAnno = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();


$totalImport = $pdo->query("SELECT COUNT(*) FROM imports")->fetchColumn();

// Listes
$books = $pdo->query("SELECT b.*, u.nom_complet AS added_by_name, a.nom AS auteur_nom FROM books b LEFT JOIN users u ON u.id = b.added_by LEFT JOIN auteurs a ON a.id = b.id_auteur ORDER BY b.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$users = $pdo->query("SELECT *, (SELECT COUNT(*) FROM user_books WHERE user_id=users.id) AS nb_books FROM users ORDER BY created_at DESC")->fetchAll();

if (isset($_GET['action']) && $_GET['action'] === 'update') {
    $id = (int)$_POST['id'];
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $genre = trim($_POST['genre']);
    $description = trim($_POST['description']);

    $sql = "UPDATE books SET title = ?, author = ?, genre = ?, description = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$title, $author, $genre, $description, $id]);

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erreur update']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Administration — Scholara</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/stylee.css">
</head>
<body>
<div class="admin-wrap">
  <!-- SIDEBAR ADMIN -->
   <?php include 'sidebaree.php'; ?>

  <div class="admin-main">
    <div class="topbar">
      <h2 id="section-title" style="font-size:16px;font-weight:700;">Tableau de bord</h2>
      <div class="topbar-right"><span style="font-size:12px;color:var(--muted);">Admin : <?= e($_SESSION['user_nom']) ?></span></div>
    </div>
    <div class="content-area" id="admin-content"></div>
  </div>
</div>

<div class="overlay" id="overlay" onclick="if(event.target===this)closeModal()"><div class="modal-box" id="modal-box"></div></div>
<div class="toast" id="toast"><span id="t-icon">✅</span><span id="t-msg"></span></div>

<script>
const STATS = { books: <?= (int)$totalBooks ?>, users: <?= (int)$totalUsers ?>, anno: <?= (int)$totalAnno ?>, import: <?= (int)$totalImport ?> };
const BOOKS_DATA = <?= json_encode($books) ?>;
const USERS_DATA = <?= json_encode($users) ?>;

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function renderDashboard() {
  document.getElementById('section-title').textContent = 'Tableau de bord';
  document.getElementById('admin-content').innerHTML = `
    <div class="stats-cards">
      <div class="stat-card-admin"><div class="stat-number">${STATS.books}</div><div class="stat-number-label">📚 Livres</div></div>
      <div class="stat-card-admin"><div class="stat-number">${STATS.users}</div><div class="stat-number-label">👥 Utilisateurs</div></div>
      <div class="stat-card-admin"><div class="stat-number">${STATS.anno}</div><div class="stat-number-label">📝 Annotations</div></div>
      <div class="stat-card-admin"><div class="stat-number">${STATS.import}</div><div class="stat-number-label">📥 Imports</div></div>
    </div>
    <div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:22px;margin-bottom:20px;">
      <div style="font-weight:700;margin-bottom:14px;">📚 Derniers livres ajoutés</div>
      <table class="admin-table"><thead><tr><th>Titre</th><th>Auteur</th><th>Genre</th><th>Note</th></tr></thead><tbody>
       ${BOOKS_DATA.slice(0,5).map(b => `<tr><td><strong>${esc(b.title)}</strong></td><td>${esc(b.auteur_nom || 'Sans auteur')}</td><td>${esc(b.genre||'—')}</td><td>⭐ ${parseFloat(b.rating||0).toFixed(1)}</td></tr>`).join('')}
      </tbody></table>
    </div>
    <div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:22px;">
      <div style="font-weight:700;margin-bottom:14px;">👥 Derniers utilisateurs</div>
      <table class="admin-table"><thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Livres</th></tr></thead><tbody>
        ${USERS_DATA.slice(0,5).map(u => `<tr><td><strong>${esc(u.nom_complet)}</strong></td><td>${esc(u.email)}</td><td><span class="badge-role ${u.role==='admin'?'badge-admin':'badge-user'}">${esc(u.role)}</span></td><td>${u.nb_books}</td></tr>`).join('')}
      </tbody></table>
    </div>`;
}

function renderBooks() {
  document.getElementById('section-title').textContent = 'Gestion des livres';
  document.getElementById('admin-content').innerHTML = `
    <div style="display:flex;justify-content:space-between;margin-bottom:16px;">
      <input type="text" id="book-search" placeholder="Rechercher un livre..." oninput="filterBooks()" style="padding:9px 14px;border:1.5px solid var(--border2);border-radius:var(--r);width:300px;">
     <a href="ajoute.php" class="btn btn-primary" style="text-decoration: none;">+ Ajouter un livre</a>
    </div>
    <table class="admin-table" id="books-table"><thead><tr><th>Titre</th><th>Auteur</th><th>Genre</th><th>Note</th><th>Actions</th></tr></thead><tbody>
      ${BOOKS_DATA.map(b => `<tr data-title="${esc(b.title).toLowerCase()}" data-author="${esc(b.auteur_nom || '').toLowerCase()}">
        <td><strong>${esc(b.title)}</strong></td>
        <td>${esc(b.auteur_nom || 'Sans auteur')}</td>
          <td>${esc(b.genre||'—')}</td>
        <td>⭐ ${parseFloat(b.rating||0).toFixed(1)}</td>
        <td>
          <button class="btn btn-primary btn-sm" onclick="window.location.href='modifier_livre.php?id=${b.id}'">✏️ Modifier</button>
          <button class="btn btn-danger btn-sm" onclick="deleteBook(${b.id}, '${esc(b.title)}')">🗑️</button>
        </td>
</td>
      </tr>`).join('')}
    </tbody></table>`;
}

function filterBooks() {
  const q = document.getElementById('book-search').value.toLowerCase();
  document.querySelectorAll('#books-table tbody tr').forEach(row => {
    const title = row.getAttribute('data-title') || '';
    const author = row.getAttribute('data-author') || '';
    row.style.display = (title.includes(q) || author.includes(q)) ? '' : 'none';
  });
}

function renderUsers() {
  document.getElementById('section-title').textContent = 'Gestion des utilisateurs';
  document.getElementById('admin-content').innerHTML = `
    <div style="display:flex;justify-content:space-between;margin-bottom:16px;">
      <input type="text" id="user-search" placeholder="Rechercher..." oninput="filterUsers(this)" style="padding:9px 14px;border:1.5px solid var(--border2);border-radius:var(--r);width:300px;">
      <span style="font-size:13px;color:var(--muted);">${USERS_DATA.length} utilisateurs</span>
    </div>
    <table class="admin-table" id="users-table"><thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Livres</th><th>Inscrit le</th><th>Actions</th></tr></thead><tbody>
      ${USERS_DATA.map(u => `<tr data-name="${esc(u.nom_complet).toLowerCase()}" data-email="${esc(u.email).toLowerCase()}">
        <td><strong>${esc(u.nom_complet)}</strong></td>
        <td>${esc(u.email)}</td>
        <td><span class="badge-role ${u.role==='admin'?'badge-admin':'badge-user'}">${esc(u.role)}</span></td>
        <td>${u.nb_books}</td>
        <td>${u.created_at ? u.created_at.split(' ')[0] : '—'}</td>
		
        <td><button class="btn btn-danger btn-sm" onclick="deleteUser(${u.id},'${esc(u.nom_complet)}')">🗑️</button></td>
      </tr>`).join('')}
    </tbody></table>`;
}

function filterUsers(input) {
  const q = input.value.toLowerCase();
  document.querySelectorAll('#users-table tbody tr').forEach(row => {
    const name = row.getAttribute('data-name') || '';
    const email = row.getAttribute('data-email') || '';
    row.style.display = (name.includes(q) || email.includes(q)) ? '' : 'none';
  });
}

function renderImports() {
  document.getElementById('section-title').textContent = 'Imports';
  document.getElementById('admin-content').innerHTML = `<div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:24px;"><p style="text-align:center;padding:40px;">Statistiques d'imports : <strong>${STATS.import}</strong> fichiers importés au total.</p></div>`;
}

function addBookModal() {
  document.getElementById('overlay').classList.add('open');
  document.getElementById('modal-box').innerHTML = `
    <h2>📚 Ajouter un livre</h2>
    <div class="form-group"><label>Titre</label><input type="text" id="nb-title" placeholder="Titre du livre"></div>
    <div class="form-group"><label>Auteur</label><input type="text" id="nb-author" placeholder="Auteur(s)"></div>
    <div class="form-group"><label>Genre (catégorie)</label>
      <select id="nb-genre">
        <?php
        $cats = $pdo->query("SELECT name FROM categories ORDER BY name")->fetchAll();
        foreach ($cats as $cat) echo '<option value="'.htmlspecialchars($cat['name']).'">'.htmlspecialchars($cat['name']).'</option>';
        ?>
      </select>
    </div>
    <div class="form-group"><label>Description</label><textarea id="nb-desc" placeholder="Résumé..."></textarea></div>
    <div class="form-group"><label>Couleur couverture (si pas d'image)</label><input type="color" id="nb-color" value="#1e1b4b"></div>
    <div class="form-group"><label>Image de couverture (fichier)</label><input type="file" id="nb-cover" accept="image/*"></div>
    <div class="form-group"><label>Lien externe (ex: novbook.net)</label><input type="text" id="nb-external-url" placeholder="https://..."></div>
    <div class="form-group"><label>Lien de téléchargement (PDF)</label><input type="text" id="nb-download-link" placeholder="https://..."></div>
    <div style="display:flex;gap:10px;margin-top:20px;">
      <button class="btn btn-primary" id="btn-submit-book" onclick="submitNewBook()">Ajouter</button>
      <button class="btn btn-ghost" onclick="closeModal()">Annuler</button>
    </div>`;
}

async function submitNewBook() {
  const btn = document.getElementById('btn-submit-book');
  const title = document.getElementById('nb-title').value.trim();
  const author = document.getElementById('nb-author').value.trim();
  
  if (!title || !author) { alert('❌ Titre et auteur requis'); return; }

  btn.disabled = true;
  btn.textContent = "Envoi...";

  const formData = new FormData();
  formData.append('title', title);
  formData.append('author', author);
  formData.append('genre', document.getElementById('nb-genre').value);
  formData.append('description', document.getElementById('nb-desc').value.trim());
  formData.append('cover_color', document.getElementById('nb-color').value);
  formData.append('external_url', document.getElementById('nb-external-url').value.trim());
  formData.append('download_link', document.getElementById('nb-download-link').value.trim());
  
  const coverFile = document.getElementById('nb-cover').files[0];
  if (coverFile) formData.append('cover_image', coverFile);

  try {
    const response = await fetch('api/admin_book.php', { method: 'POST', body: formData });
    
    // --- هـنـا غانـعرفـوا لـمـشـكـل ---
    const rawText = await response.text();
    console.log("DEBUG - Réponse brute du serveur :", rawText); 

    const data = JSON.parse(rawText);

    if (data.success) {
      alert('✅ Livre ajouté !');
      location.reload(); 
    } else {
      alert('❌ Erreur: ' + data.error);
    }
  } catch (err) {
    console.error("Détail de l'erreur:", err);
    alert("Vérifie la console (F12) pour voir le message du serveur.");
  } finally {
    btn.disabled = false;
    btn.textContent = "Ajouter";
  }
}

function deleteBook(id, title) {
  if (!confirm(`Supprimer "${title}" ?`)) return;
  fetch('api/admin_book.php', {
    method: 'DELETE',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({id})
  }).then(r => r.json()).then(d => {
    if (d.success) {
      const idx = BOOKS_DATA.findIndex(b => b.id == id);
      if (idx > -1) BOOKS_DATA.splice(idx, 1);
      STATS.books--;
      renderBooks();
      toast('🗑️ Livre supprimé');
    } else {
      toast('❌ Suppression échouée');
    }
  });
}

function deleteUser(id, name) {
  if (!confirm(`Supprimer l'utilisateur "${name}" ?`)) return;
  fetch('api/admin_user.php', {
    method: 'DELETE',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({id})
  }).then(r => r.json()).then(d => {
    if (d.success) {
      const idx = USERS_DATA.findIndex(u => u.id == id);
      if (idx > -1) USERS_DATA.splice(idx, 1);
      STATS.users--;
      renderUsers();
      toast('🗑️ Utilisateur supprimé');
    } else {
      toast('❌ Suppression échouée');
    }
  });
}

function closeModal() { document.getElementById('overlay').classList.remove('open'); }

let _tt;
function toast(msg) {
  const t = document.getElementById('toast');
  const iconM = msg.match(/^([\p{Emoji_Presentation}\p{Extended_Pictographic}])/u);
  document.getElementById('t-icon').textContent = iconM ? iconM[1] : 'ℹ️';
  document.getElementById('t-msg').textContent = msg.replace(/^[\p{Emoji_Presentation}\p{Extended_Pictographic}]\s*/u,'');
  t.classList.add('show');
  clearTimeout(_tt);
  _tt = setTimeout(() => t.classList.remove('show'), 3000);
}

// Navigation
document.querySelectorAll('.admin-nav a[data-section]').forEach(a => {
  a.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('.admin-nav a').forEach(x => x.classList.remove('active'));
    a.classList.add('active');
    const s = a.dataset.section;
    if (s==='dashboard') renderDashboard();
    else if (s==='books') renderBooks();
    else if (s==='users') renderUsers();
    else if (s==='imports') renderImports();
  });
});

function openModal() {
    const overlay = document.getElementById('overlay');
    if (overlay) {
        overlay.classList.add('active');
        overlay.classList.add('open'); // Bach t-khdem m3a ga3 l-versions d CSS li derti
    }
}

function closeModal() {
    const overlay = document.getElementById('overlay');
    if (overlay) {
        overlay.classList.remove('active');
        overlay.classList.remove('open');
    }
}

function editBookModal(id) {
    // 1. كنمشيو نجيبو معلومات الكتاب من الـ API
    fetch('api/admin_book.php?action=get&id=' + id)
        .then(res => res.json())
        .then(b => {
            if(!b || b.error) {
                alert("Erreur: Impossible de charger les données du livre.");
                return;
            }

            // 2. كنفتحو الـ Modal ونعمروه
            openModal();
            document.getElementById('modal-box').innerHTML = `
                <h2 style="margin-bottom:15px;">✏️ Modifier le livre</h2>
                <form id="edit-book-form">
                    <input type="hidden" name="id" value="${b.id}">
                    
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                        <div class="form-group">
                            <label>Titre</label>
                            <input type="text" name="title" value="${b.title || ''}" required>
                        </div>
                        <div class="form-group">
                            <label>Auteur</label>
                            <input type="text" name="author" value="${b.author || ''}" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:10px;">
                        <label>Genre</label>
                        <input type="text" name="genre" value="${b.genre || ''}">
                    </div>

                    <div class="form-group" style="margin-top:10px;">
                        <label>Description</label>
                        <textarea name="description" style="height:80px; width:100%;">${b.description || ''}</textarea>
                    </div>

                    <div style="margin-top:25px; display:flex; gap:10px; justify-content:flex-end;">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <button type="button" class="btn btn-ghost" onclick="closeModal()">Annuler</button>
                    </div>
                </form>`;

            // (Submit)
            document.getElementById('edit-book-form').onsubmit = async function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                try {
                    const response = await fetch('api/admin_book.php?action=update', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    
                    if(result.success) {
                        closeModal();
                        renderBooks(); // 
                        if(typeof toast === 'function') toast('✅ Modifications enregistrées');
                    } else {
                        alert("Erreur: " + result.error);
                    }
                } catch (err) {
                    alert("Erreur lors de la sauvegarde.");
                }
            };
        });
}
renderDashboard();
function editBookModal(id) {
    // 1. Jbed l-m3loumat mn l-lista dyal l-ktoub
    const b = BOOKS_DATA.find(x => x.id == id);
    if(!b) return;

    openModal();
    document.getElementById('modal-box').innerHTML = `
        <h2 style="margin-bottom:15px;">✏️ Modifier le livre</h2>
        <form id="edit-book-form">
            <input type="hidden" name="id" value="${b.id}">
            
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                <div class="form-group">
                    <label>Titre</label>
                    <input type="text" name="title" value="${esc(b.title)}" required>
                </div>
                <div class="form-group">
                    <label>Auteur</label>
                    <input type="text" name="author" value="${esc(b.author)}" required>
                </div>
            </div>

            <div class="form-group" style="margin-top:10px;">
                <label>Genre</label>
                <input type="text" name="genre" value="${esc(b.genre)}">
            </div>

            <div class="form-group" style="margin-top:10px;">
                <label>Description</label>
                <textarea name="description" style="height:80px;">${esc(b.description)}</textarea>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-top:10px;">
                <div class="form-group">
                    <label>Couleur Couverture</label>
                    <input type="color" name="cover_color" value="${b.cover_color || '#1e1b4b'}" style="height:40px;">
                </div>
                <div class="form-group">
                    <label>Lien Externe</label>
                    <input type="text" name="external_url" value="${esc(b.external_url)}">
                </div>
            </div>

            <div class="form-group" style="margin-top:10px;">
                <label>Lien de téléchargement (PDF)</label>
                <input type="text" name="download_link" value="${esc(b.file_path)}">
            </div>

            <div style="margin-top:25px; display:flex; gap:10px; justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                <button type="button" class="btn btn-ghost" onclick="closeModal()">Annuler</button>
            </div>
        </form>
    `;

    // 2. Logic dyal l-Envoi
    document.getElementById('edit-book-form').onsubmit = async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        const res = await fetch('api/admin_book.php?action=update', { 
            method: 'POST', 
            body: formData 
        });
        const data = await res.json();
        
        if(data.success) {
            toast('✅ Modifications enregistrées !');
            setTimeout(() => location.reload(), 800);
        } else {
            toast('❌ Erreur: ' + data.error);
        }
    };
}
function renderReviews() {
  document.getElementById('section-title').textContent = 'Modération des Avis';
  document.getElementById('admin-content').innerHTML = '<p style="padding:20px;">Chargement des avis...</p>';

  fetch('api/admin_reviews.php')
    .then(r => r.json())
    .then(data => {
      if (data.length === 0) {
        document.getElementById('admin-content').innerHTML = '<div style="padding:40px;text-align:center;">✅ Aucun avis en attente de modération.</div>';
        return;
      }
      let html = `
        <table class="admin-table">
          <thead><tr><th>Livre</th><th>Utilisateur</th><th>Note</th><th>Commentaire</th><th>Actions</th></tr></thead>
          <tbody>
            ${data.map(rev => `
  <tr>
    <td>Livre ID: ${rev.book_id}</td> <!-- Blast book_title -->
    <td>User ID: ${rev.user_id}</td>   <!-- Blast user_name -->
    <td>⭐ ${rev.rating}/5</td>
    <td>${esc(rev.comment)}</td>
    <td>
      <button class="btn btn-primary btn-sm" onclick="approveReview(${rev.id})">✅</button>
      <button class="btn btn-danger btn-sm" onclick="deleteReview(${rev.id})">🗑️</button>
    </td>
  </tr>
`).join('')}
          </tbody>
        </table>`;
      document.getElementById('admin-content').innerHTML = html;
    })
    .catch(err => {
      document.getElementById('admin-content').innerHTML = '<p style="color:red;padding:20px;">Erreur : Vérifiez api/admin_reviews.php</p>';
    });
}

// --- 3. Fonctions d'Action (Approve/Delete/Edit) ---

function approveReview(id) {
    fetch('api/admin_reviews.php?action=approve', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id})
    }).then(r => r.json()).then(res => {
        if(res.success) { toast("✅ Avis approuvé !"); renderReviews(); }
    });
}

function deleteReview(id) {
    if(!confirm("Supprimer cet avis ?")) return;
    fetch('api/admin_reviews.php?action=delete', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id})
    }).then(r => r.json()).then(res => {
        if(res.success) { toast("🗑️ Avis supprimé"); renderReviews(); }
    });
}

function editBookModal(id) {
    const b = BOOKS_DATA.find(x => x.id == id);
    if(!b) return;
    openModal();
    document.getElementById('modal-box').innerHTML = `
        <h2 style="margin-bottom:15px;">✏️ Modifier le livre</h2>
        <form id="edit-book-form">
            <input type="hidden" name="id" value="${b.id}">
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                <div class="form-group"><label>Titre</label><input type="text" name="title" value="${esc(b.title)}" required></div>
                <div class="form-group"><label>Auteur</label><input type="text" name="author" value="${esc(b.author)}" required></div>
            </div>
            <div class="form-group" style="margin-top:10px;"><label>Genre</label><input type="text" name="genre" value="${esc(b.genre)}"></div>
            <div class="form-group" style="margin-top:10px;"><label>Description</label><textarea name="description" style="height:80px;">${esc(b.description)}</textarea></div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-top:10px;">
                <div class="form-group"><label>Couleur</label><input type="color" name="cover_color" value="${b.cover_color || '#1e1b4b'}" style="height:40px;"></div>
                <div class="form-group"><label>Lien</label><input type="text" name="external_url" value="${esc(b.external_url)}"></div>
            </div>
            <div style="margin-top:25px; display:flex; gap:10px; justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">Sauvegarder</button>
                <button type="button" class="btn btn-ghost" onclick="closeModal()">Annuler</button>
            </div>
        </form>`;

    document.getElementById('edit-book-form').onsubmit = async function(e) {
        e.preventDefault();
        const res = await fetch('api/admin_book.php?action=update', { method: 'POST', body: new FormData(this) });
        const data = await res.json();
        if(data.success) { toast('✅ Modifié !'); setTimeout(() => location.reload(), 800); }
    };
}

// --- 4. Navigation & Initialisation (Hada houwa li kān naqssk!) ---

document.querySelectorAll('.admin-nav a[data-section]').forEach(a => {
  a.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('.admin-nav a').forEach(x => x.classList.remove('active'));
    a.classList.add('active');
    
    const s = a.dataset.section;
    if (s === 'dashboard') renderDashboard();
    else if (s === 'books') renderBooks(); // T-akked 3ndek had l-function
    else if (s === 'users') renderUsers(); // T-akked 3ndek had l-function
    else if (s === 'reviews') renderReviews(); // Daba ghadi t-khdem!
  });
});

// Chaghél l-dashboard mlli t7ell l-page
renderDashboard();
window.addEventListener('load', function() {
    // 1. كنشوفو شنو مكتوب مورا العلامة ? فـ URL
    const urlParams = new URLSearchParams(window.location.search);
    const section = urlParams.get('p'); // كيجيب لينا dashboard أو books أو users

    // 2. كنقررو شنو نفتحو على حساب "p"
    if (section === 'books') {
        renderBooks();
    } else if (section === 'users') {
        renderUsers();
    } else {
        // إلا ما كاين والو (أو p=dashboard) كنفتحو الداشبورد
        renderDashboard();
    }

    // 3. (إضافي) باش يبقى السايدبار ملون فـ البلاصة اللي نتا فيها
    document.querySelectorAll('.nav-item').forEach(item => {
        if (item.getAttribute('href').includes('p=' + section)) {
            item.classList.add('active');
        } else if (!section && item.getAttribute('href').includes('p=dashboard')) {
            item.classList.add('active');
        } else {
            item.classList.remove('active');
        }
    });
});
</script>
</body>
</html>