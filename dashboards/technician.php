<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['technician']);
$user_id = current_user_id();
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM tickets WHERE technician_id=? AND status NOT IN ('resolu','ferme')");
mysqli_stmt_bind_param($stmt, 'i', $user_id); mysqli_stmt_execute($stmt); mysqli_stmt_bind_result($stmt, $open_count); mysqli_stmt_fetch($stmt); mysqli_stmt_close($stmt);
$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) FROM interventions WHERE technician_id=?');
mysqli_stmt_bind_param($stmt, 'i', $user_id); mysqli_stmt_execute($stmt); mysqli_stmt_bind_result($stmt, $intervention_count); mysqli_stmt_fetch($stmt); mysqli_stmt_close($stmt);
$stmt = mysqli_prepare($conn, "SELECT id,title,status,priority,created_at FROM tickets WHERE technician_id=? ORDER BY FIELD(status,'nouveau','en_attente','en_cours','resolu','ferme'), created_at DESC LIMIT 8");
mysqli_stmt_bind_param($stmt, 'i', $user_id); mysqli_stmt_execute($stmt); $tickets = mysqli_stmt_get_result($stmt);
render_header('Espace technicien');
render_preference_shortcuts();
?>
<div class="page-head"><div><span class="eyebrow">Espace technicien</span><h1>Bonjour <?= e($_SESSION['user_name']) ?></h1><p>Voici les demandes qui vous sont attribuées.</p></div><a class="button" href="<?= e(app_url('tickets/list.php')) ?>">Voir mes tickets</a></div>
<div class="stat-grid"><div class="stat-card"><span class="stat-icon"><?= ui_icon('wrench') ?></span><span class="stat-label">Tickets à traiter</span><strong><?= (int)$open_count ?></strong><small>Attribués à votre compte</small></div><div class="stat-card stat-green"><span class="stat-icon"><?= ui_icon('check') ?></span><span class="stat-label">Interventions réalisées</span><strong><?= (int)$intervention_count ?></strong><small>Dans l’historique</small></div></div>
<section class="panel"><h2>Mes tickets récents</h2><div class="table-wrap"><table><thead><tr><th>N°</th><th>Demande</th><th>Priorité</th><th>État</th><th>Créé le</th></tr></thead><tbody><?php if (mysqli_num_rows($tickets)): while ($ticket = mysqli_fetch_assoc($tickets)): ?><tr><td>#<?= (int)$ticket['id'] ?></td><td><a href="<?= e(app_url('tickets/view.php?id=' . (int)$ticket['id'])) ?>"><?= e($ticket['title']) ?></a></td><td><span class="badge <?= e(priority_badge_class($ticket['priority'])) ?>"><?= e(priority_label($ticket['priority'])) ?></span></td><td><span class="badge <?= e(status_badge_class($ticket['status'])) ?>"><?= e(status_label($ticket['status'])) ?></span></td><td><?= e($ticket['created_at']) ?></td></tr><?php endwhile; else: ?><tr><td colspan="5" class="empty">Aucun ticket ne vous est attribué actuellement.</td></tr><?php endif; ?></tbody></table></div></section>
<?php mysqli_stmt_close($stmt); render_footer(); ?>
