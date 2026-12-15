<?php
require_once __DIR__ . '/config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$success = false;
$database_file = __DIR__ . '/config/database.local.php';
$mysqli_ready = extension_loaded('mysqli')
    && function_exists('mysqli_connect')
    && function_exists('mysqli_stmt_get_result');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['install_csrf'], $submitted_token)) {
        http_response_code(403);
        $message = 'Jeton de sécurité invalide. Rechargez la page.';
    } elseif (!$mysqli_ready) {
        $message = 'MySQLi ou mysqlnd est désactivé dans PHP. Activez ces extensions dans WAMP, puis redémarrez Apache.';
    } elseif (!is_file($database_file)) {
        $message = 'Configuration absente : créez config/database.local.php avant de continuer.';
    } else {
        $fullname = trim((string) ($_POST['fullname'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $admin_password = (string) ($_POST['password'] ?? '');

        if ($fullname === ''
            || strlen($fullname) > 100
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 150
            || strlen($admin_password) < 10
            || strlen($admin_password) > 72) {
            $message = 'Vérifiez le nom, l’adresse e-mail et le mot de passe (10 caractères minimum).';
        } else {
            // Charge les paramètres de connexion définis par l'étudiant.
            $loaded_config = require $database_file;

            if (is_array($loaded_config)) {
                $db_config = $loaded_config;
            } else {
                $db_config = [
                    'host' => $host ?? 'localhost',
                    'username' => $username ?? '',
                    'password' => $password ?? '',
                    'database' => $database ?? 'itcare_db',
                ];
            }

            $db_host = (string) ($db_config['host'] ?? 'localhost');
            $db_user = (string) ($db_config['username'] ?? '');
            $db_password = (string) ($db_config['password'] ?? '');
            $db_name = (string) ($db_config['database'] ?? 'itcare_db');

            // Le nom de la base doit rester simple pour éviter un nom SQL invalide.
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $db_name)) {
                $message = 'Le nom de la base doit contenir uniquement des lettres, chiffres et tirets bas (_).';
            } else {
                mysqli_report(MYSQLI_REPORT_OFF);
                $connection = @mysqli_connect($db_host, $db_user, $db_password);

                if (!$connection) {
                    error_log('ITCare installation connection error: ' . mysqli_connect_error());
                    $message = 'Connexion au serveur MySQL impossible. Vérifiez WAMP et config/database.local.php.';
                } elseif (!mysqli_set_charset($connection, 'utf8mb4')) {
                    error_log('ITCare installation charset error: ' . mysqli_error($connection));
                    $message = 'Impossible de configurer le jeu de caractères de la base.';
                    mysqli_close($connection);
                } else {
                    // Crée puis sélectionne la base indiquée dans database.local.php.
                    $create_database_sql = 'CREATE DATABASE IF NOT EXISTS `' . $db_name . '`'
                        . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';

                    if (!mysqli_query($connection, $create_database_sql)
                        || !mysqli_select_db($connection, $db_name)) {
                        error_log('ITCare database selection error: ' . mysqli_error($connection));
                        $message = 'Impossible de créer ou de sélectionner la base de données. Vérifiez les droits MySQL.';
                        mysqli_close($connection);
                    } else {
                        $schema_path = __DIR__ . '/database/schema.sql';
                        $schema = is_file($schema_path) ? file_get_contents($schema_path) : false;
                        $schema_ok = $schema !== false && mysqli_multi_query($connection, $schema);

                        if ($schema_ok) {
                            // Récupère tous les résultats de mysqli_multi_query().
                            do {
                                $result = mysqli_store_result($connection);
                                if ($result) {
                                    mysqli_free_result($result);
                                }
                            } while (mysqli_more_results($connection) && mysqli_next_result($connection));

                            if (mysqli_errno($connection) !== 0) {
                                $schema_ok = false;
                                error_log('ITCare schema install error: ' . mysqli_error($connection));
                            }
                        } else {
                            error_log('ITCare schema execution error: ' . mysqli_error($connection));
                        }

                        if (!$schema_ok) {
                            $message = 'Création des tables impossible. Consultez le journal PHP/Apache pour le détail.';
                            mysqli_close($connection);
                        } else {
                            // Le schéma existe maintenant dans la base sélectionnée.
                            $admin_result = mysqli_query(
                                $connection,
                                "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'"
                            );
                            $admin_count = $admin_result
                                ? (int) (mysqli_fetch_assoc($admin_result)['total'] ?? 0)
                                : 0;

                            if ($admin_count > 0) {
                                $message = 'Un administrateur existe déjà. Vous pouvez vous connecter.';
                            } elseif (!$admin_result) {
                                error_log('ITCare administrator check error: ' . mysqli_error($connection));
                                $message = 'Impossible de vérifier le compte administrateur.';
                            } else {
                                $password_hash = password_hash($admin_password, PASSWORD_DEFAULT);
                                $role = 'admin';
                                $statement = mysqli_prepare(
                                    $connection,
                                    'INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)'
                                );

                                if ($statement) {
                                    mysqli_stmt_bind_param(
                                        $statement,
                                        'ssss',
                                        $fullname,
                                        $email,
                                        $password_hash,
                                        $role
                                    );

                                    if (mysqli_stmt_execute($statement)) {
                                        $success = true;
                                        $message = 'Installation terminée. Votre compte administrateur a été créé.';
                                    } else {
                                        error_log('ITCare install admin error: ' . mysqli_stmt_error($statement));
                                        $message = 'Création du compte impossible. Cette adresse e-mail est peut-être déjà utilisée.';
                                    }

                                    mysqli_stmt_close($statement);
                                } else {
                                    error_log('ITCare install statement error: ' . mysqli_error($connection));
                                    $message = 'Préparation de la création du compte impossible.';
                                }
                            }

                            mysqli_close($connection);
                        }
                    }
                }
            }
        }
    }
}

function install_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation | ITCare Assistant</title>
    <link rel="icon" type="image/png" href="<?= install_escape(rtrim(BASE_URL, '/') . '/assets/img/logo-mark.png') ?>">
    <link rel="stylesheet" href="<?= install_escape(rtrim(BASE_URL, '/') . '/assets/css/style.css') ?>">
</head>
<body>
<div class="auth-layout">
    <aside class="auth-brand-panel">
        <a class="auth-logo-link" href="<?= install_escape(rtrim(BASE_URL, '/') . '/install.php') ?>">
            <img class="auth-logo" src="<?= install_escape(rtrim(BASE_URL, '/') . '/assets/img/logo.png') ?>" alt="Logo ITCare Assistant">
        </a>
        <div class="auth-brand-copy">
            <span class="auth-kicker">INSTALLATION DE LA PLATEFORME</span>
            <h1>Préparons votre espace informatique.</h1>
            <p>Cette configuration crée la base de données, les tables et le premier compte administrateur.</p>
            <div class="auth-feature-list">
                <div><span class="feature-symbol">01</span><span>Configurer la connexion MySQL</span></div>
                <div><span class="feature-symbol">02</span><span>Créer les tables nécessaires</span></div>
                <div><span class="feature-symbol">03</span><span>Créer votre compte administrateur</span></div>
            </div>
        </div>
        <div class="auth-brand-bottom">Une installation locale simple avec WAMP ou XAMPP.</div>
    </aside>

    <main class="auth-main">
        <div class="auth-container">
            <div class="auth-topline"><span>CONFIGURATION INITIALE</span><span>ITCare Assistant</span></div>
            <section class="form-card">
                <div class="intro">
                    <span class="badge">Étape de démarrage</span>
                    <h1>Installer ITCare Assistant</h1>
                    <p class="muted">Créez la base de données et votre premier compte administrateur.</p>
                </div>

                <?php if (!$mysqli_ready): ?>
                    <div class="alert alert-warning">MySQLi et mysqlnd doivent être actifs dans PHP pour installer et utiliser l’application. Dans WAMP : ouvrez PHP &gt; Extensions, activez <strong>mysqli</strong>, puis redémarrez les services.</div>
                <?php endif; ?>

                <?php if ($message !== ''): ?>
                    <div class="alert <?= $success ? 'alert-success' : 'alert-warning' ?>">
                        <?= install_escape($message) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <a class="button button-primary" href="<?= install_escape(rtrim(BASE_URL, '/') . '/login.php') ?>">
                        Aller à la connexion
                    </a>
                <?php else: ?>
                    <?php if (!is_file($database_file)): ?>
                        <div class="alert alert-warning">
                            Le fichier config/database.local.php est absent. Créez-le à partir de config/database.example.php et vérifiez les identifiants MySQL.
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= install_escape($_SESSION['install_csrf']) ?>">

                        <div class="field">
                            <label for="fullname">Nom de l’administrateur</label>
                            <input id="fullname" name="fullname" maxlength="100" autocomplete="name" required>
                        </div>

                        <div class="field">
                            <label for="email">Adresse e-mail</label>
                            <input id="email" type="email" name="email" maxlength="150" autocomplete="email" required>
                        </div>

                        <div class="field">
                            <label for="password">Mot de passe</label>
                            <input id="password" type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required>
                            <p class="help">10 caractères minimum.</p>
                        </div>

                        <button class="button-primary" type="submit" <?= (!is_file($database_file) || !$mysqli_ready) ? 'disabled' : '' ?>>Créer les tables et l’administrateur</button>
                    </form>
                <?php endif; ?>
            </section>
            <div class="auth-copyright">© <?= date('Y') ?> ITCare Assistant · Support informatique &amp; gestion du parc</div>
        </div>
    </main>
</div>
</body>
</html>
