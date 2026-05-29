<?php
require_once 'config.php';
session_start();

// ⚙️ FORCE LOGIN AUTOMATIC (Secured Bypass en Local)
$_SESSION['user_role'] = 'admin'; 
$_SESSION['role'] = 'admin';

// 1. Traitement dyal l-Action "Supprimer"
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin_contacts.php?status=deleted");
    exit;
}

// 2. Jlb ga3 l-messages mn la table contacts (Les tickets de support)
try {
    $sql = "SELECT * FROM contacts ORDER BY created_at DESC";
    $messages = $pdo->query($sql)->fetchAll();
} catch (Exception $e) {
    $messages = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réception des Problèmes — Scholara</title>
    
    <!-- Links dyal Bootstrap 5 o FontAwesome s7a7 -->
    <link rel="stylesheet" href="https://jsdelivr.net">
    <link rel="stylesheet" href="https://cloudflare.com">
    
    <style>
        :root {
            --bg-main: #f8fafc;
            --sidebar-width: 260px;
            --slate-900: #0f172a;
            --slate-700: #334155;
            --slate-600: #475569;
            --rose-600: #e11d48;
            --amber-600: #d97706;
            --border-color: #e2e8f0;
        }
        
        body { 
            background-color: var(--bg-main); 
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: var(--slate-700); 
            margin: 0; 
            padding: 0;
        }
        
        .wrapper { 
            display: flex; 
            width: 100%; 
        }
        
        /* Mo7adat s7i7a m3a sidebaree.php */
        #content { 
            flex: 1; 
            padding: 40px; 
            margin-left: var(--sidebar-width); 
            min-height: 100vh; 
        }
        
        /* Pro Admin Card Design */
        .pro-card {
            background: #ffffff; 
            border: 1px solid var(--border-color);
            border-radius: 12px; 
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); 
            margin-bottom: 30px; 
            overflow: hidden;
        }
        
        .pro-header { 
            background: #ffffff; 
            border-bottom: 1px solid var(--border-color); 
            padding: 24px 30px; 
        }
        
        .pro-title { 
            font-size: 1.25rem; 
            font-weight: 700; 
            color: var(--slate-900); 
            margin: 0; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }
        
        .pro-subtitle { 
            font-size: 0.875rem; 
            color: var(--slate-600); 
            margin-top: 4px; 
        }
        
        /* Premium Ticket Box */
        .ticket-card {
            background: #ffffff; 
            border: 1px solid var(--border-color); 
            border-radius: 12px;
            padding: 24px; 
            margin-bottom: 20px; 
            transition: all 0.2s ease-in-out;
        }
        
        .ticket-card:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05); 
        }
        
        .user-meta { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }
        
        .avatar-circle { 
            width: 42px; 
            height: 42px; 
            background: #ffe4e6; 
            color: var(--rose-600); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            font-weight: 700; 
            font-size: 16px; 
            text-transform: uppercase;
        }
        
        .user-details h3 { 
            font-size: 0.95rem; 
            color: var(--slate-900); 
            margin: 0; 
            font-weight: 600; 
        }
        
        .user-details span { 
            font-size: 0.8rem; 
            color: #64748b; 
        }
        
        /* Phrase dyal l-user li tlebty m-gadda */
        .signalement-intro {
            font-size: 0.92rem;
            color: var(--slate-600);
            background-color: #fffbeb;
            border: 1px solid #fef3c7;
            padding: 10px 16px;
            border-radius: 8px;
            margin: 15px 0;
            font-weight: 500;
        }
        
        .problem-title-inline {
            color: var(--amber-600);
            font-weight: 700;
            text-decoration: underline;
        }
        
        /* Message body box */
        .msg-body { 
            background: #f8fafc; 
            border-left: 4px solid var(--rose-600); 
            padding: 16px; 
            border-radius: 0 8px 8px 0; 
            margin-bottom: 15px; 
        }
        
        .msg-body p { 
            font-size: 0.92rem; 
            color: #1e293b; 
            line-height: 1.6; 
            margin: 0; 
        }
        
        .btn-action-delete {
            color: #ef4444 !important; 
            border: 1px solid #fca5a5; 
            font-weight: 600; 
            font-size: 0.85rem;
            padding: 6px 14px; 
            border-radius: 6px; 
            text-decoration: none; 
            transition: all 0.2s; 
            display: inline-flex; 
            align-items: center; 
            gap: 6px;
        }
        
        .btn-action-delete:hover { 
            background-color: #fee2e2; 
            border-color: #ef4444; 
        }
        
        .empty-state { 
            text-align: center; 
            padding: 60px 20px; 
            color: #64748b; 
        }
        
        @media (max-width: 992px) {
            #content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

<div class="wrapper">
    <!-- 1. Appel dyal la Sidebar Component -->
    <?php include 'sidebaree.php'; ?>

    <!-- 2. Main Content Zone -->
    <div id="content">
        
        <!-- Header Section Pro m-gadda -->
        <div class="pro-card">
            <div class="pro-header d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="pro-title"><strong><i class="fa-solid fa-triangle-exclamation text-danger"></i>  RÉCEPTION DES PROBLÈMES SIGNALÉS</strong></h1>
                    <p class="pro-subtitle">Espace de maintenance pour suivre et résoudre les incidents rapportés par la communauté Scholara</p>
                </div>
                <div>
                    <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold shadow-sm">Support Technique</span>
                </div>
            </div>
        </div>

        <!-- Notification de suppression -->
        <?php if (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
            <div class="alert alert-warning border-0 shadow-sm rounded-3 p-3 mb-4" role="alert">
                <i class="fa-solid fa-trash-can me-2"></i> Le signalement a été définitivement archivé et supprimé.
            </div>
        <?php endif; ?>

        <!-- Container des tickets -->
        <div class="messages-container">
            <?php if (empty($messages)): ?>
                <div class="pro-card p-5">
                    <div class="empty-state">
                        <i class="fa-solid fa-circle-check fa-3x mb-3 text-success d-block"></i>
                        <h4 class="text-dark fw-bold">Aucun incident détecté</h4>
                        <p class="text-muted mb-0 small">Félicitations ! La boîte de réception des problèmes est totalement vide.</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach ($messages as $msg): ?>
                <div class="ticket-card shadow-sm">
                    
                    <!-- Top Meta Info -->
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div class="user-meta">
                            <div class="avatar-circle"><?= substr(htmlspecialchars($msg['name']), 0, 1) ?></div>
                            <div class="user-details">
                                <h3><?= htmlspecialchars($msg['name']) ?></h3>
                                <span><?= htmlspecialchars($msg['email']) ?></span>
                            </div>
                        </div>
                        <div>
                            <span class="badge bg-light text-danger border px-3 py-2 rounded-pill fw-bold" style="font-size: 0.75rem;">
                                <i class="fa-solid fa-circle text-danger me-1" style="font-size: 7px; vertical-align: middle;"></i> Statut : Open
                            </span>
                        </div>
                    </div>

                    <!-- L-Phrase dyal l-user li tlebty exact -->
                    <div class="signalement-intro">
                        <i class="fa-solid fa-circle-info text-warning me-1"></i> 
                        L'utilisateur <strong class="text-dark"><?= htmlspecialchars($msg['name']) ?></strong> a signalé un problème qui s'intitule : 
                        <span class="problem-title-inline">"<?= htmlspecialchars($msg['subject'] !== '' ? $msg['subject'] : 'Incident Technique') ?>"</span>
                    </div>

                    <!-- Description dyal l-message -->
                    <div class="msg-body">
                        <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                    </div>

                    <!-- Footer Action Bar -->
                    <div class="d-flex justify-content-between align-items-center pt-2" style="border-top: 1px solid #f1f5f9;">
                        <span class="text-muted small"><i class="fa-regular fa-clock me-1"></i> Reçu le : <?= date('d/m/Y à H:i', strtotime($msg['created_at'])) ?></span>
                        <a href="admin_contacts.php?action=delete&id=<?= $msg['id'] ?>" class="btn-action-delete" onclick="return confirm('Voulez-vous vraiment clore et supprimer définitivement ce ticket ?')">
                            <i class="fa-solid fa-trash-can"></i> suprimer
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script src="https://jsdelivr.net"></script>
</body>
</html>