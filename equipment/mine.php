<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['user']);
$user_id=current_user_id();$stmt=mysqli_prepare($conn,'SELECT id,name,type,brand,model,serial_number,status,purchase_date FROM assets WHERE user_id=? ORDER BY name');mysqli_stmt_bind_param($stmt,'i',$user_id);mysqli_stmt_execute($stmt);$result=mysqli_stmt_get_result($stmt);
render_header('Mes équipements');
?>
<div class="page-head"><div><h1>Mes équipements</h1><p>Équipements informatiques attribués à votre compte.</p></div><a class="button" href="<?= e(app_url('tickets/add.php')) ?>">Déclarer un incident</a></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Nom</th><th>Type</th><th>Marque / modèle</th><th>Numéro de série</th><th>État</th><th>Date d’achat</th></tr></thead><tbody><?php if(mysqli_num_rows($result)):while($a=mysqli_fetch_assoc($result)):?><tr><td><?=e($a['name'])?></td><td><?=e($a['type'])?></td><td><?=e(trim(($a['brand']??'').' '.($a['model']??'')))?></td><td><?=e($a['serial_number']??'—')?></td><td><span class="badge <?=e(status_badge_class($a['status']))?>"><?=e(status_label($a['status']))?></span></td><td><?=e($a['purchase_date']??'—')?></td></tr><?php endwhile;else:?><tr><td colspan="6" class="empty">Aucun équipement ne vous est actuellement attribué. Contactez l’administrateur si nécessaire.</td></tr><?php endif;?></tbody></table></div></section>
<?php mysqli_stmt_close($stmt);render_footer();?>
