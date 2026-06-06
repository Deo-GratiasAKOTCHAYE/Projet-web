<?php
// config.php - Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'essaibdd');

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('<div style="text-align:center;padding:40px;font-family:sans-serif;">
            <h2 style="color:#e74c3c;">❌ Erreur de connexion à la base de données</h2>
            <p>Vérifiez que XAMPP est démarré (Apache + MySQL)</p>
            <p style="color:#888;">Erreur : ' . $conn->connect_error . '</p>
        </div>');
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}
?>
