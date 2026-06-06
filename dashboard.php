<?php
require_once 'config.php';
requireLogin();
$conn = getConnection();

// Statistiques
$nb_users    = $conn->query("SELECT COUNT(*) as n FROM user")->fetch_assoc()['n'];
$nb_articles = $conn->query("SELECT COUNT(*) as n FROM Article")->fetch_assoc()['n'];
$nb_clients  = $conn->query("SELECT COUNT(*) as n FROM client")->fetch_assoc()['n'];
$nb_ventes   = $conn->query("SELECT COUNT(*) as n FROM commande")->fetch_assoc()['n'];
$ca_total    = $conn->query("SELECT SUM(montant) as total FROM commande")->fetch_assoc()['total'] ?? 0;

// Dernières commandes
$dernières = $conn->query("
    SELECT c.id_comm, c.date, c.montant, cl.nom, cl.prenom 
    FROM commande c JOIN client cl ON c.id_client = cl.id_client 
    ORDER BY c.date DESC LIMIT 5
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord — ENEAM</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-wrapper">
    <!-- Bannière de bienvenue -->
    <div class="welcome-banner">
        <div class="welcome-text">
            <h1>Bienvenue à <span>ENEAM (UAC)</span> 👋</h1>
            <p>Bonjour, <strong><?= htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']) ?></strong> — Système de gestion commerciale</p>
        </div>
        <div class="welcome-stats">
            <div class="stat-box">
                <div class="num"><?= $nb_clients ?></div>
                <div class="lbl">Clients</div>
            </div>
            <div class="stat-box">
                <div class="num"><?= $nb_articles ?></div>
                <div class="lbl">Articles</div>
            </div>
            <div class="stat-box">
                <div class="num"><?= $nb_ventes ?></div>
                <div class="lbl">Ventes</div>
            </div>
            <div class="stat-box">
                <div class="num"><?= number_format($ca_total, 0, ',', ' ') ?></div>
                <div class="lbl">FCFA (CA)</div>
            </div>
        </div>
    </div>

    <!-- Actions rapides -->
    <div class="quick-actions">
        <a href="utilisateurs.php" class="action-card">
            <div class="action-icon" style="background:#EBF5FB;">👥</div>
            <h3>Utilisateurs</h3>
            <p><?= $nb_users ?> inscrits</p>
        </a>
        <a href="liste-article.php" class="action-card">
            <div class="action-icon" style="background:#FEF9E7;">📦</div>
            <h3>Articles</h3>
            <p><?= $nb_articles ?> références</p>
        </a>
        <a href="liste-client.php" class="action-card">
            <div class="action-icon" style="background:#EAFAF1;">🧑‍💼</div>
            <h3>Clients</h3>
            <p><?= $nb_clients ?> enregistrés</p>
        </a>
        <a href="liste-vente.php" class="action-card">
            <div class="action-icon" style="background:#FDEDEC;">📊</div>
            <h3>Liste Ventes</h3>
            <p><?= $nb_ventes ?> commandes</p>
        </a>
        <a href="effectuer-vente.php" class="action-card">
            <div class="action-icon" style="background:#F4ECF7;">🛒</div>
            <h3>Effectuer Vente</h3>
            <p>Nouvelle commande</p>
        </a>
    </div>

    <!-- Dernières commandes -->
    <div class="card">
        <div class="card-header">
            <h2>📋 Dernières commandes</h2>
            <a href="liste-vente.php" class="btn btn-outline btn-sm">Voir tout →</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Montant (FCFA)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dernières->num_rows === 0): ?>
                        <tr><td colspan="4" style="text-align:center;color:#888;padding:30px;">Aucune commande pour l'instant</td></tr>
                    <?php else: ?>
                        <?php while ($row = $dernières->fetch_assoc()): ?>
                        <tr>
                            <td><span class="badge badge-blue">CMD-<?= $row['id_comm'] ?></span></td>
                            <td><?= htmlspecialchars($row['prenom'] . ' ' . $row['nom']) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['date'])) ?></td>
                            <td><strong><?= number_format($row['montant'], 0, ',', ' ') ?> FCFA</strong></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
