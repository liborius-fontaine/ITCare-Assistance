<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) {
    redirect('index.php');
}
$error = '';
$fullname = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($fullname === '' || strlen($fullname) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $error = 'Renseignez un nom complet et une adresse e-mail valides.';
    } elseif (strlen($password) < 10 || strlen($password) > 72) {
        $error = 'Le mot de passe doit comporter entre 10 et 72 caractères.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        if (!$stmt) {
            error_log('ITCare registration lookup error: ' . mysqli_error($conn));
            $error = 'La structure de la base de données semble incomplète. Lancez install.php.';
        } else {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $lookup_result = mysqli_stmt_get_result($stmt);
            $exists = $lookup_result && mysqli_num_rows($lookup_result) > 0;
            mysqli_stmt_close($stmt);
        }
        if ($error !== '') {
            // Le formulaire réaffiche le message ci-dessus.
        } elseif ($exists) {
            $error = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user'; // Le rôle n'est jamais choisi depuis le formulaire public.
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ssss', $fullname, $email, $hash, $role);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                // E-mail de bienvenue (sans effet si le SMTP n'est pas activé).
                send_smtp_email(
                    $email,
                    $fullname,
                    'Bienvenue sur ITCare Assistant',
                    "Bonjour " . $fullname . ",\n\nVotre compte ITCare Assistant a bien été créé.\nVous pouvez dès maintenant vous connecter pour signaler un incident ou suivre vos demandes."
                );
                flash_set('success', 'Votre compte a été créé. Vous pouvez maintenant vous connecter.');
                redirect('login.php');
            }
            error_log('ITCare registration error: ' . mysqli_stmt_error($stmt));
            $error = 'Impossible de créer le compte. Vérifiez les informations saisies.';
            mysqli_stmt_close($stmt);
        }
    }
}
render_header('Créer un compte');
?>
<div class="auth-shell"><section class="form-card"><div class="intro"><span class="badge">Nouveau compte</span><h1>Créer un compte</h1><p class="muted">Les nouvelles inscriptions reçoivent le rôle utilisateur.</p></div>
<?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action=""><?= csrf_field() ?><div class="field"><label for="fullname">Nom complet</label><input id="fullname" name="fullname" maxlength="100" value="<?= e($fullname) ?>" autocomplete="name" required></div><div class="field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" maxlength="150" value="<?= e($email) ?>" autocomplete="email" required></div><div class="field"><label for="password">Mot de passe</label><input id="password" type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required><p class="help">10 caractères minimum.</p></div><button type="submit">Créer mon compte</button></form>
<p class="auth-footer">Vous avez déjà un compte ? <a href="<?= e(app_url('login.php')) ?>">Se connecter</a></p></section></div>
<?php render_footer(); ?>
