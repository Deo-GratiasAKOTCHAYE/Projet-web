<?php
require_once 'config.php';
requireLogin();
$conn = getConnection();

$search = trim($_GET['search'] ?? '');

// Requête : clients avec leurs commandes, articles et contenu
$sql = "
    SELECT 
        cl.id_client, cl.nom, cl.prenom, cl.age, cl.adresse, cl.ville, cl.mail,
        COUNT(DISTINCT c.id_comm) as nb_commandes,
        GROUP_CONCAT(DISTINCT a.design ORDER BY a.design SEPARATOR ', ') as articles,
        SUM(ct.qte_comm) as total_articles,
        SUM(c.montant) as total_depense
    FROM client cl
    LEFT JOIN commande c ON cl.id_client = c.id_client
    LEFT JOIN contenir ct ON c.id_comm = ct.id_comm
    LEFT JOIN Article a ON ct.id_article = a.id_article
";

if ($search) {
    $s = $conn->real_escape_string($search);
    $sql .= " WHERE cl.nom LIKE '%$s%' OR cl.prenom LIKE '%$s%' OR cl.mail LIKE '%$s%' OR cl.ville LIKE '%$s%'";
}
$sql .= " GROUP BY cl.id_client ORDER BY cl.id_client DESC";
$clients = $conn->query($sql);
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients — ENEAM</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-wrapper">
    <div class="card">
        <div class="card-header">
            <h2>🧑‍💼 Liste des Clients</h2>
            <span class="badge badge-green"><?= $clients->num_rows ?> client(s)</span>
        </div>
        <div class="card-body">
            <form method="GET" class="search-bar">
                <input type="text" name="search" class="form-control" placeholder="🔍 Rechercher un client..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">Chercher</button>
                <?php if ($search): ?><a href="liste-client.php" class="btn btn-outline">Réinitialiser</a><?php endif; ?>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom & Prénom</th>
                            <th>Âge</th>
                            <th>Adresse</th>
                            <th>Ville</th>
                            <th>Email</th>
                            <th>Commandes</th>
                            <th>Articles achetés</th>
                            <th>Total dépensé</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($clients->num_rows === 0): ?>
                            <tr><td colspan="9" style="text-align:center;color:#888;padding:40px;">Aucun client enregistré</td></tr>
                        <?php else: ?>
                            <?php while ($cl = $clients->fetch_assoc()): ?>
                            <tr>
                                <td><span class="badge badge-green">CL-<?= $cl['id_client'] ?></span></td>
                                <td>
                                    <strong><?= htmlspecialchars(strtoupper($cl['nom'])) ?></strong><br>
                                    <small style="color:#888;"><?= htmlspecialchars($cl['prenom']) ?></small>
                                </td>
                                <td><?= $cl['age'] ?> ans</td>
                                <td style="font-size:13px;"><?= htmlspecialchars($cl['adresse']) ?></td>
                                <td><?= htmlspecialchars($cl['ville']) ?></td>
                                <td style="font-size:13px;">
                                    <a href="mailto:<?= htmlspecialchars($cl['mail']) ?>" style="color:#1B4F72;"><?= htmlspecialchars($cl['mail']) ?></a>
                                </td>
                                <td><span class="badge badge-blue"><?= $cl['nb_commandes'] ?></span></td>
                                <td style="font-size:12px;max-width:200px;">
                                    <?= $cl['articles'] ? htmlspecialchars($cl['articles']) : '<span style="color:#ccc;">—</span>' ?>
                                </td>
                                <td style="font-weight:600;">
                                    <?= $cl['total_depense'] ? number_format($cl['total_depense'], 0, ',', ' ') . ' FCFA' : '—' ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
