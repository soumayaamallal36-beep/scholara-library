<?php
// 1. Connexion aux deux bases de données
$conn_oltp = new mysqli("localhost", "root", "", "gestion-personell"); // Smit la base dyalek f l'image
$conn_olap = new mysqli("localhost", "root", "", "sirh_dw");

// Vérification de la connexion
if ($conn_oltp->connect_error || $conn_olap->connect_error) {
    die("Erreur de connexion : " . $conn_oltp->connect_error);
}

// 2. EXTRACTION & TRANSFORMATION (ET)
// Remarque : bdel 'id_employe' ou 'date_absence' ila kanti msemihom smya khra f la table 'absence'
$query = "SELECT id_employe, MONTH(date_absence) as mois, YEAR(date_absence) as annee, COUNT(*) as total 
          FROM absence 
          GROUP BY id_employe, MONTH(date_absence), YEAR(date_absence)";

$result = $conn_oltp->query($query);

// 3. CHARGEMENT (LOAD)
// Vider la table avant de recharger (pour éviter les doublons lors des tests)
$conn_olap->query("TRUNCATE TABLE fact_absences_mensuelles");

while ($row = $result->fetch_assoc()) {
    $emp_id = $row['id_employe'];
    $mois = $row['mois'];
    $annee = $row['annee'];
    $total = $row['total'];
    
    $insert = "INSERT INTO fact_absences_mensuelles (annee, mois, employe_id, total_jours_absence) 
               VALUES ($annee, $mois, $emp_id, $total)";
    $conn_olap->query($insert);
}

echo "<h3>🚀 Pipeline ETL exécuté avec succès !</h3>";
echo "Les données agrégées ont été chargées dans le Data Warehouse (sirh_dw).";
?>