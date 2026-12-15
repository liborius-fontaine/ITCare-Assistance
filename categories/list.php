<?php
require_once __DIR__ . '/../includes/auth.php';require_role(['admin']);
$result=mysqli_query($conn,'SELECT c.id,c.name,c.description,COUNT(tc.ticket_id) AS ticket_count FROM categories c LEFT JOIN ticket_categories tc ON tc.category_id=c.id GROUP BY c.id, c.name, c.description ORDER BY c.name');
render_header('Catégories');
?>
<div class="page-head"><div><h1>Catégories d’incident</h1><p>Les tickets peuvent être associés à plusieurs catégories : relation many-to-many.</p></div><a class="button" href="<?=e(app_url('categories/add.php'))?>">+ Nouvelle catégorie</a></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Catégorie</th><th>Description</th><th>Tickets associés</th><th>Actions</th></tr></thead><tbody><?php if($result&&mysqli_num_rows($result)):while($c=mysqli_fetch_assoc($result)):?><tr><td><strong><?=e($c['name'])?></strong></td><td><?=e($c['description']??'')?></td><td><?= (int)$c['ticket_count'] ?></td><td><div class="actions"><a class="button secondary" href="<?=e(app_url('categories/edit.php?id='.(int)$c['id']))?>">Modifier</a><form method="POST" action="<?=e(app_url('categories/delete.php'))?>" onsubmit="return confirm('Supprimer cette catégorie ? Elle sera retirée des tickets associés.');"><?=csrf_field()?><input type="hidden" name="id" value="<?=(int)$c['id']?>"><button class="danger" type="submit">Supprimer</button></form></div></td></tr><?php endwhile;else:?><tr><td colspan="4" class="empty">Aucune catégorie.</td></tr><?php endif;?></tbody></table></div></section>
<?php render_footer();?>
