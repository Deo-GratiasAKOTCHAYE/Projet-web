<?php
require_once 'config.php';

// Si déjà connecté, rediriger vers dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

// CONNEXION
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $login = trim($_POST['login'] ?? '');
    $passwd = $_POST['passwd'] ?? '';

    if (empty($login) || empty($passwd)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT * FROM user WHERE login = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($passwd, $user['passwd'])) {
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_prenom'] = $user['prenom'];
            $_SESSION['user_login'] = $user['login'];
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Login ou mot de passe incorrect. Veuillez vous inscrire si vous n\'avez pas de compte.';
        }
        $conn->close();
    }
}

// INSCRIPTION
if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $nom     = trim($_POST['nom'] ?? '');
    $prenom  = trim($_POST['prenom'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $login   = trim($_POST['reg_login'] ?? '');
    $passwd  = $_POST['reg_passwd'] ?? '';
    $confirm = $_POST['confirm_passwd'] ?? '';

    if (empty($nom) || empty($prenom) || empty($contact) || empty($login) || empty($passwd)) {
        $error = 'Tous les champs sont obligatoires.';
    } elseif ($passwd !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($passwd) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        $conn = getConnection();
        $check = $conn->prepare("SELECT id_user FROM user WHERE login = ?");
        $check->bind_param("s", $login);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Ce login est déjà utilisé. Choisissez-en un autre.';
        } else {
            $hash = password_hash($passwd, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO user (nom, prenom, contact, login, passwd) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nom, $prenom, $contact, $login, $hash);
            if ($stmt->execute()) {
                $success = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
            } else {
                $error = 'Erreur lors de l\'inscription. Veuillez réessayer.';
            }
        }
        $conn->close();
    }
}

$active_tab = (isset($_POST['action']) && $_POST['action'] === 'register') ? 'register' : 'login';
if ($success) $active_tab = 'login';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ENEAM (UAC) - Connexion</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login-page">
    <div class="login-container">
        <div class="login-header">
            <div class="logo-circle">E</div>
            <h1>Bienvenue à ENEAM</h1>
            <p>Université d'Abomey-Calavi — Système de gestion</p>
        </div>
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <div class="tabs">
                <button class="tab-btn <?= $active_tab === 'login' ? 'active' : '' ?>" onclick="switchTab('login')">🔑 Connexion</button>
                <button class="tab-btn <?= $active_tab === 'register' ? 'active' : '' ?>" onclick="switchTab('register')">✏️ Inscription</button>
            </div>

            <!-- CONNEXION -->
            <div class="tab-content <?= $active_tab === 'login' ? 'active' : '' ?>" id="tab-login">
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label class="form-label">Identifiant (Login)</label>
                        <input type="text" name="login" class="form-control" placeholder="Votre login" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" name="passwd" class="form-control" placeholder="Votre mot de passe" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px;">
                        🔓 Se connecter
                    </button>
                </form>
                <p style="text-align:center;margin-top:16px;font-size:13px;color:#888;">
                    Pas encore de compte ? 
                    <a href="#" onclick="switchTab('register')" style="color:#1B4F72;font-weight:600;">S'inscrire</a>
                </p>
            </div>

            <!-- INSCRIPTION -->
            <div class="tab-content <?= $active_tab === 'register' ? 'active' : '' ?>" id="tab-register">
                <form method="POST">
                    <input type="hidden" name="action" value="register">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nom</label>
                            <input type="text" name="nom" class="form-control" placeholder="Votre nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Prénom</label>
                            <input type="text" name="prenom" class="form-control" placeholder="Votre prénom" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact (téléphone)</label>
                        <input type="text" name="contact" class="form-control" placeholder="+229 XXXXXXXX" value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Login</label>
                        <input type="text" name="reg_login" class="form-control" placeholder="Choisissez un login unique" value="<?= htmlspecialchars($_POST['reg_login'] ?? '') ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" name="reg_passwd" class="form-control" placeholder="Min. 6 caractères">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirmer</label>
                            <input type="password" name="confirm_passwd" class="form-control" placeholder="Répéter">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success" style="width:100%;justify-content:center;margin-top:8px;">
                        ✅ S'inscrire
                    </button>
                </form>
                <p style="text-align:center;margin-top:16px;font-size:13px;color:#888;">
                    Déjà inscrit ? 
                    <a href="#" onclick="switchTab('login')" style="color:#1B4F72;font-weight:600;">Se connecter</a>
                </p>
            </div>
        </div>
    </div>
</div>
<script>
function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach((b, i) => {
        b.classList.toggle('active', (i === 0 && tab === 'login') || (i === 1 && tab === 'register'));
    });
    document.getElementById('tab-login').classList.toggle('active', tab === 'login');
    document.getElementById('tab-register').classList.toggle('active', tab === 'register');
}
</script>
</body>
</html>
