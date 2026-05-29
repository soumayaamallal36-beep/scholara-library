<?php
// (Had l-code kiy-koun da7el f-l-page d-l-ktab fine déjà 3ndek $book['id'] o $book['title'])
// Simulation dyal l-user li dâyr connexion dba (Par exemple Siham ID = 3 kima f-l-image)
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 3; 

// Traitement dyal l-envoi f-l-front direct
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'user_submit_report') {
    $u_id = (int)$_POST['user_id'];
    $b_id = (int)$_POST['book_id'];
    $b_title = htmlspecialchars($_POST['book_title']);
    $motif = htmlspecialchars($_POST['motif']);
    $details = htmlspecialchars($_POST['details']);

    // Jma3na l-motif m3a l-details bch l-admin i-qra kollchi perfectly
    $full_motif = $motif . " (" . $details . ")";

    if (!empty($motif)) {
        // Enregistrement direct f-table reports li ghadi t-ban f-l-back admin!
        $stmt_rep = $pdo->prepare("INSERT INTO reports (user_id, content_type, motif, target_name, target_id, status) VALUES (?, 'Livre', ?, ?, ?, 'En attente')");
        $stmt_rep->execute([$u_id, $full_motif, $b_title, $b_id]);
        
        echo "<script>alert('Merci ! Votre signalement a été envoyé à l\'équipe de modération.'); window.location.href='';</script>";
        exit();
    }
}
?>

<!-- =========== STYLE CSS DIAL L-POPUP POP UP (OFFLINE) =========== -->
<style>
    .btn-report-client { background-color: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; text-decoration: none; }
    .btn-report-client:hover { background-color: #fca5a5; color: #991b1b; }
    
    /* Global Modal Container */
    .report-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 9999; backdrop-filter: blur(4px); }
    .report-modal-content { background: white; padding: 30px; border-radius: 16px; width: 100%; max-width: 450px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; position: relative; animation: fadeIn 0.3s ease; }
    
    .report-modal-title { font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
    .report-close { position: absolute; top: 15px; right: 20px; font-size: 22px; color: #64748b; cursor: pointer; border: none; background: none; }
    
    .rep-form-group { margin-bottom: 15px; text-align: left; }
    .rep-form-group label { display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 6px; }
    .rep-form-control { width: 100%; padding: 11px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: #f8fafc; }
    .rep-form-control:focus { outline: none; border-color: #dc2626; background-color: white; }
    
    .btn-rep-submit { width: 100%; background-color: #dc2626; color: white; border: none; padding: 12px; border-radius: 8px; font-size: 14px; font-weight: 700; cursor: pointer; margin-top: 10px; }
    .btn-rep-submit:hover { background-color: #b91c1c; }
    
    @keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
</style>

<!-- 1. BOUTON LI GHA-I-BAN L-USER 7DA L-KTAB -->
<button class="btn-report-client" onclick="openReportModal()">
    <i class="fa-solid fa-triangle-exclamation"></i> Signaler un problème avec ce livre
</button>

<!-- 2. MODAL FORMULAIRE LI GHA-I-TLA3 POP-UP -->
<div class="report-modal" id="userReportModal">
    <div class="report-modal-content">
        <button class="report-close" onclick="closeReportModal()">&times;</button>
        
        <div class="report-modal-title">
            <i class="fa-solid fa-shield-cat" style="color:#dc2626;"></i> Signaler le livre
        </div>
        <p style="font-size: 13px; color: #64748b; margin-bottom: 20px;">
            Quel problème avez-vous rencontré avec le livre <b><?= htmlspecialchars($book['title'] ?? 'ce livre') ?></b> ?
        </p>
        
        <form method="POST">
            <input type="hidden" name="action" value="user_submit_report">
            <input type="hidden" name="user_id" value="<?= $current_user_id ?>">
            <input type="hidden" name="book_id" value="<?= $book['id'] ?? 1 ?>">
            <input type="hidden" name="book_title" value="<?= htmlspecialchars($book['title'] ?? 'Livre Inconnu') ?>">
            
            <div class="rep-form-group">
                <label>Nature du problème *</label>
                <select name="motif" required class="rep-form-control">
                    <option value="Lien mort / PDF introuvable">❌ Lien mort / PDF introuvable</option>
                    <option value="Droits d'auteur / Copyright">🔒 Droits d'auteur / Copyright</option>
                    <option value="Glitch d'affichage / Mauvais ghaf">🖼️ Glitch d'affichage / Mauvais ghaf</option>
                    <option value="Autre problème">⚠️ Autre problème</option>
                </select>
            </div>
            
            <div class="rep-form-group">
                <label>Précisez l'erreur (Détails) *</label>
                <textarea name="details" required rows="4" placeholder="Ex: Le bouton de téléchargement ne fonctionne pas..." class="rep-form-control" style="resize: none;"></textarea>
            </div>
            
            <button type="submit" class="btn-rep-submit">
                <i class="fa-solid fa-paper-plane"></i> Envoyer le signalement
            </button>
        </form>
    </div>
</div>

<!-- =========== SCRIPT JAVASCRIPT LI KIY-T7KKEM F-POPUP =========== -->
<script>
function openReportModal() {
    document.getElementById('userReportModal').style.display = 'flex';
}
function closeReportModal() {
    document.getElementById('userReportModal').style.display = 'none';
}
// Sdd l-popup automatic ila dghat l-user l-barra d-l-mrebb3
window.onclick = function(event) {
    const modal = document.getElementById('userReportModal');
    if (event.target === modal) {
        closeReportModal();
    }
}
</script>