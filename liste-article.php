<?php
require_once 'config.php';
requireLogin();

$error = '';
$success = '';
$conn = getConnection();

// Ajout d'un article
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_article') {
    $design    = trim($_POST['design'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $prix      = floatval($_POST['prix'] ?? 0);

    if (empty($design) || empty($categorie) || $prix <= 0) {
        $error = 'Tous les champs sont obligatoires et le prix doit être positif.';
    } else {
        $stmt = $conn->prepare("INSERT INTO Article (design, categorie, prix) VALUES (?, ?, ?)");
        $stmt->bind_param("ssd", $design, $categorie, $prix);
        if ($stmt->execute()) {
            $success = "Article \"$design\" ajouté avec succès !";
        } else {
            $error = "Erreur lors de l'ajout.";
        }
    }
}

// Suppression
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM Article WHERE id_article = $id");
    $success = "Article supprimé.";
}

$search = trim($_GET['search'] ?? '');
$sql = "SELECT * FROM Article";
if ($search) {
    $s = $conn->real_escape_string($search);
    $sql .= " WHERE design LIKE '%$s%' OR categorie LIKE '%$s%'";
}
$sql .= " ORDER BY id_article DESC";
$articles = $conn->query($sql);
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Articles — ENEAM</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-wrapper">
    <!-- Formulaire d'ajout -->
    <div class="card">
        <div class="card-header">
            <h2>➕ Ajouter un Article</h2>
        </div>
        <div class="card-body">
            <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="add_article">
                <div class="form-row" style="grid-template-columns:2fr 1fr 1fr auto;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Désignation *</label>
                        <input type="text" name="design" class="form-control" placeholder="Nom de l'article" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Catégorie *</label>
                        <select name="categorie" class="form-control" required>
                            <option value="">-- Choisir --</option>
                            <option value="Papeterie">Papeterie</option>
                            <option value="Électronique">Électronique</option>
                            <option value="Informatique">Informatique</option>
                            <option value="Fournitures">Fournitures</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Prix (FCFA) *</label>
                        <input type="number" name="prix" class="form-control" placeholder="0" min="1" step="50" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-accent" style="width:100%;">💾 Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Liste articles -->
    <div class="card">
        <div class="card-header">
            <h2>📦 Liste des Articles</h2>
            <span class="badge badge-gold"><?= $articles->num_rows ?> article(s)</span>
        </div>
        <div class="card-body">
            <form method="GET" class="search-bar">
                <input type="text" name="search" class="form-control" placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">Chercher</button>
                <?php if ($search): ?><a href="liste-article.php" class="btn btn-outline">Réinitialiser</a><?php endif; ?>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Désignation</th>
                            <th>Catégorie</th>
                            <th>Prix unitaire</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($articles->num_rows === 0): ?>
                            <tr><td colspan="5" style="text-align:center;color:#888;padding:40px;">Aucun article enregistré</td></tr>
                        <?php else: ?>
                            <?php while ($a = $articles->fetch_assoc()): ?>
                            <tr>
                                <td><span class="badge badge-gold">ART-<?= $a['id_article'] ?></span></td>
                                <td><strong><?= htmlspecialchars($a['design']) ?></strong></td>
                                <td><span class="badge badge-blue"><?= htmlspecialchars($a['categorie']) ?></span></td>
                                <td style="font-weight:600;color:#1B4F72;"><?= number_format($a['prix'], 0, ',', ' ') ?> FCFA</td>
                                <td>
                                    <a href="?delete=<?= $a['id_article'] ?>&search=<?= urlencode($search) ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Supprimer cet article ?')">🗑️ Supprimer</a>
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
