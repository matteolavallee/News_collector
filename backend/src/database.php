<?php

date_default_timezone_set('Europe/Paris');

// Fonction helper pour récupérer les variables d'environnement (Compatible Wamp/Windows)
function env($key, $default = null) {
    if (isset($_ENV[$key])) return $_ENV[$key];
    if (getenv($key) !== false) return getenv($key);
    if (isset($_SERVER[$key])) return $_SERVER[$key];
    return $default;
}

// --- Chargement manuel du .env ---
$envPath = __DIR__ . '/../../.env';

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        // Ignorer commentaires et lignes vides
        if (empty($line) || strpos($line, '#') === 0) continue;

        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value, " \t\n\r\0\x0B\"'"); // Nettoyage espaces et guillemets

            // Rend la variable disponible partout
            $_ENV[$name] = $value;
            putenv("$name=$value");
            $_SERVER[$name] = $value;
        }
    }
}

// --- Connexion Base de Données ---

function connectDB() {
    // Récupération sécurisée sans valeurs par défaut
    $dbHost = env('DB_HOST');
    $dbName = env('DB_NAME');
    $dbUser = env('DB_USER');
    $dbPass = env('DB_PASS');

    try {
        $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        die("Erreur de connexion SQL : " . $e->getMessage());
    }
}