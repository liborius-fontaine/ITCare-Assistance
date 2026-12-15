<?php
require_once __DIR__ . '/../includes/auth.php';require_role(['user']);
$error='';$title='';$description='';$priority='normale';$asset_id='';$selected=[];
$assets_stmt=mysqli_prepare($conn,'SELECT id,name,type FROM assets WHERE user_id=? ORDER BY name');$uid=current_user_id();mysqli_stmt_bind_param($assets_stmt,'i',$uid);mysqli_stmt_execute($assets_stmt);$assets=mysqli_stmt_get_result($assets_stmt);
$categories=mysqli_query($conn,'SELECT id,name,description FROM categories ORDER BY name');
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf_token();$title=trim((string)($_POST['title']??''));$description=trim((string)($_POST['description']??''));$priority=(string)($_POST['priority']??'normale');$asset_raw=trim((string)($_POST['asset_id']??''));$asset_id=$asset_raw;$raw_categories=is_array($_POST['categories']??null)?$_POST['categories']:[];$selected=array_values(array_unique(array_filter(array_map('intval',$raw_categories),fn($v)=>$v>0)));
 if($title===''||strlen($title)>200||$description===''){ $error='Le titre (200 caractères maximum) et la description sont obligatoires.';}
 elseif(!in_array($priority,['basse','normale','haute','critique'],true)){$error='Priorité invalide.';}
 else{
  $asset=null;if($asset_raw!==''){$asset=(int)$asset_raw;$check=mysqli_prepare($conn,'SELECT id FROM assets WHERE id=? AND user_id=?');mysqli_stmt_bind_param($check,'ii',$asset,$uid);mysqli_stmt_execute($check);$valid=mysqli_num_rows(mysqli_stmt_get_result($check))>0;mysqli_stmt_close($check);if(!$valid)$error='L’équipement sélectionné ne vous appartient pas ou n’existe plus.';}
  if($error===''){
   $valid_categories=[];foreach($selected as $category_id){$check=mysqli_prepare($conn,'SELECT id FROM categories WHERE id=?');mysqli_stmt_bind_param($check,'i',$category_id);mysqli_stmt_execute($check);$found=mysqli_num_rows(mysqli_stmt_get_result($check))>0;mysqli_stmt_close($check);if($found)$valid_categories[]=$category_id;}
   if(count($valid_categories)!==count($selected))$error='Une catégorie sélectionnée est invalide.';
   else{
    mysqli_begin_transaction($conn);
    $stmt=mysqli_prepare($conn,"INSERT INTO tickets(title,description,priority,status,user_id,asset_id) VALUES(?,?,?,'nouveau',?,?)");mysqli_stmt_bind_param($stmt,'sssii',$title,$description,$priority,$uid,$asset);
    $ok=mysqli_stmt_execute($stmt);$ticket_id=$ok?(int)mysqli_insert_id($conn):0;mysqli_stmt_close($stmt);
    if($ok&&$valid_categories){$map=mysqli_prepare($conn,'INSERT INTO ticket_categories(ticket_id,category_id) VALUES(?,?)');foreach($valid_categories as $category_id){mysqli_stmt_bind_param($map,'ii',$ticket_id,$category_id);if(!mysqli_stmt_execute($map)){$ok=false;break;}}mysqli_stmt_close($map);}
    if($ok){mysqli_commit($conn);$mail_body="Bonjour ".$_SESSION['user_name'].",\n\nVotre demande #".$ticket_id." a été enregistrée.\nTitre : ".$title."\nPriorité : ".priority_label($priority)."\n\nVous pouvez suivre son évolution depuis votre espace ITCare Assistant.";send_smtp_email($_SESSION['user_email'],$_SESSION['user_name'],'Confirmation de création du ticket #'.$ticket_id,$mail_body);flash_set('success','Votre ticket a été créé.');redirect('tickets/view.php?id='.$ticket_id);}
    mysqli_rollback($conn);$error='Création du ticket impossible. Réessayez.';error_log('ITCare ticket create: '.mysqli_error($conn));
   }
  }
 }
}
render_header('Créer un ticket');
?>
<div class="page-head"><div><h1>Déclarer un incident</h1><p>Décrivez le problème rencontré. Un technicien pourra ensuite être affecté à la demande.</p></div><a href="<?=e(app_url('tickets/list.php'))?>">← Mes tickets</a></div>
<section class="form-card"><?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?><form method="POST"><?=csrf_field()?>
<div class="field"><label for="title">Titre de l’incident *</label><input id="title" name="title" maxlength="200" required value="<?=e($title)?>" placeholder="Ex. Impossible de se connecter au Wi-Fi"></div>
<div class="field"><label for="description">Description détaillée *</label><textarea id="description" name="description" required><?=e($description)?></textarea><p class="help">Précisez le contexte, le message d’erreur éventuel et les actions déjà essayées.</p></div>
<div class="form-grid"><div class="field"><label for="priority">Priorité</label><select id="priority" name="priority"><?php foreach(['basse'=>'Basse','normale'=>'Normale','haute'=>'Haute','critique'=>'Urgente'] as $k=>$v):?><option value="<?=e($k)?>" <?=$priority===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></div><div class="field"><label for="asset_id">Équipement concerné</label><select id="asset_id" name="asset_id"><option value="">Non précisé</option><?php while($a=mysqli_fetch_assoc($assets)):?><option value="<?= (int)$a['id']?>" <?= (string)$asset_id===(string)$a['id']?'selected':''?>><?=e($a['name'].' — '.$a['type'])?></option><?php endwhile;?></select></div></div>
<div class="field"><label>Catégories (plusieurs choix possibles)</label><div class="check-list"><?php while($c=mysqli_fetch_assoc($categories)):?><label class="check-item"><input type="checkbox" name="categories[]" value="<?=(int)$c['id']?>" <?=in_array((int)$c['id'],$selected,true)?'checked':''?>><?=e($c['name'])?></label><?php endwhile;?></div></div>
<button type="submit">Envoyer le ticket</button></form></section>
<?php mysqli_stmt_close($assets_stmt);render_footer();?>
