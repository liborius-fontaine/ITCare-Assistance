<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) {
    redirect('index.php');
}
$error = '';
$email_value = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $email_value = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email_value, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Vérifiez votre adresse e-mail et votre mot de passe.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id, fullname, email, password, role FROM users WHERE email = ? LIMIT 1');
        if (!$stmt) {
            error_log('ITCare login prepare error: ' . mysqli_error($conn));
            $error = 'La connexion à la base de données fonctionne, mais sa structure semble incomplète. Lancez install.php.';
        } else {
            mysqli_stmt_bind_param($stmt, 's', $email_value);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                redirect('index.php');
            }
            $error = 'Adresse e-mail ou mot de passe incorrect.';
        }
    }
}
render_header('Connexion');
?>
<div class="auth-shell"><section class="form-card"><div class="intro"><span class="badge">Espace sécurisé</span><h1>Bienvenue</h1><p class="muted">Connectez-vous à votre espace ITCare Assistant.</p></div>
<?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action=""><?= csrf_field() ?><div class="field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" value="<?= e($email_value) ?>" autocomplete="username" required></div><div class="field"><label for="password">Mot de passe</label><input id="password" type="password" name="password" autocomplete="current-password" required></div><button type="submit">Se connecter</button></form>
<p class="auth-footer">Pas encore de compte ? <a href="<?= e(app_url('register.php')) ?>">Créer un compte</a></p></section></div>
<?php render_footer(); ?>
