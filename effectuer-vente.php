<?php
require_once 'config.php';
requireLogin();
$conn = getConnection();

$error = '';
$success = '';

// Traitement de la vente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'vente') {
    $id_client = intval($_POST['id_client'] ?? 0);
    $date      = $_POST['date'] ?? date('Y-m-d');
    $articles  = $_POST['articles'] ?? [];
    $quantites = $_POST['quantites'] ?? [];

    if (!$id_client) {
        $error = 'Veuillez sélectionner un client.';
    } elseif (empty($articles) || count(array_filter($articles)) === 0) {
        $error = 'Veuillez sélectionner au moins un article.';
    } else {
        // Calculer le montant total
        $montant = 0;
        $lignes_valides = [];
        foreach ($articles as $i => $id_art) {
            if (!$id_art) continue;
            $qte = max(1, intval($quantites[$i] ?? 1));
            $res = $conn->query("SELECT prix FROM Article WHERE id_article = " . intval($id_art));
            if ($res && $row = $res->fetch_assoc()) {
                $montant += $row['prix'] * $qte;
                $lignes_valides[] = ['id_article' => intval($id_art), 'qte' => $qte];
            }
        }

        if (empty($lignes_valides)) {
            $error = 'Aucun article valide sélectionné.';
        } else {
            // Insérer la commande
            $stmt = $conn->prepare("INSERT INTO commande (date, id_client, montant) VALUES (?, ?, ?)");
            $stmt->bind_param("sid", $date, $id_client, $montant);
            if ($stmt->execute()) {
                $id_comm = $conn->insert_id;
                // Insérer les lignes de contenir
                $stmt2 = $conn->prepare("INSERT INTO contenir (id_comm, id_article, qte_comm) VALUES (?, ?, ?)");
                foreach ($lignes_valides as $ligne) {
                    $stmt2->bind_param("iii", $id_comm, $ligne['id_article'], $ligne['qte']);
                    $stmt2->execute();
                }
                $success = "✅ Vente enregistrée avec succès ! Commande #$id_comm — Montant : " . number_format($montant, 0, ',', ' ') . " FCFA";
            } else {
                $error = "Erreur lors de l'enregistrement.";
            }
        }
    }
}

// Données
$clients  = $conn->query("SELECT id_client, nom, prenom, ville FROM client ORDER BY nom");
$articles = $conn->query("SELECT id_article, design, categorie, prix FROM Article ORDER BY design");
$conn->close();

$arts_arr = [];
$articles->data_seek(0);
while ($a = $articles->fetch_assoc()) $arts_arr[] = $a;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Effectuer une Vente — ENEAM</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .article-row { display: grid; grid-template-columns: 2fr 1fr 1fr 40px; gap: 10px; align-items: end; margin-bottom: 12px; padding: 14px; background: var(--light); border-radius: 10px; border: 1px solid var(--border); }
        .article-row.header { background: var(--navy); color: white; padding: 10px 14px; border-radius: 10px 10px 0 0; border: none; }
        .article-row.header div { font-size: 12px; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 600; color: rgba(255,255,255,0.8); }
        #articles-container .article-row:first-child { border-radius: 0 0 0 0; }
        .prix-display { font-weight: 600; color: var(--blue); padding: 10px 0; }
        .total-display { background: linear-gradient(135deg, var(--navy), var(--blue)); color: white; padding: 20px 24px; border-radius: 12px; margin-top: 20px; display: flex; justify-content: space-between; align-items: center; }
        .total-display .amount { font-size: 28px; font-weight: 700; color: var(--accent); }
        .btn-remove { background: var(--danger); color: white; border: none; border-radius: 6px; width: 36px; height: 36px; cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-wrapper">
    <div class="card">
        <div class="card-header">
            <h2>🛒 Effectuer une Vente</h2>
            <a href="liste-vente.php" class="btn btn-outline btn-sm">📊 Voir les ventes</a>
        </div>
        <div class="card-body">
            <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <form method="POST" id="venteForm">
                <input type="hidden" name="action" value="vente">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">👤 Client *</label>
                        <select name="id_client" class="form-control" required>
                            <option value="">-- Sélectionner un client --</option>
                            <?php while ($cl = $clients->fetch_assoc()): ?>
                            <option value="<?= $cl['id_client'] ?>">
                                <?= htmlspecialchars(strtoupper($cl['nom']) . ' ' . $cl['prenom'] . ' (' . $cl['ville'] . ')') ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">📅 Date de la vente *</label>
                        <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <!-- Articles -->
                <div class="form-group" style="margin-top:16px;">
                    <label class="form-label">📦 Articles commandés</label>
                    
                    <div class="article-row header">
                        <div>Désignation</div>
                        <div>Prix unitaire</div>
                        <div>Quantité</div>
                        <div></div>
                    </div>

                    <div id="articles-container">
                        <!-- Les lignes sont ajoutées ici -->
                    </div>

                    <button type="button" onclick="addArticleRow()" class="btn btn-outline" style="margin-top:8px;width:100%;justify-content:center;">
                        ➕ Ajouter un article
                    </button>
                </div>

                <div class="total-display" id="total-display">
                    <span style="font-size:16px;">💰 Total de la commande :</span>
                    <span class="amount" id="total-amount">0 FCFA</span>
                </div>

                <div style="margin-top:20px;display:flex;gap:12px;justify-content:flex-end;">
                    <button type="reset" class="btn btn-outline" onclick="resetForm()">🔄 Réinitialiser</button>
                    <button type="submit" class="btn btn-success" style="padding:12px 32px;font-size:15px;">
                        💾 Enregistrer la vente
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Résumé -->
    <div class="card">
        <div class="card-header">
            <h2>📋 Clients & Commandes récentes</h2>
        </div>
        <div class="card-body">
            <?php
            $conn2 = getConnection();
            $recents = $conn2->query("
                SELECT c.id_comm, c.date, c.montant, cl.nom, cl.prenom 
                FROM commande c JOIN client cl ON c.id_client = cl.id_client 
                ORDER BY c.id_comm DESC LIMIT 8
            ");
            $conn2->close();
            ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>#Cmd</th><th>Client</th><th>Date</th><th>Montant</th></tr></thead>
                    <tbody>
                        <?php if ($recents->num_rows === 0): ?>
                            <tr><td colspan="4" style="text-align:center;color:#888;padding:20px;">Aucune commande</td></tr>
                        <?php else: while ($r = $recents->fetch_assoc()): ?>
                        <tr>
                            <td><span class="badge badge-blue">#<?= $r['id_comm'] ?></span></td>
                            <td><?= htmlspecialchars($r['prenom'] . ' ' . strtoupper($r['nom'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($r['date'])) ?></td>
                            <td><strong><?= number_format($r['montant'], 0, ',', ' ') ?> FCFA</strong></td>
                        </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
const ARTICLES = <?= json_encode($arts_arr) ?>;

let rowCount = 0;

function addArticleRow() {
    rowCount++;
    const container = document.getElementById('articles-container');
    const div = document.createElement('div');
    div.className = 'article-row';
    div.id = 'row-' + rowCount;

    const options = ARTICLES.map(a => 
        `<option value="${a.id_article}" data-prix="${a.prix}">${a.design} (${a.categorie})</option>`
    ).join('');

    div.innerHTML = `
        <div>
            <select name="articles[]" class="form-control article-select" onchange="updatePrix(this)" required>
                <option value="">-- Article --</option>
                ${options}
            </select>
        </div>
        <div>
            <div class="prix-display" id="prix-${rowCount}">0 FCFA</div>
        </div>
        <div>
            <input type="number" name="quantites[]" class="form-control qte-input" value="1" min="1" max="999" onchange="updateTotal()" required>
        </div>
        <div>
            <button type="button" class="btn-remove" onclick="removeRow(${rowCount})">✕</button>
        </div>
    `;
    container.appendChild(div);
    updateTotal();
}

function updatePrix(select) {
    const rowId = select.closest('.article-row').id.split('-')[1];
    const opt = select.selectedOptions[0];
    const prix = opt ? parseFloat(opt.dataset.prix || 0) : 0;
    document.getElementById('prix-' + rowId).textContent = prix.toLocaleString('fr-FR') + ' FCFA';
    updateTotal();
}

function updateTotal() {
    let total = 0;
    document.querySelectorAll('.article-row').forEach(row => {
        const sel = row.querySelector('.article-select');
        const qte = row.querySelector('.qte-input');
        if (!sel || !qte) return;
        const opt = sel.selectedOptions[0];
        const prix = opt ? parseFloat(opt.dataset.prix || 0) : 0;
        total += prix * parseInt(qte.value || 1);
    });
    document.getElementById('total-amount').textContent = total.toLocaleString('fr-FR') + ' FCFA';
}

function removeRow(id) {
    const row = document.getElementById('row-' + id);
    if (row) row.remove();
    updateTotal();
}

function resetForm() {
    document.getElementById('articles-container').innerHTML = '';
    document.getElementById('total-amount').textContent = '0 FCFA';
    rowCount = 0;
}

// Ajouter une ligne par défaut
addArticleRow();
</script>
</body>
</html>
