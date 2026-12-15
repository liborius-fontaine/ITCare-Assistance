<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$role = $_SESSION['user_role'];
$user_id = current_user_id();
$where = '';

// Chaque rôle ne consulte que les tickets auxquels il a droit.
if ($role === 'technician') {
    $where = ' WHERE t.technician_id = ?';
} elseif ($role === 'user') {
    $where = ' WHERE t.user_id = ?';
} elseif ($role !== 'admin') {
    http_response_code(403);
    exit('Accès refusé.');
}

// Compte les tickets avant de calculer la pagination.
$count_sql = 'SELECT COUNT(*) AS total FROM tickets t' . $where;
$count_statement = mysqli_prepare($conn, $count_sql);

if ($role !== 'admin') {
    mysqli_stmt_bind_param($count_statement, 'i', $user_id);
}

mysqli_stmt_execute($count_statement);
$count_result = mysqli_stmt_get_result($count_statement);
$total = (int) (mysqli_fetch_assoc($count_result)['total'] ?? 0);
mysqli_stmt_close($count_statement);

$preferences = get_preferences();
$page_size = (int) $preferences['page_size'];
$page = max(1, (int) ($_GET['page'] ?? 1));
$pages = max(1, (int) ceil($total / $page_size));
$page = min($page, $pages);
$offset = ($page - 1) * $page_size;

// LIMIT et OFFSET sont des nombres issus de valeurs vérifiées ci-dessus.
$sql = 'SELECT t.id, t.title, t.priority, t.status, t.created_at,
               u.fullname AS requester, tech.fullname AS technician
        FROM tickets t
        LEFT JOIN users u ON u.id = t.user_id
        LEFT JOIN users tech ON tech.id = t.technician_id'
    . $where
    . ' ORDER BY t.created_at DESC LIMIT ' . $page_size . ' OFFSET ' . $offset;

$statement = mysqli_prepare($conn, $sql);

if ($role !== 'admin') {
    mysqli_stmt_bind_param($statement, 'i', $user_id);
}

mysqli_stmt_execute($statement);
$result = mysqli_stmt_get_result($statement);

if ($role === 'user') {
    $title = 'Mes tickets';
    $description = 'Retrouvez vos demandes et suivez leur avancement.';
} elseif ($role === 'technician') {
    $title = 'Mes tickets attribués';
    $description = 'Consultez les incidents qui vous ont été confiés.';
} else {
    $title = 'Gestion des tickets';
    $description = 'Consultez l’ensemble des incidents signalés sur la plateforme.';
}

render_header($title);
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Suivi des demandes</span>
        <h1><?= e($title) ?></h1>
        <p><?= e($description) ?></p>
    </div>

    <?php if ($role === 'user'): ?>
        <a class="button" href="<?= e(app_url('tickets/add.php')) ?>">+ Créer un ticket</a>
    <?php endif; ?>
</div>

<section class="panel">
    <div class="toolbar">
        <h2><?= $total ?> ticket(s)</h2>
        <span class="muted">
            Affichage <?= $total > 0 ? $offset + 1 : 0 ?> à <?= min($offset + $page_size, $total) ?> sur <?= $total ?>
        </span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Demandeur</th>
                    <th>Technicien</th>
                    <th>Priorité</th>
                    <th>État</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($ticket = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td>
                                <strong>#<?= (int) $ticket['id'] ?></strong><br>
                                <a href="<?= e(app_url('tickets/view.php?id=' . (int) $ticket['id'])) ?>">
                                    <?= e($ticket['title']) ?>
                                </a>
                            </td>
                            <td><?= e($ticket['requester'] ?? 'Compte supprimé') ?></td>
                            <td><?= e($ticket['technician'] ?? 'Non attribué') ?></td>
                            <td>
                                <span class="badge <?= e(priority_badge_class($ticket['priority'])) ?>">
                                    <?= e(priority_label($ticket['priority'])) ?>
                                </span>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($ticket['status'])) ?>"><?= e(status_label($ticket['status'])) ?></span></td>
                            <td><?= e($ticket['created_at']) ?></td>
                            <td>
                                <a href="<?= e(app_url('tickets/view.php?id=' . (int) $ticket['id'])) ?>">Ouvrir →</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty">Aucun ticket à afficher.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <div class="toolbar pagination">
            <span class="muted">Page <?= $page ?> / <?= $pages ?></span>
            <div class="actions">
                <?php if ($page > 1): ?>
                    <a class="button secondary" href="<?= e(app_url('tickets/list.php?page=' . ($page - 1))) ?>">← Précédent</a>
                <?php endif; ?>
                <?php if ($page < $pages): ?>
                    <a class="button secondary" href="<?= e(app_url('tickets/list.php?page=' . ($page + 1))) ?>">Suivant →</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php
mysqli_stmt_close($statement);
render_footer();
?>
