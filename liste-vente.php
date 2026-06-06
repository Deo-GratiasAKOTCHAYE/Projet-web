<?php
require_once 'config.php';
requireLogin();
$conn = getConnection();

$search = trim($_GET['search'] ?? '');

// Toutes les ventes avec détails
$sql = "
    SELECT 
        c.id_comm,
        c.date,
        c.montant,
        cl.nom as client_nom,
        cl.prenom as client_prenom,
        cl.ville,
        a.design as article_nom,
        a.prix as prix_unitaire,
        a.categorie,
        ct.qte_comm,
        (a.prix * ct.qte_comm) as sous_total
    FROM commande c
    JOIN client cl ON c.id_client = cl.id_client
    JOIN contenir ct ON c.id_comm = ct.id_comm
    JOIN Article a ON ct.id_article = a.id_article
";

if ($search) {
    $s = $conn->real_escape_string($search);
    $sql .= " WHERE cl.nom LIKE '%$s%' OR cl.prenom LIKE '%$s%' OR a.design LIKE '%$s%'";
}

$sql .= " ORDER BY c.id_comm DESC, a.design ASC";
$ventes = $conn->query($sql);

// Totaux globaux
$totaux = $conn->query("SELECT SUM(montant) as total, COUNT(*) as nb FROM commande")->fetch_assoc();

$conn->close();

// Regrouper par commande
$grouped = [];
while ($v = $ventes->fetch_assoc()) {
    $grouped[$v['id_comm']]['info'] = [
        'id_comm' => $v['id_comm'],
        'date'    => $v['date'],
        'montant' => $v['montant'],
        'client'  => $v['client_prenom'] . ' ' . strtoupper($v['client_nom']),
        'ville'   => $v['ville'],
    ];
    $grouped[$v['id_comm']]['lignes'][] = [
        'article'       => $v['article_nom'],
        'categorie'     => $v['categorie'],
        'prix_unitaire' => $v['prix_unitaire'],
        'qte'           => $v['qte_comm'],
        'sous_total'    => $v['sous_total'],
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ventes — ENEAM</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .commande-block { margin-bottom: 24px; }
        .commande-title {
            background: var(--navy); color: white;
            padding: 12px 20px; border-radius: 10px 10px 0 0;
            display: flex; justify-content: space-between; align-items: center;
            font-size: 14px;
        }
        .commande-title strong { color: var(--accent); }
        .commande-table { border-radius: 0 0 10px 10px; overflow: hidden; border: 1px solid var(--border); border-top: none; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-wrapper">
    <!-- Résumé global -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
        <div class="card" style="margin-bottom:0;">
            <div class="card-body" style="text-align:center;padding:24px;">
                <div style="font-size:32px;font-weight:700;color:var(--blue);"><?= $totaux['nb'] ?></div>
                <div style="color:var(--gray);font-size:13px;">Commandes totales</div>
            </div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div class="card-body" style="text-align:center;padding:24px;">
                <div style="font-size:24px;font-weight:700;color:var(--accent);"><?= number_format($totaux['total'] ?? 0, 0, ',', ' ') ?></div>
                <div style="color:var(--gray);font-size:13px;">FCFA — Chiffre d'affaires</div>
            </div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div class="card-body" style="text-align:center;padding:24px;">
                <div style="font-size:24px;font-weight:700;color:var(--success);">
                    <?= $totaux['nb'] > 0 ? number_format(($totaux['total'] ?? 0) / $totaux['nb'], 0, ',', ' ') : '0' ?>
                </div>
                <div style="color:var(--gray);font-size:13px;">FCFA — Panier moyen</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>📊 Liste des Ventes</h2>
        </div>
        <div class="card-body">
            <form method="GET" class="search-bar">
                <input type="text" name="search" class="form-control" placeholder="🔍 Rechercher (client, article)..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">Chercher</button>
                <?php if ($search): ?><a href="liste-vente.php" class="btn btn-outline">Réinitialiser</a><?php endif; ?>
            </form>

            <?php if (empty($grouped)): ?>
                <div style="text-align:center;color:#888;padding:60px;">
                    <div style="font-size:40px;margin-bottom:12px;">📭</div>
                    <p>Aucune vente enregistrée</p>
                    <a href="effectuer-vente.php" class="btn btn-accent" style="margin-top:16px;">➕ Effectuer une vente</a>
                </div>
            <?php else: ?>
                <?php foreach ($grouped as $id_comm => $data): ?>
                <div class="commande-block">
                    <div class="commande-title">
                        <span>🧾 Commande <strong>#<?= $id_comm ?></strong> — <?= htmlspecialchars($data['info']['client']) ?> 
                            <small style="opacity:0.65;">(<?= htmlspecialchars($data['info']['ville']) ?>)</small>
                        </span>
                        <span>📅 <?= date('d/m/Y', strtotime($data['info']['date'])) ?> &nbsp;|&nbsp; 
                            💰 <strong style="color:var(--accent);"><?= number_format($data['info']['montant'], 0, ',', ' ') ?> FCFA</strong>
                        </span>
                    </div>
                    <div class="commande-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Article</th>
                                    <th>Catégorie</th>
                                    <th>Prix unitaire</th>
                                    <th>Quantité</th>
                                    <th>Sous-total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data['lignes'] as $ligne): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($ligne['article']) ?></strong></td>
                                    <td><span class="badge badge-blue"><?= htmlspecialchars($ligne['categorie']) ?></span></td>
                                    <td><?= number_format($ligne['prix_unitaire'], 0, ',', ' ') ?> FCFA</td>
                                    <td><span class="badge badge-gold">x <?= $ligne['qte'] ?></span></td>
                                    <td style="font-weight:600;"><?= number_format($ligne['sous_total'], 0, ',', ' ') ?> FCFA</td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="total-row">
                                    <td colspan="4" style="text-align:right;">TOTAL COMMANDE :</td>
                                    <td><?= number_format($data['info']['montant'], 0, ',', ' ') ?> FCFA</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
