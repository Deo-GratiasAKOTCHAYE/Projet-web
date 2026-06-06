<?php
require_once 'config.php';
requireLogin();
$conn = getConnection();

$search = trim($_GET['search'] ?? '');
$sql = "SELECT id_user, nom, prenom, contact, login FROM user";
if ($search) {
    $s = $conn->real_escape_string($search);
    $sql .= " WHERE nom LIKE '%$s%' OR prenom LIKE '%$s%' OR login LIKE '%$s%'";
}
$sql .= " ORDER BY id_user DESC";
$users = $conn->query($sql);
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs — ENEAM</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-wrapper">
    <div class="card">
        <div class="card-header">
            <h2>👥 Liste des Utilisateurs</h2>
            <span class="badge badge-blue"><?= $users->num_rows ?> utilisateur(s)</span>
        </div>
        <div class="card-body">
            <form method="GET" class="search-bar">
                <input type="text" name="search" class="form-control" placeholder="🔍 Rechercher un utilisateur..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">Chercher</button>
                <?php if ($search): ?><a href="utilisateurs.php" class="btn btn-outline">Réinitialiser</a><?php endif; ?>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Contact</th>
                            <th>Login</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($users->num_rows === 0): ?>
                            <tr><td colspan="5" style="text-align:center;color:#888;padding:40px;">Aucun utilisateur trouvé</td></tr>
                        <?php else: ?>
                            <?php while ($u = $users->fetch_assoc()): ?>
                            <tr>
                                <td><span class="badge badge-blue">U-<?= $u['id_user'] ?></span></td>
                                <td><?= htmlspecialchars(strtoupper($u['nom'])) ?></td>
                                <td><?= htmlspecialchars($u['prenom']) ?></td>
                                <td><?= htmlspecialchars($u['contact']) ?></td>
                                <td><code style="background:#f0f3f7;padding:3px 8px;border-radius:4px;font-size:13px;"><?= htmlspecialchars($u['login']) ?></code></td>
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
