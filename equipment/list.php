<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$sql = "SELECT a.*, u.fullname AS owner_name FROM assets a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC";
$result = mysqli_query($conn, $sql);
if (!$result) { error_log('ITCare equipment list: ' . mysqli_error($conn)); http_response_code(500); exit('Impossible de charger le parc informatique.'); }
render_header('Gestion des équipements');
?>
<div class="page-head"><div><h1>Parc informatique</h1><p>Inventaire des équipements enregistrés dans la plateforme.</p></div><a class="button" href="<?= e(app_url('equipment/add.php')) ?>">+ Ajouter un équipement</a></div>
<section class="panel"><div class="toolbar"><h2>Équipements (<?= mysqli_num_rows($result) ?>)</h2><a href="<?= e(app_url('index.php')) ?>">← Tableau de bord</a></div><div class="table-wrap"><table><thead><tr><th>Équipement</th><th>Type</th><th>Marque / modèle</th><th>N° série</th><th>État</th><th>Attribué à</th><th>Actions</th></tr></thead><tbody>
<?php if (mysqli_num_rows($result)): while ($asset = mysqli_fetch_assoc($result)): ?><tr><td><strong><?= e($asset['name']) ?></strong><br><small class="muted">Ajouté le <?= e($asset['created_at']) ?></small></td><td><?= e($asset['type']) ?></td><td><?= e(trim(($asset['brand'] ?? '') . ' ' . ($asset['model'] ?? ''))) ?: '—' ?></td><td><?= e($asset['serial_number'] ?? '—') ?></td><td><span class="badge <?= $asset['status'] === 'fonctionnel' ? 'success' : ($asset['status'] === 'hors_service' ? 'danger' : 'warning') ?>"><?= e(status_label($asset['status'])) ?></span></td><td><?= e($asset['owner_name'] ?? 'Non attribué') ?></td><td><div class="actions"><a class="button secondary" href="<?= e(app_url('equipment/edit.php?id=' . (int)$asset['id'])) ?>">Modifier</a><form method="POST" action="<?= e(app_url('equipment/delete.php')) ?>" onsubmit="return confirm('Supprimer cet équipement ?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$asset['id'] ?>"><button class="danger" type="submit">Supprimer</button></form></div></td></tr><?php endwhile; else: ?><tr><td colspan="7" class="empty">Aucun équipement enregistré.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php render_footer(); ?>
