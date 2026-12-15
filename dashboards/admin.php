<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
function dashboard_count($conn, string $sql): int {
    $result = mysqli_query($conn, $sql);
    if (!$result) { error_log('ITCare dashboard count error: ' . mysqli_error($conn)); return 0; }
    $row = mysqli_fetch_row($result);
    return (int)($row[0] ?? 0);
}
$open_tickets = dashboard_count($conn, "SELECT COUNT(*) FROM tickets WHERE status IN ('nouveau','en_attente')");
$in_progress = dashboard_count($conn, "SELECT COUNT(*) FROM tickets WHERE status='en_cours'");
$urgent_tickets = dashboard_count($conn, "SELECT COUNT(*) FROM tickets WHERE priority='critique' AND status NOT IN ('resolu','ferme')");
$assigned_assets = dashboard_count($conn, 'SELECT COUNT(*) FROM assets WHERE user_id IS NOT NULL');
// Répartition des tickets par état (alimente le graphique en barre du tableau de bord).
$status_counts = ['nouveau' => 0, 'en_attente' => 0, 'en_cours' => 0, 'resolu' => 0, 'ferme' => 0];
$status_result = mysqli_query($conn, 'SELECT status, COUNT(*) AS n FROM tickets GROUP BY status');
if ($status_result) {
    while ($status_row = mysqli_fetch_assoc($status_result)) {
        if (isset($status_counts[$status_row['status']])) {
            $status_counts[$status_row['status']] = (int)$status_row['n'];
        }
    }
} else {
    error_log('ITCare dashboard status distribution error: ' . mysqli_error($conn));
}
$status_total = array_sum($status_counts);
$recent = mysqli_query($conn, "SELECT t.id, t.title, t.status, t.priority, t.created_at, u.fullname FROM tickets t LEFT JOIN users u ON u.id=t.user_id ORDER BY t.created_at DESC LIMIT 6");
render_header('Tableau de bord administrateur');
render_preference_shortcuts();
?>
<div class="page-head"><div><span class="eyebrow">Bonjour <?= e($_SESSION['user_name']) ?> · Vue d’ensemble</span><h1>Tableau de bord</h1><p>L’activité du support et l’état du parc informatique, en un coup d’œil.</p></div><a class="button" href="<?= e(app_url('equipment/add.php')) ?>"><?= ui_icon('plus', 'icon icon-sm') ?> Nouvel équipement</a></div>
<div class="stat-grid">
    <div class="stat-card stat-cyan"><span class="stat-icon"><?= ui_icon('ticket') ?></span><span class="stat-label">Tickets ouverts</span><strong><?= $open_tickets ?></strong><small>Demandes à prendre en charge</small></div>
    <div class="stat-card stat-blue"><span class="stat-icon"><?= ui_icon('wrench') ?></span><span class="stat-label">En cours</span><strong><?= $in_progress ?></strong><small>Demandes en traitement</small></div>
    <div class="stat-card stat-magenta"><span class="stat-icon"><?= ui_icon('alert') ?></span><span class="stat-label">Urgents</span><strong><?= $urgent_tickets ?></strong><small>À examiner en priorité</small></div>
    <div class="stat-card stat-green"><span class="stat-icon"><?= ui_icon('equipment') ?></span><span class="stat-label">Équipements attribués</span><strong><?= $assigned_assets ?></strong><small>Matériels liés à un utilisateur</small></div>
</div>
<div class="grid-2 dash-row">
    <section class="panel">
        <h2>Répartition des tickets</h2>
        <?php if ($status_total > 0): ?>
            <div class="dist-bar" role="img" aria-label="Répartition des tickets par état">
                <?php foreach ($status_counts as $status_key => $status_n): ?>
                    <?php if ($status_n > 0): ?><span class="dist-seg seg-<?= e($status_key) ?>" style="width: <?= number_format($status_n * 100 / $status_total, 2, '.', '') ?>%" title="<?= e(status_label($status_key)) ?> : <?= (int)$status_n ?>"></span><?php endif; ?>
                <?php endforeach; ?>
            </div>
            <ul class="dist-legend">
                <?php foreach ($status_counts as $status_key => $status_n): ?>
                    <li><span class="dot seg-<?= e($status_key) ?>"></span><span class="dist-name"><?= e(status_label($status_key)) ?></span><strong><?= (int)$status_n ?></strong><small><?= (int)round($status_n * 100 / $status_total) ?> %</small></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="empty">Aucun ticket pour le moment.</p>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Administration rapide</h2>
        <div class="quick-links">
            <a href="<?= e(app_url('users/list.php')) ?>"><span class="quick-icon"><?= ui_icon('users') ?></span><span><strong>Utilisateurs</strong><small>Comptes et rôles</small></span></a>
            <a href="<?= e(app_url('equipment/list.php')) ?>"><span class="quick-icon"><?= ui_icon('equipment') ?></span><span><strong>Équipements</strong><small>Inventaire du parc</small></span></a>
            <a href="<?= e(app_url('categories/list.php')) ?>"><span class="quick-icon"><?= ui_icon('tag') ?></span><span><strong>Catégories</strong><small>Types d’incidents</small></span></a>
            <a href="<?= e(app_url('tickets/list.php')) ?>"><span class="quick-icon"><?= ui_icon('ticket') ?></span><span><strong>Tickets</strong><small>Suivi et affectation</small></span></a>
        </div>
    </section>
</div>
<section class="panel"><div class="toolbar"><h2>Tickets récents</h2><a href="<?= e(app_url('tickets/list.php')) ?>">Voir tous les tickets →</a></div><div class="table-wrap"><table><thead><tr><th>N°</th><th>Demande</th><th>Demandeur</th><th>Priorité</th><th>État</th><th>Créé le</th></tr></thead><tbody><?php if ($recent && mysqli_num_rows($recent)): while ($row = mysqli_fetch_assoc($recent)): ?><tr><td>#<?= (int)$row['id'] ?></td><td><a href="<?= e(app_url('tickets/view.php?id=' . (int)$row['id'])) ?>"><?= e($row['title']) ?></a></td><td><?= e($row['fullname'] ?? 'Compte supprimé') ?></td><td><span class="badge <?= e(priority_badge_class($row['priority'])) ?>"><?= e(priority_label($row['priority'])) ?></span></td><td><span class="badge <?= e(status_badge_class($row['status'])) ?>"><?= e(status_label($row['status'])) ?></span></td><td><?= e($row['created_at']) ?></td></tr><?php endwhile; else: ?><tr><td colspan="6" class="empty">Aucun ticket pour le moment.</td></tr><?php endif; ?></tbody></table></div></section>
<?php render_footer(); ?>
