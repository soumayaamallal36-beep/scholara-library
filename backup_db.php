<?php
// 1. Configuration dyal Connexion l-Base de données
$host     = "localhost";
$username = "root";
$password = ""; 
$dbname   = "scholara_db"; 

$backup_dir = "backups/";

if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

// 2. Traitement dyal Génération Backup
if (isset($_POST['generate_backup'])) {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("Connexion foirée: " . $conn->connect_error);
    }
    
    $tables = [];
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0]; 
    }
    
    $sql_dump = "-- Scholara Database Backup\n";
    $sql_dump .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
    
    foreach ($tables as $table) {
        $res = $conn->query("SHOW CREATE TABLE `$table`");
        if ($res) {
            $row = $res->fetch_row();
            $sql_dump .= "\n\n" . $row[1] . ";\n\n";
        }
        
        $res = $conn->query("SELECT * FROM `$table`");
        if ($res) {
            while ($row_data = $res->fetch_assoc()) {
                $sql_dump .= "INSERT INTO `$table` VALUES(";
                $fields = [];
                foreach ($row_data as $val) {
                    if (is_null($val)) {
                        $fields[] = "NULL";
                    } else {
                        $fields[] = "'" . $conn->real_escape_string($val) . "'";
                    }
                }
                $sql_dump .= implode(",", $fields) . ");\n";
            }
        }
    }
    
    $file_name = "backup_scholara_" . date('d-m-Y_H-i-s') . ".sql";
    $file_path = $backup_dir . $file_name;
    
    if (file_put_contents($file_path, $sql_dump)) {
        $msg = "La sauvegarde a été générée avec succès !";
        $msg_type = "success";
    } else {
        $msg = "Erreur lors de la génération de la sauvegarde.";
        $msg_type = "danger";
    }
    $conn->close();
}

// 3. Traitement dyal l-Action "Supprimer"
if (isset($_GET['delete'])) {
    $file_to_delete = $backup_dir . basename($_GET['delete']);
    if (file_exists($file_to_delete)) {
        unlink($file_to_delete);
        header("Location: backup_db.php?status=deleted");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scholara - Sauvegarde Admin</title>
    
    <!-- Hna fin ghadi n-chargew Bootstrap s7i7 m3a FontAwesome -->
    <link rel="stylesheet" href="https://jsdelivr.net">
<link rel="stylesheet" href="https://cloudflare.com">
    
    <style>
        :root {
            --bg-main: #f3f4f6;
            --sidebar-width: 260px;
            --primary-color: #1e293b;
            --accent-blue: #4f46e5;
            --accent-green: #10b981;
        }

        body { 
            background-color: var(--bg-main); 
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #334155;
            margin: 0;
            padding: 0;
        }

        .wrapper {
            display: flex;
            width: 100%;
        }

        /* Hada kiy-7mi l-mou7tawa d l-page i-gadd blaset l-sidebar 3la l-isrt */
        #content {
            flex: 1;
            padding: 40px;
            margin-left: var(--sidebar-width); 
            min-height: 100vh;
        }

        /* Pro Dashboard Card Style */
        .pro-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px 0 rgba(0, 0, 0, 0.03);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .pro-header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 24px 30px;
        }

        .pro-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pro-subtitle {
            font-size: 0.875rem;
            color: #64748b;
            margin-top: 4px;
        }

        .pro-body {
            padding: 30px;
        }

        /* Clean Modern Buttons */
        .btn-generate {
            background-color: var(--accent-blue);
            color: white;
            font-weight: 600;
            font-size: 0.95rem;
            padding: 12px 28px;
            border-radius: 8px;
            border: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
        }

        .btn-generate:hover {
            background-color: #4338ca;
            transform: translateY(-1px);
            color: white;
        }

        /* Clean Table Style */
        .custom-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .custom-table th {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 14px 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        .custom-table td {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
            color: #334155;
        }

        .custom-table tr:hover {
            background-color: #f8fafc;
        }

        .file-name {
            font-weight: 600;
            color: #0f172a;
        }

        .badge-size-pro {
            background-color: #e0f2fe;
            color: #0369a1;
            font-weight: 600;
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 6px;
            display: inline-block;
        }

        /* Custom styling for Actions links */
        .action-link-download {
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            margin-right: 15px;
            transition: color 0.2s;
        }
        .action-link-download:hover { color: #312e81; text-decoration: underline; }

        .action-link-delete {
            color: #ef4444;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            transition: color 0.2s;
        }
        .action-link-delete:hover { color: #991b1b; text-decoration: underline; }

        @media (max-width: 992px) {
            #content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

<div class="wrapper">
    
    <!-- 1. Navigation Sidebar Component -->
    <?php include("sidebaree.php"); ?>

    <!-- 2. Main content block -->
    <div id="content">
        
        <!-- Main Card Section -->
        <div class="pro-card">
            <div class="pro-header d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="pro-title"><i class="fa-solid fa-database text-primary"></i> Sauvegarde de la Base de Données</h1>
                    <p class="pro-subtitle">Gestion de l'intégrité et de la sécurité des informations du système Scholara</p>
                </div>
                <div>
                    <span class="badge bg-dark rounded-pill py-2 px-3 fw-semibold">Espace Admin</span>
                </div>
            </div>
            
            <div class="pro-body">
                
                <!-- Feedback Systems -->
                <?php if(isset($msg)): ?>
                    <div class="alert alert-<?= $msg_type ?> border-0 shadow-sm rounded-3 p-3 mb-4" role="alert">
                        <i class="fa-solid <?= $msg_type == 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?> me-2"></i> <?= $msg ?>
                    </div>
                <?php endif; ?>
                <?php if(isset($_GET['status']) && $_GET['status'] == 'deleted'): ?>
                    <div class="alert alert-warning border-0 shadow-sm rounded-3 p-3 mb-4" role="alert">
                        <i class="fa-solid fa-trash-can me-2"></i> Archive supprimée définitivement de l'espace de stockage.
                    </div>
                <?php endif; ?>

                <!-- Execution Area -->
                <div class="p-4 rounded-3 text-center" style="background-color: #f8fafc; border: 1px dashed #cbd5e1;">
                    <form method="POST" action="">
                        <button type="submit" name="generate_backup" class="btn-generate">
                            <i class="fa-solid fa-plus-circle me-2"></i> Créer une nouvelle archive (.sql)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- History/Log Card -->
        <div class="pro-card">
            <div class="pro-header">
                <h2 class="pro-title" style="font-size: 1.1rem;"><i class="fa-solid fa-clock-rotate-left text-secondary"></i> Historique des points de restauration</h2>
            </div>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Nom complet de l'archive</th>
                            <th>Taille</th>
                            <th>Date d'enregistrement</th>
                            <th class="text-center" style="width: 220px;">Actions disponibles</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $files = glob($backup_dir . "*.sql");
                        
                        if (empty($files)) {
                            echo '<tr><td colspan="4" class="text-center p-5 text-muted"><i class="fa-regular fa-folder-open fa-2x mb-2 d-block"></i>Aucune sauvegarde disponible sur le serveur local.</td></tr>';
                        } else {
                            usort($files, function($a, $b) {
                                return filemtime($b) - filemtime($a);
                            });

                            foreach ($files as $file) {
                                $f_name = basename($file);
                                $f_size = round(filesize($file) / 1024, 2) . " KB";
                                if(filesize($file) > 1048576) {
                                    $f_size = round(filesize($file) / 1048576, 2) . " MB";
                                }
                                $f_date = date("d-m-Y à H:i:s", filemtime($file));
                                ?>
                                <tr>
                                    <td class="file-name"><i class="fa-regular fa-file-code text-indigo me-2"></i><?= $f_name ?></td>
                                    <td><span class="badge-size-pro"><?= $f_size ?></span></td>
                                    <td class="text-muted"><?= $f_date ?></td>
                                    <td class="text-center">
                                        <a href="<?= $file ?>" download class="action-link-download">
                                            <i class="fa-solid fa-download me-1"></i> Télécharger
                                        </a>
                                        <a href="backup_db.php?delete=<?= $f_name ?>" 
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement cette archive ?')" 
                                           class="action-link-delete">
                                            <i class="fa-solid fa-trash-can me-1"></i> Supprimer
                                        </a>
                                    </td>
                                </tr>
                                <?php
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Scripts bundle Bootstrap 5 -->
<script src="https://jsdelivr.net"></script>
</body>
</html>