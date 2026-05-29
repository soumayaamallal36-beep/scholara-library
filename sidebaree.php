<?php
// Function bach t-checki l-page l-7aliya o t-dir 'active' f-sidebar
$current_p = isset($_GET['p']) ? $_GET['p'] : 'dashboard';
function isActive($p, $current_p) {
    return $p === $current_p ? 'active' : '';
}
?>

<style>
    :root {
        --sidebar-bg: #0f172a; 
        --sidebar-hover: #1e293b;
        --accent-color: #4f46e5; 
        --text-dim: #94a3b8;
    }

    .admin-sidebar {
        width: 260px;
        background-color: var(--sidebar-bg);
        color: white;
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        display: flex;
        flex-direction: column;
        padding: 20px 0;
        box-shadow: 4px 0 10px rgba(0,0,0,0.1);
        z-index: 1000;
        overflow-y: auto; /* Zt hadi bach t-scrolly l-menu ila zad kbar */
    }

    /* Track (الخلفية) */
    .admin-sidebar::-webkit-scrollbar { width: 5px; }
    .admin-sidebar::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 10px; }

    .sidebar-brand {
        padding: 0 25px 30px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 22px;
        color: white;
        text-decoration: none;
    }

    .admin-nav {
        flex: 1;
        padding: 0 15px;
    }

    .nav-group-label {
        font-size: 11px;
        text-transform: uppercase;
        color: var(--text-dim);
        letter-spacing: 1px;
        padding: 20px 10px 10px;
        font-weight: 700;
    }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 15px; /* Sghrt l-padding chwiya bach i-hazo l-links kamlin */
        color: var(--text-dim);
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
        margin-bottom: 4px;
        font-size: 14px;
        font-weight: 500;
    }

    .nav-item:hover {
        background-color: var(--sidebar-hover);
        color: white;
    }

    .nav-item.active {
        background-color: var(--accent-color);
        color: white;
    }

    .sidebar-footer {
        padding: 15px;
        border-top: 1px solid rgba(255,255,255,0.05);
        margin-top: 20px;
    }

    .logout-item { color: #f87171; }
    .logout-item:hover { background-color: rgba(248, 113, 113, 0.1); color: #f87171; }
</style>

<div class="admin-sidebar">
    <a href="admin.php" class="sidebar-brand">
        <div style="background: var(--accent-color); width: 35px; height: 35px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">S</div>
        <span>Scholara</span>
    </a>

    <nav class="admin-nav">
        <div class="nav-group-label">Principal</div>
        <a href="admin.php?p=dashboard" class="nav-item <?= isActive('dashboard', $current_p) ?>">
            <span>🏠</span> Tableau de bord
        </a>

        <div class="nav-group-label">Gestion</div>
        <a href="admin.php?p=books" class="nav-item <?= isActive('books', $current_p) ?>">
            <span>📚</span> Livres
        </a>
        <a href="auteurs.php?p=authors" class="nav-item <?= isActive('authors', $current_p) ?>">
            <span>✍️</span> Auteurs
        </a>
        <a href="admin.php?p=users" class="nav-item <?= isActive('users', $current_p) ?>">
            <span>👥</span> Utilisateurs
        </a>

        <div class="nav-group-label">Contenu</div>
        <a href="admin_reviews.php?p=reviews" class="nav-item <?= isActive('reviews', $current_p) ?>">
            <span>💬</span> Modération Avis
        </a>
        <a href="admin_categories.php?p=categories" class="nav-item <?= isActive('categories', $current_p) ?>">
            <span>📁</span> Catégories
        </a>
        

        <div class="nav-group-label">Communication</div>
        <a href="admin_contacts.php?p=newsletter" class="nav-item <?= isActive('newsletter', $current_p) ?>">
            <span>📧</span> Newsletter
        </a>

        
        <a href="backup_db.php?p=backup" class="nav-item <?= isActive('backup', $current_p) ?>">
            <span>💾</span> Sauvegarde DB
        </a>
        <a href="admin_settings.php?p=settings" class="nav-item <?= isActive('settings', $current_p) ?>">
            <span>⚙️</span> Paramètres Site
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="index.php" class="nav-item">
            <span>🌐</span> Retour au site
        </a>
        <a href="deconnexion.php" class="nav-item logout-item">
            <span>🚪</span> Déconnexion
        </a>
    </div>
</div>