<?php
// 1. Connexion à la base de données
try {
    $pdo = new PDO("mysql:host=localhost;dbname=scholara_db;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// 2. Traitement des Actions (Ajout complet avec Upload)
$action_message = "";
$message_type = "success";

if (isset($_POST['action']) && $_POST['action'] == 'ajouter') {
    $nom = htmlspecialchars($_POST['nom']);
    $nationalite = htmlspecialchars($_POST['nationalite']);
    $specialite = htmlspecialchars($_POST['specialite']);
    $date_naissance = !empty($_POST['date_naissance']) ? $_POST['date_naissance'] : null;
    $date_deces = !empty($_POST['date_deces']) ? $_POST['date_deces'] : null;
    $biographie = htmlspecialchars($_POST['biographie']);
    $photo_name = "default_avatar.png"; // Image par défaut

    // Gestion du Téléchargement de la Photo
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['photo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if (!file_exists('uploads')) { mkdir('uploads', 0777, true); }
            $photo_name = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo_name);
        }
    }
    
    if (!empty($nom)) {
        // Insertion de toutes les données importantes dans la BDD
        $stmt = $pdo->prepare("INSERT INTO auteurs (nom, nationalite, specialite, date_naissance, date_deces, biographie, photo) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nom, $nationalite, $specialite, $date_naissance, $date_deces, $biographie, $photo_name]);
        $action_message = "L'auteur <b>$nom</b> a été enregistré avec toutes ses informations !";
        $message_type = "success";
    }
}

// Action: Suppression
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    $stmt = $pdo->prepare("DELETE FROM auteurs WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: auteurs.php?status=deleted");
    exit();
}

if (isset($_GET['status']) && $_GET['status'] == 'deleted') {
    $action_message = "L'auteur a été supprimé du système.";
    $message_type = "danger";
}

// 3. Récupérer les statistiques globales
$total_query = $pdo->query("SELECT COUNT(*) FROM auteurs");
$total_auteurs = $total_query->fetchColumn();

// 4. Récupérer la liste complète avec liaison des livres
$query = $pdo->query("
    SELECT a.*, COUNT(b.id) as nb_livres 
    FROM auteurs a 
    LEFT JOIN books b ON a.id = b.id_auteur 
    GROUP BY a.id 
    ORDER BY a.id DESC
");
$auteurs = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ScholarA — Fiche Complète des Créateurs</title>
    <link rel="stylesheet" href="https://cloudflare.com">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background-color: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        
        .main-content { flex: 1; padding: 40px; margin-left: 260px; background-color: #f8fafc; min-width: 0; }
        
        /* Header section */
        .header-section { border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 30px; }
        .header-title h1 { font-size: 28px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 12px; }
        .header-title p { color: #64748b; font-size: 14px; margin-top: 5px; }
        
        /* Stats dashboard */
        .stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 15px; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .stat-blue { background: #eff6ff; color: #2563eb; }
        .stat-info p { font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: 600; }
        .stat-info h3 { font-size: 22px; font-weight: 700; color: #1e293b; }

        /* Alerts */
        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 25px; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px; }
        .alert-success { background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .alert-danger { background-color: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; }

        /* Workspace Core Layout Split */
        .workspace-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: start; }
        @media (max-width: 1250px) { .workspace-grid { grid-template-columns: 1fr; } }

        .card { background: white; padding: 25px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); }
        .card-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: #0f172a; display: flex; align-items: center; gap: 10px; }
        
        /* Forms Fields Dynamic Layout */
        .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 8px; letter-spacing: 0.5px; }
        .form-control { width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; transition: all 0.2s; background-color: #f8fafc; }
        .form-control:focus { outline: none; border-color: #2563eb; background-color: white; box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1); }
        
        .btn-submit { width: 100%; background-color: #2563eb; color: white; border: none; padding: 14px; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; }
        .btn-submit:hover { background-color: #1d4ed8; }

        /* Table Architecture */
        .table-responsive { overflow-x: auto; width: 100%; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { background-color: #f1f5f9; padding: 14px 18px; font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b; border-bottom: 2px solid #e2e8f0; }
        .data-table td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #334155; vertical-align: middle; }
        .data-table tr:hover { background-color: #f8fafc; }
        
        /* Inner cells components */
        .author-profile { display: flex; align-items: center; gap: 12px; }
        .author-avatar-img { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0; }
        .author-info-block .name { font-weight: 600; color: #0f172a; display: block; }
        .author-info-block .spec { font-size: 11px; color: #2563eb; font-weight: 600; background: #eff6ff; padding: 1px 6px; border-radius: 4px; display: inline-block; margin-top: 3px; }
        
        .dates-text { font-size: 12px; color: #64748b; font-weight: 500; }
        .nat-badge { display: inline-flex; align-items: center; gap: 6px; font-weight: 500; }
        .book-counter { background: #f1f5f9; color: #1e293b; padding: 4px 10px; border-radius: 20px; font-weight: 700; font-size: 12px; }
        .bio-summary { color: #64748b; font-size: 13px; max-w: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .actions-cell { display: flex; gap: 6px; justify-content: flex-end; }
        .action-btn { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; border-radius: 8px; border: none; cursor: pointer; text-decoration: none; }
        .btn-edit { color: #2563eb; background-color: #eff6ff; }
        .btn-delete { color: #dc2626; background-color: #fef2f2; }
    </style>
</head>
<body>

    <!-- ========================================== -->
    <!-- 1. SIDEBAR CALL                            -->
    <!-- ========================================== -->
    <?php include 'sidebaree.php'; ?>

    <!-- ========================================== -->
    <!-- 2. MAIN WORKSPACE CONTENT PANEL            -->
    <!-- ========================================== -->
    <main class="main-content">
        
        <header class="header-section">
            <div class="header-title">
                <h1><i class="fa-solid fa-address-card" style="color: #2563eb;"></i> Profils Complets des Auteurs</h1>
                <p>Système d'intégrité de ScholarA — Enregistrement exhaustif des informations d'écrivains.</p>
            </div>
        </header>

        <!-- STATS BAR -->
        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-blue"><i class="fa-solid fa-users"></i></div>
                <div class="stat-info">
                    <p>Total Créateurs Enregistrés</p>
                    <h3><?php echo $total_auteurs; ?> auteurs</h3>
                </div>
            </div>
        </section>

        <!-- ALERTS INTERACTION -->
        <?php if (!empty($action_message)): ?>
            <div class="alert <?php echo $message_type == 'success' ? 'alert-success' : 'alert-danger'; ?>">
                <i class="fa-solid <?php echo $message_type == 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'; ?>"></i>
                <span><?php echo $action_message; ?></span>
            </div>
        <?php endif; ?>

        <!-- WORKSPACE GRID SPLIT -->
        <div class="workspace-grid">
            
            <!-- FORMULAIRE COMPLET D'AJOUT -->
            <div class="card">
                <div class="card-title">
                    <i class="fa-solid fa-square-plus" style="color: #2563eb;"></i> Formulaire d'Enregistrement
                </div>
                <form action="auteurs.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="ajouter">
                    
                    <div class="form-group">
                        <label>Nom complet d'auteur *</label>
                        <input type="text" name="nom" required placeholder="Ex: Gibran Khalil Gibran" class="form-control">
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Nationalité</label>
                            <input type="text" name="nationalite" placeholder="Ex: Libanaise" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Spécialité / Genre</label>
                            <input type="text" name="specialite" placeholder="Ex: Philosophie, Poésie" class="form-control">
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Date de Naissance</label>
                            <input type="date" name="date_naissance" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Date de Décès <span style="color:#94a3b8; font-size:10px;">(Optionnel)</span></label>
                            <input type="date" name="date_deces" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Biographie Complète</label>
                        <textarea name="biographie" rows="5" placeholder="Parcours littéraire, récompenses, vie de l'écrivain..." class="form-control" style="resize: vertical;"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Photo de Profil de l'auteur</label>
                        <input type="file" name="photo" class="form-control" style="padding: 7px;">
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fa-solid fa-check-double"></i> Sauvegarder la Fiche Auteur
                    </button>
                </form>
            </div>

            <!-- TABLEAU D'AFFICHAGE COMPLET -->
            <div class="card">
                <div class="card-title">
                    <i class="fa-solid fa-database" style="color: #64748b;"></i> Registre exhaustif des créateurs
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Identité & Genre</th>
                                <th>Origine</th>
                                <th>Dates (Vie)</th>
                                <th>Bio Summary</th>
                                <th style="text-align: center;">Livres</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($auteurs) == 0): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #94a3b8; padding: 40px 0;">
                                        Aucun auteur complet trouvé.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($auteurs as $auteur): ?>
                                    <tr>
                                        <!-- Photo + Nom + Spécialité -->
                                        <td>
                                            <div class="author-profile">
                                                <img src="<?php echo ($auteur['photo'] && file_exists('uploads/'.$auteur['photo'])) ? 'uploads/'.$auteur['photo'] : 'https://flaticon.com'; ?>" class="author-avatar-img" alt="Avatar">
                                                <div class="author-info-block">
                                                    <span class="name"><?php echo htmlspecialchars($auteur['nom']); ?></span>
                                                    <span class="spec"><?php echo htmlspecialchars($auteur['specialite']) ?: 'Général'; ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Origine -->
                                        <td>
                                            <div class="nat-badge">
                                                <span><?php 
                                                    $n = strtolower($auteur['nationalite']);
                                                    if(strpos($n,'maroc')!==false)echo'🇲🇦'; elseif(strpos($n,'fran')!==false)echo'🇫🇷'; elseif(strpos($n,'liban')!==false)echo'🇱🇧'; elseif(strpos($n,'egyp')!==false)echo'🇪🇬'; else echo'🏳️';
                                                ?></span>
                                                <span><?php echo htmlspecialchars($auteur['nationalite']) ?: 'Inconnue'; ?></span>
                                            </div>
                                        </td>
                                        
                                        <!-- Dates de naissance et décès -->
                                        <td>
                                            <div class="dates-text">
                                                <div><i class="fa-solid fa-cake-candles" style="font-size:10px; color:#10b981;"></i> <?php echo $auteur['date_naissance'] ? date('d/m/Y', strtotime($auteur['date_naissance'])) : '---'; ?></div>
                                                <?php if(!empty($auteur['date_deces'])): ?>
                                                    <div style="margin-top:3px;"><i class="fa-solid fa-cross" style="font-size:10px; color:#ef4444;"></i> <?php echo date('d/m/Y', strtotime($auteur['date_deces'])); ?></div>
                                                <?php else: ?>
                                                    <div style="color:#10b981; font-size:11px; font-weight:600; margin-top:2px;">Vivant</div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        
                                        <!-- Bio summary -->
                                        <td>
                                            <div class="bio-summary" title="<?php echo htmlspecialchars($auteur['biographie']); ?>">
                                                <?php echo htmlspecialchars($auteur['biographie']) ?: '---'; ?>
                                            </div>
                                        </td>
                                        
                                        <!-- Liaison dynamic des Livres -->
                                        <td style="text-align: center;">
                                            <span class="book-counter"><?php echo $auteur['nb_livres']; ?> uov.</span>
                                        </td>
                                        
                                        <!-- Actions -->
                                        <td>
                                            <div class="actions-cell">
                                                <a href="modifier_auteur.php?id=<?php echo $auteur['id']; ?>" class="action-btn btn-edit"><i class="fa-solid fa-user-pen"></i></a>
                                                <a href="auteurs.php?supprimer=<?php echo $auteur['id']; ?>" onclick="return confirm('Supprimer ce profil exhaustif ?');" class="action-btn btn-delete"><i class="fa-solid fa-trash"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

</body>
</html>