<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

$statement = mysqli_prepare($conn, 'SELECT * FROM tickets WHERE id = ?');
mysqli_stmt_bind_param($statement, 'i', $id);
mysqli_stmt_execute($statement);
$ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
mysqli_stmt_close($statement);

if (!$ticket) {
    http_response_code(404);
    exit('Ticket introuvable.');
}

$error = '';
$original_status = $ticket['status'];
$current_categories = [];

// Récupère les catégories actuellement liées au ticket.
$category_statement = mysqli_prepare(
    $conn,
    'SELECT category_id FROM ticket_categories WHERE ticket_id = ?'
);
mysqli_stmt_bind_param($category_statement, 'i', $id);
mysqli_stmt_execute($category_statement);
$category_result = mysqli_stmt_get_result($category_statement);

while ($row = mysqli_fetch_assoc($category_result)) {
    $current_categories[] = (int) $row['category_id'];
}

mysqli_stmt_close($category_statement);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $priority = (string) ($_POST['priority'] ?? '');
    $status = (string) ($_POST['status'] ?? '');
    $technician_raw = trim((string) ($_POST['technician_id'] ?? ''));
    $asset_raw = trim((string) ($_POST['asset_id'] ?? ''));

    $raw_categories = is_array($_POST['categories'] ?? null)
        ? $_POST['categories']
        : [];
    $selected_categories = array_values(array_unique(array_filter(
        array_map('intval', $raw_categories),
        function ($category_id) {
            return $category_id > 0;
        }
    )));

    // Garde les valeurs saisies si le formulaire doit être corrigé.
    $current_categories = $selected_categories;
    $ticket['title'] = $title;
    $ticket['description'] = $description;
    $ticket['priority'] = $priority;
    $ticket['status'] = $status;
    $ticket['technician_id'] = $technician_raw !== '' ? (int) $technician_raw : null;
    $ticket['asset_id'] = $asset_raw !== '' ? (int) $asset_raw : null;

    if ($title === '' || strlen($title) > 200 || $description === '') {
        $error = 'Le titre et la description sont obligatoires. Le titre est limité à 200 caractères.';
    } elseif (!in_array($priority, ['basse', 'normale', 'haute', 'critique'], true)
        || !in_array($status, ['nouveau', 'en_attente', 'en_cours', 'resolu', 'ferme'], true)) {
        $error = 'La priorité ou l’état sélectionné est invalide.';
    } else {
        $technician_id = $technician_raw !== '' ? (int) $technician_raw : null;
        $asset_id = $asset_raw !== '' ? (int) $asset_raw : null;

        // Vérifie que le compte choisi possède bien le rôle technicien.
        if ($technician_id !== null) {
            $check = mysqli_prepare(
                $conn,
                "SELECT id FROM users WHERE id = ? AND role = 'technician'"
            );
            mysqli_stmt_bind_param($check, 'i', $technician_id);
            mysqli_stmt_execute($check);
            $technician_exists = mysqli_num_rows(mysqli_stmt_get_result($check)) > 0;
            mysqli_stmt_close($check);

            if (!$technician_exists) {
                $error = 'Le technicien sélectionné est introuvable.';
            }
        }

        // Vérifie que l’équipement existe.
        if ($asset_id !== null && $error === '') {
            $check = mysqli_prepare($conn, 'SELECT id FROM assets WHERE id = ?');
            mysqli_stmt_bind_param($check, 'i', $asset_id);
            mysqli_stmt_execute($check);
            $asset_exists = mysqli_num_rows(mysqli_stmt_get_result($check)) > 0;
            mysqli_stmt_close($check);

            if (!$asset_exists) {
                $error = 'L’équipement sélectionné est introuvable.';
            }
        }

        // Vérifie que toutes les catégories envoyées existent.
        $valid_categories = [];

        if ($error === '') {
            foreach ($selected_categories as $category_id) {
                $check = mysqli_prepare($conn, 'SELECT id FROM categories WHERE id = ?');
                mysqli_stmt_bind_param($check, 'i', $category_id);
                mysqli_stmt_execute($check);
                $category_exists = mysqli_num_rows(mysqli_stmt_get_result($check)) > 0;
                mysqli_stmt_close($check);

                if ($category_exists) {
                    $valid_categories[] = $category_id;
                }
            }

            if (count($valid_categories) !== count($selected_categories)) {
                $error = 'Une des catégories sélectionnées est invalide.';
            }
        }

        if ($error === '') {
            mysqli_begin_transaction($conn);
            $old_status = $original_status;

            $update = mysqli_prepare(
                $conn,
                'UPDATE tickets
                 SET title = ?, description = ?, priority = ?, status = ?,
                     technician_id = ?, asset_id = ?
                 WHERE id = ?'
            );
            mysqli_stmt_bind_param(
                $update,
                'ssssiii',
                $title,
                $description,
                $priority,
                $status,
                $technician_id,
                $asset_id,
                $id
            );
            $ok = mysqli_stmt_execute($update);
            mysqli_stmt_close($update);

            // Remplace les anciennes associations par les nouvelles.
            if ($ok) {
                $delete_categories = mysqli_prepare(
                    $conn,
                    'DELETE FROM ticket_categories WHERE ticket_id = ?'
                );
                mysqli_stmt_bind_param($delete_categories, 'i', $id);
                $ok = mysqli_stmt_execute($delete_categories);
                mysqli_stmt_close($delete_categories);
            }

            if ($ok && !empty($valid_categories)) {
                $insert_category = mysqli_prepare(
                    $conn,
                    'INSERT INTO ticket_categories (ticket_id, category_id) VALUES (?, ?)'
                );

                foreach ($valid_categories as $category_id) {
                    mysqli_stmt_bind_param($insert_category, 'ii', $id, $category_id);

                    if (!mysqli_stmt_execute($insert_category)) {
                        $ok = false;
                        break;
                    }
                }

                mysqli_stmt_close($insert_category);
            }

            if ($ok) {
                mysqli_commit($conn);

                if ($old_status !== $status) {
                    notify_ticket_owner(
                        $conn,
                        $id,
                        'Mise à jour de votre ticket #' . $id,
                        'L’état de votre ticket a été modifié : ' . status_label($status) . '.'
                    );
                }

                flash_set('success', 'Le ticket a été modifié.');
                redirect('tickets/view.php?id=' . $id);
            }

            mysqli_rollback($conn);
            error_log('ITCare ticket edit: ' . mysqli_error($conn));
            $error = 'La modification du ticket est impossible pour le moment.';
        }
    }
}

$technicians = mysqli_query(
    $conn,
    "SELECT id, fullname FROM users WHERE role = 'technician' ORDER BY fullname"
);
$assets = mysqli_query($conn, 'SELECT id, name FROM assets ORDER BY name');
$categories = mysqli_query($conn, 'SELECT id, name FROM categories ORDER BY name');

render_header('Modifier le ticket #' . $id);
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Administration</span>
        <h1>Modifier le ticket #<?= (int) $id ?></h1>
        <p>Modifiez la demande, son état ou son affectation.</p>
    </div>
    <a href="<?= e(app_url('tickets/view.php?id=' . (int) $id)) ?>">← Retour au ticket</a>
</div>

<section class="form-card">
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>

        <div class="field">
            <label for="title">Titre *</label>
            <input id="title" name="title" maxlength="200" required value="<?= e($ticket['title']) ?>">
        </div>

        <div class="field">
            <label for="description">Description *</label>
            <textarea id="description" name="description" required><?= e($ticket['description']) ?></textarea>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="priority">Priorité</label>
                <select id="priority" name="priority">
                    <?php foreach (['basse' => 'Basse', 'normale' => 'Normale', 'haute' => 'Haute', 'critique' => 'Urgente'] as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $ticket['priority'] === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="status">État</label>
                <select id="status" name="status">
                    <?php foreach (['nouveau' => 'Ouvert', 'en_attente' => 'En attente', 'en_cours' => 'En cours', 'resolu' => 'Résolu', 'ferme' => 'Fermé'] as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $ticket['status'] === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="technician_id">Technicien affecté</label>
                <select id="technician_id" name="technician_id">
                    <option value="">Non attribué</option>
                    <?php while ($technician = mysqli_fetch_assoc($technicians)): ?>
                        <option value="<?= (int) $technician['id'] ?>" <?= (string) $ticket['technician_id'] === (string) $technician['id'] ? 'selected' : '' ?>>
                            <?= e($technician['fullname']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="field">
            <label for="asset_id">Équipement associé</label>
            <select id="asset_id" name="asset_id">
                <option value="">Non précisé</option>
                <?php while ($asset = mysqli_fetch_assoc($assets)): ?>
                    <option value="<?= (int) $asset['id'] ?>" <?= (string) $ticket['asset_id'] === (string) $asset['id'] ? 'selected' : '' ?>>
                        <?= e($asset['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="field">
            <label>Catégories</label>
            <div class="check-list">
                <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                    <label class="check-item">
                        <input
                            type="checkbox"
                            name="categories[]"
                            value="<?= (int) $category['id'] ?>"
                            <?= in_array((int) $category['id'], $current_categories, true) ? 'checked' : '' ?>
                        >
                        <?= e($category['name']) ?>
                    </label>
                <?php endwhile; ?>
            </div>
        </div>

        <button type="submit">Enregistrer les modifications</button>
    </form>
</section>

<?php render_footer(); ?>
