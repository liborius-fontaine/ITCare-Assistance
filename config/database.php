<?php
// Vérifie les extensions avant d'appeler les fonctions MySQLi.
if (!extension_loaded('mysqli') || !function_exists('mysqli_connect')) {
    http_response_code(500);
    exit('Extension MySQLi désactivée. Dans WAMP, activez l’extension mysqli dans PHP > Extensions, puis redémarrez Apache.');
}

// Les pages utilisent mysqli_stmt_get_result(), fourni avec mysqlnd.
if (!function_exists('mysqli_stmt_get_result')) {
    http_response_code(500);
    exit('Le pilote mysqlnd est indisponible. Activez mysqlnd dans la configuration PHP de WAMP, puis redémarrez Apache.');
}

$config_file = __DIR__ . '/database.local.php';
if (!is_file($config_file)) {
    http_response_code(500);
    exit('Configuration absente. Vérifiez le fichier config/database.local.php.');
}

$loaded_config = require $config_file;
// Compatibilité avec les deux conventions : variables PHP ($host, $username, ...)
// ou tableau retourné par le fichier local.
if (is_array($loaded_config)) {
    $db_config = $loaded_config;
} else {
    $db_config = [
        'host' => $host ?? 'localhost',
        'username' => $username ?? '',
        'password' => $password ?? '',
        'database' => $database ?? 'itcare_db'
    ];
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect(
    $db_config['host'] ?? 'localhost',
    $db_config['username'] ?? '',
    $db_config['password'] ?? '',
    $db_config['database'] ?? 'itcare_db'
);

if (!$conn) {
    error_log('ITCare MySQL connection error: ' . mysqli_connect_error());
    http_response_code(500);
    $installer_url = (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/install.php';
    exit('Connexion MySQL impossible. Vérifiez que MySQL est démarré dans WAMP et que les identifiants de config/database.local.php sont corrects. Pour une première installation, ouvrez : ' . $installer_url);
}

if (!mysqli_set_charset($conn, 'utf8mb4')) {
    error_log('ITCare MySQL charset error: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Configuration de la base de données impossible. Vérifiez le serveur MySQL.');
}
