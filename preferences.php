<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

// Les raccourcis disponibles dépendent du rôle connecté.
$labels = [
    'dashboard' => 'Tableau de bord',
    'tickets' => 'Tickets',
    'preferences' => 'Préférences',
];

if (in_array($_SESSION['user_role'] ?? '', ['admin', 'user'], true)) {
    $labels['equipment'] = $_SESSION['user_role'] === 'user'
        ? 'Mes équipements'
        : 'Équipements';
}

$preferences = get_preferences();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'toggle_theme') {
        $preferences['theme'] = $preferences['theme'] === 'dark' ? 'light' : 'dark';
        save_preferences($preferences);
        flash_set('success', 'Le thème a été modifié.');
    } elseif ($action === 'save') {
        $preferences['theme'] = (string) ($_POST['theme'] ?? 'light');
        $preferences['page_size'] = (int) ($_POST['page_size'] ?? 10);

        save_preferences($preferences);
        flash_set('success', 'Vos préférences ont été enregistrées.');
    } elseif ($action === 'add_shortcut') {
        $shortcut = (string) ($_POST['shortcut'] ?? '');

        if (array_key_exists($shortcut, $labels)
            && !in_array($shortcut, $preferences['shortcuts'], true)) {
            $preferences['shortcuts'][] = $shortcut;
            save_preferences($preferences);
            flash_set('success', 'Le raccourci a été ajouté.');
        } else {
            flash_set('warning', 'Ce raccourci n’est pas disponible.');
        }
    } elseif ($action === 'remove_shortcut') {
        $shortcut = (string) ($_POST['shortcut'] ?? '');

        $preferences['shortcuts'] = array_values(array_filter(
            $preferences['shortcuts'],
            function ($saved_shortcut) use ($shortcut) {
                return $saved_shortcut !== $shortcut;
            }
        ));

        save_preferences($preferences);
        flash_set('success', 'Le raccourci a été supprimé.');
    } elseif ($action === 'reset') {
        delete_preferences_cookie();
        flash_set('success', 'Vos préférences ont été réinitialisées.');
    } elseif ($action === 'delete_account') {
        // Suppression de son propre compte : mot de passe et case de confirmation obligatoires.
        $account_id = current_user_id();
        $typed_password = (string) ($_POST['password'] ?? '');
        $confirmed = (string) ($_POST['confirm_delete'] ?? '') === '1';

        $stmt = mysqli_prepare($conn, 'SELECT fullname, email, password, role FROM users WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $account_id);
        mysqli_stmt_execute($stmt);
        $account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        $can_delete = false;
        if (!$confirmed) {
            flash_set('warning', 'Cochez la case de confirmation pour supprimer votre compte.');
        } elseif (!$account || !password_verify($typed_password, $account['password'])) {
            flash_set('error', 'Mot de passe incorrect : votre compte n’a pas été supprimé.');
        } else {
            $can_delete = true;
            if ($account['role'] === 'admin') {
                $count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
                $admin_count = $count_result ? (int) (mysqli_fetch_assoc($count_result)['total'] ?? 0) : 0;
                if ($admin_count <= 1) {
                    $can_delete = false;
                    flash_set('error', 'Vous êtes le dernier administrateur : désignez-en un autre avant de supprimer ce compte.');
                }
            }
        }

        if ($can_delete) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $account_id);
            $deleted = mysqli_stmt_execute($stmt);
            if (!$deleted) {
                error_log('ITCare self account delete: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            if ($deleted) {
                // E-mail de confirmation (sans effet si le SMTP n'est pas activé).
                send_smtp_email(
                    $account['email'],
                    $account['fullname'],
                    'Votre compte ITCare Assistant a été supprimé',
                    "Bonjour " . $account['fullname'] . ",\n\nVotre compte ITCare Assistant a bien été supprimé à votre demande.\nSi vous n’êtes pas à l’origine de cette action, contactez un administrateur."
                );
                $_SESSION = [];
                session_regenerate_id(true);
                delete_preferences_cookie();
                flash_set('success', 'Votre compte a été supprimé.');
                redirect('login.php');
            }
            flash_set('error', 'La suppression du compte est impossible pour le moment.');
        }
    }

    redirect('preferences.php');
}

render_header('Mes préférences');
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Personnalisation</span>
        <h1>Mes préférences</h1>
        <p>Choisissez l’apparence de l’application et gardez vos pages préférées à portée de main.</p>
    </div>
</div>

<div class="grid-2">
    <section class="form-card">
        <h2>Apparence et affichage</h2>
        <p class="muted">Ces réglages sont enregistrés dans votre navigateur pendant 30 jours.</p>

        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">

            <div class="field">
                <label for="theme">Thème de l’application</label>
                <select id="theme" name="theme">
                    <option value="light" <?= $preferences['theme'] === 'light' ? 'selected' : '' ?>>Clair</option>
                    <option value="dark" <?= $preferences['theme'] === 'dark' ? 'selected' : '' ?>>Sombre</option>
                </select>
            </div>

            <div class="field">
                <label for="page_size">Tickets affichés par page</label>
                <select id="page_size" name="page_size">
                    <?php foreach ([10, 20, 50] as $number): ?>
                        <option value="<?= $number ?>" <?= $preferences['page_size'] === $number ? 'selected' : '' ?>>
                            <?= $number ?> tickets
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="help">Ce réglage concerne la liste des tickets.</p>
            </div>

            <button type="submit">Enregistrer les préférences</button>
        </form>
    </section>

    <section class="form-card">
        <h2>Mes raccourcis favoris</h2>
        <p class="muted">Ajoutez les pages que vous consultez le plus souvent.</p>

        <div class="shortcuts shortcut-list">
            <?php if (empty($preferences['shortcuts'])): ?>
                <span class="muted">Vous n’avez pas encore ajouté de raccourci.</span>
            <?php endif; ?>

            <?php foreach ($preferences['shortcuts'] as $shortcut): ?>
                <?php if (isset($labels[$shortcut])): ?>
                    <form method="POST" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_shortcut">
                        <input type="hidden" name="shortcut" value="<?= e($shortcut) ?>">
                        <span class="badge"><?= e($labels[$shortcut]) ?></span>
                        <button class="danger" type="submit" title="Supprimer ce raccourci" aria-label="Supprimer le raccourci <?= e($labels[$shortcut]) ?>">×</button>
                    </form>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php
        $available_shortcuts = array_diff_key($labels, array_flip($preferences['shortcuts']));
        ?>

        <?php if (!empty($available_shortcuts)): ?>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_shortcut">

                <div class="field">
                    <label for="shortcut">Ajouter un raccourci</label>
                    <select id="shortcut" name="shortcut" required>
                        <?php foreach ($available_shortcuts as $key => $label): ?>
                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="secondary" type="submit">Ajouter aux favoris</button>
            </form>
        <?php else: ?>
            <p class="help">Tous les raccourcis disponibles ont été ajoutés.</p>
        <?php endif; ?>
    </section>
</div>

<section class="panel settings-reset">
    <h2>Réinitialiser les préférences</h2>
    <p class="muted">Cette action supprime le cookie et rétablit les valeurs par défaut.</p>

    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset">
        <button class="danger" type="submit">Réinitialiser mes préférences</button>
    </form>
</section>

<section class="panel danger-zone">
    <h2>Supprimer mon compte</h2>
    <p class="muted">Cette action est définitive. Vos tickets et équipements restent enregistrés, mais ne seront plus rattachés à votre nom.</p>

    <form method="POST" onsubmit="return confirm('Supprimer définitivement votre compte ?');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_account">

        <div class="field">
            <label for="delete_password">Confirmez avec votre mot de passe</label>
            <input id="delete_password" type="password" name="password" autocomplete="current-password" required>
        </div>

        <label class="check-line">
            <input type="checkbox" name="confirm_delete" value="1" required>
            <span>Je comprends que cette action est irréversible.</span>
        </label>

        <button class="danger" type="submit">Supprimer mon compte</button>
    </form>
</section>

<?php render_footer(); ?>
