<?php
require_once 'config.php';
session_start();

// 1. Traitement des actions rapides dyal la modération (Valider / Ignorer)
$action_message = "";
$message_type = "success";

if (isset($_GET['action']) && isset($_GET['id'])) {
    $report_id = (int)$_GET['id'];
    $act = $_GET['action'];

    if ($act === 'valider') {
        $stmt = $pdo->prepare("UPDATE reports SET status = 'Traité' WHERE id = ?");
        $stmt->execute([$report_id]);
        $action_message = "Le contenu signalé #$report_id a été traité et corrigé avec succès.";
        $message_type = "success";
    } 
    elseif ($act === 'ignorer') {
        $stmt = $pdo->prepare("UPDATE reports SET status = 'Rejeté' WHERE id = ?");
        $stmt->execute([$report_id]);
        $action_message = "Le signalement #$report_id a été marqué comme rejeté (Faux rapport).";
        $message_type = "danger";
    }
}

// 2. Statistiques rapides dyal l-file d'attente
$count_attente = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'En attente'")->fetchColumn();

// 3. Récupérer tous les signalements saredhom l-users mn l-front (LEFT JOIN users)
$query = $pdo->query("
    SELECT r.*, u.nom_complet AS user_real_name 
    FROM reports r 
    LEFT JOIN users u ON r.user_id = u.id 
    ORDER BY r.id DESC
");
$reports = $query->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ScholarA — Espace Modération des Signalements</title>
    <link rel="stylesheet" href="https://cloudflare.com">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background-color: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        
        .main-content { flex: 1; padding: 40px; margin-left: 260px; background-color: #f8fafc; min-width: 0; }
        .header-section { border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 30px; }
        .header-title h1 { font-size: 28px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 12px; }
        .header-title p { color: #64748b; font-size: 14px; margin-top: 5px; }
        
        .card { background: white; padding: 30px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.01); width: 100%; }
        .card-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: #0f172a; display: flex; align-items: center; gap: 10px; }
        
        .table-responsive { overflow-x: auto; width: 100%; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { background-color: #f1f5f9; padding: 14px 18px; font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b; border-bottom: 2px solid #e2e8f0; }
        .data-table td { padding: 16px 18px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #334155; vertical-align: middle; }
        .data-table tr:hover { background-color: #f8fafc; }
        
        .badge-type { font-size: 11px; font-weight: 700; padding: 4px 8px; border-radius: 6px; text-transform: uppercase; }
        .type-livre { background-color: #eff6ff; color: #2563eb; }
        .type-commentaire { background-color: #f5f5f4; color: #44403c; }
        .type-auteur { background-color: #fdf2f8; color: #db2777; }

        .badge-status { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-attente { background-color: #fef3c7; color: #b45309; }
        .status-traite { background-color: #d1fae5; color: #065f46; }
        .status-rejete { background-color: #fee2e2; color: #9f1239; }

        .target-text { font-weight: 600; color: #0f172a; max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .reporter-info { display: flex; align-items: center; gap: 10px; font-weight: 600; color: #0f172a; }
        .reporter-avatar { width: 32px; height: 32px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #475569; }

        .actions-cell { display: flex; gap: 8px; justify-content: flex-end; }
        .action-btn { padding: 8px 14px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; border-radius: 8px; border: none; cursor: pointer; text-decoration: none; transition: background 0.2s; }
        .btn-view { color: #2563eb; background-color: #eff6ff; }
        .btn-view:hover { background-color: #dbeafe; }
        .btn-approve { color: #059669; background-color: #ecfdf5; }
        .btn-approve:hover { background-color: #d1fae5; }
        .btn-dismiss { color: #dc2626; background-color: #fef2f2; }
        .btn-dismiss:hover { background-color: #fee2e2; }
        
        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 25px; font-size: 14px; font-weight: 500; }
        .alert-success { background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .alert-danger { background-color: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; }
    </style>
</head>
<body>

    <!-- SIDEBAR ADMIN -->
    <?php include 'sidebaree.php'; ?>

    <main class="main-content">
        <header class="header-section">
            <div class="header-title">
                <h1><i class="fa-solid fa-shield-halved" style="color: #dc2626;"></i> Console de Modération des Signalements</h1>
                <p>Espace Admin — Consulter et traiter les incidents, liens morts ou abus partagés par les utilisateurs f-front site [ix].</p>
            </div>
        </header>

        <!-- ALERTS FEEDBACK -->
        <?php if (!empty($action_message)): ?>
            <div class="alert <?php echo $message_type === 'success' ? 'alert-success' : 'alert-danger'; ?>">
                <i class="fa-solid <?php echo $message_type === 'success' ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i> 
                <span><?php echo $action_message; ?></span>
            </div>
        <?php endif; ?>

        <!-- TABLEAU DES SIGNALEMENTS REÇUS -->
        <div class="card">
            <div class="card-title">
                <i class="fa-solid fa-list-check" style="color: #64748b;"></i> 
                File d'attente globale (<?php echo $count_attente; ?> tickets en attente)
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User (Reporter)</th>
                            <th>Type d'abus</th>
                            <th>Nature du problème (Détails)</th>
                            <th>Élément concerné</th>
                            <th>Statut</th>
                            <th style="text-align: right;">Décisions Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($reports) == 0): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #94a3b8; padding: 50px 0;">
                                    <i class="fa-solid fa-face-smile-beam" style="font-size: 36px; margin-bottom: 12px; display: block; color: #10b981;"></i>
                                    Aucun signalement reçu ! La plateforme ScholarA est 100% stable.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report): ?>
                                <?php 
                                    $real_name = isset($report['user_real_name']) ? $report['user_real_name'] : 'Utilisateur';
                                    $avatar_txt = strtoupper(substr($real_name, 0, 2));
                                ?>
                                <tr>
                                    <!-- User -->
                                    <td>
                                        <div class="reporter-info">
                                            <div class="reporter-avatar"><?php echo $avatar_txt; ?></div>
                                            <span><?php echo htmlspecialchars($real_name); ?></span>
                                        </div>
                                    </td>
                                    
                                    <!-- Type badged dynamic -->
                                    <td>
                                        <?php 
                                        $t = $report['content_type'];
                                        $class = ($t === 'Livre') ? 'type-livre' : (($t === 'Auteur') ? 'type-auteur' : 'type-commentaire');
                                        echo "<span class='badge-type $class'>$t</span>";
                                        ?>
                                    </td>
                                    
                                    <!-- Motif -->
                                    <td style="font-weight: 500; color: #0f172a;">
                                        <?php echo htmlspecialchars($report['motif']); ?>
                                    </td>
                                    
                                    <!-- Target Name -->
                                    <td>
                                        <div class="target-text" title="<?php echo htmlspecialchars($report['target_name']); ?>">
                                            <?php echo htmlspecialchars($report['target_name']); ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Status -->
                                    <td>
                                        <?php if ($report['status'] === 'En attente'): ?>
                                            <span class="badge-status status-attente">🟡 En attente</span>
                                        <?php elseif ($report['status'] === 'Traité'): ?>
                                            <span class="badge-status status-traite">🟢 Traité</span>
                                        <?php else: ?>
                                            <span class="badge-status status-rejete">🔴 Rejeté</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Actions quick decisions -->
                                    <td>
                                        <div class="actions-cell">
                                            <?php if ($report['status'] === 'En attente'): ?>
                                                <!-- Inspecter dynamic -->
                                                <a href="<?php echo $report['content_type'] === 'Livre' ? 'modifier_livre.php?id='.$report['target_id'] : '#'; ?>" class="action-btn btn-view" title="Inspecter l'erreur"><i class="fa-solid fa-eye"></i> Inspecter</a>
                                                <a href="signalements.php?action=valider&id=<?php echo $report['id']; ?>" class="action-btn btn-approve" title="Marquer comme résolu"><i class="fa-solid fa-check"></i> Accorder</a>
                                                <a href="signalements.php?action=ignorer&id=<?php echo $report['id']; ?>" class="action-btn btn-dismiss" title="Ignorer le rapport"><i class="fa-solid fa-xmark"></i></a>
                                            <?php else: ?>
                                                <span style="font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; padding-right:12px;">Résolu</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>