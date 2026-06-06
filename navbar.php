<?php
// navbar.php - Barre de navigation commune
requireLogin();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">
        <div class="navbar-logo">E</div>
        <div>
            <div class="navbar-title">ENEAM</div>
            <div class="navbar-subtitle">UAC · Gestion</div>
        </div>
    </a>

    <div class="navbar-nav">
        <a href="dashboard.php" class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            🏠 Tableau de bord
        </a>
        <a href="utilisateurs.php" class="nav-link <?= $current_page === 'utilisateurs.php' ? 'active' : '' ?>">
            👥 Utilisateurs
        </a>
        <a href="liste-article.php" class="nav-link <?= $current_page === 'liste-article.php' ? 'active' : '' ?>">
            📦 Articles
        </a>
        <a href="liste-client.php" class="nav-link <?= $current_page === 'liste-client.php' ? 'active' : '' ?>">
            🧑‍💼 Clients
        </a>
        <a href="liste-vente.php" class="nav-link <?= $current_page === 'liste-vente.php' ? 'active' : '' ?>">
            📊 Ventes
        </a>
        <a href="effectuer-vente.php" class="nav-link <?= $current_page === 'effectuer-vente.php' ? 'active' : '' ?>">
            🛒 Vendre
        </a>
    </div>

    <div class="nav-user">
        <div class="nav-avatar"><?= strtoupper(substr($_SESSION['user_prenom'], 0, 1)) ?></div>
        <span><?= htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']) ?></span>
        <a href="logout.php" class="btn-logout">🚪 Déconnexion</a>
    </div>
</nav>
