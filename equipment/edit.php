<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$id || $id<1){http_response_code(400);exit('Identifiant invalide.');}
$stmt=mysqli_prepare($conn,'SELECT * FROM assets WHERE id=?'); mysqli_stmt_bind_param($stmt,'i',$id); mysqli_stmt_execute($stmt); $asset=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)); mysqli_stmt_close($stmt);
if(!$asset){http_response_code(404);exit('Équipement introuvable.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf_token();
 $name=trim((string)($_POST['name']??''));$type=trim((string)($_POST['type']??''));$brand=trim((string)($_POST['brand']??''));$model=trim((string)($_POST['model']??''));$serial=trim((string)($_POST['serial_number']??''));$purchase=trim((string)($_POST['purchase_date']??''));$status=(string)($_POST['status']??'');$user_raw=trim((string)($_POST['user_id']??''));
 $date_valid=$purchase===''||is_valid_date($purchase);
 if($name===''||strlen($name)>150||$type===''||strlen($type)>80){$error='Nom et type obligatoires (150 et 80 caractères maximum).';}
 elseif(!in_array($status,['fonctionnel','en_maintenance','hors_service'],true)){$error='État invalide.';}
 elseif($purchase!==''&&!$date_valid){$error='Date d’achat invalide.';}
 else{
  $brand=$brand!==''?$brand:null;$model=$model!==''?$model:null;$serial=$serial!==''?$serial:null;$purchase=$purchase!==''?$purchase:null;$user_id=$user_raw!==''?(int)$user_raw:null;
  if($user_id!==null){$check=mysqli_prepare($conn,'SELECT id FROM users WHERE id=?');mysqli_stmt_bind_param($check,'i',$user_id);mysqli_stmt_execute($check);$valid=mysqli_num_rows(mysqli_stmt_get_result($check))>0;mysqli_stmt_close($check);if(!$valid)$error='Utilisateur sélectionné introuvable.';}
  if($error===''){
   $stmt=mysqli_prepare($conn,'UPDATE assets SET name=?,type=?,brand=?,model=?,serial_number=?,purchase_date=?,status=?,user_id=? WHERE id=?');
   mysqli_stmt_bind_param($stmt,'sssssssii',$name,$type,$brand,$model,$serial,$purchase,$status,$user_id,$id);
   if(mysqli_stmt_execute($stmt)){mysqli_stmt_close($stmt);flash_set('success','Équipement modifié.');redirect('equipment/list.php');}
   $error=mysqli_stmt_errno($stmt)===1062?'Ce numéro de série est déjà utilisé.':'Modification impossible.';error_log('ITCare equipment update: '.mysqli_stmt_error($stmt));mysqli_stmt_close($stmt);
  }
  $asset=array_merge($asset,['name'=>$name,'type'=>$type,'brand'=>$brand,'model'=>$model,'serial_number'=>$serial,'purchase_date'=>$purchase,'status'=>$status,'user_id'=>$user_id]);
 }
}
$users=mysqli_query($conn,'SELECT id,fullname FROM users ORDER BY fullname');
render_header('Modifier un équipement');
?>
<div class="page-head"><div><h1>Modifier l’équipement #<?= (int)$id ?></h1><p>Mettez à jour les informations de l’équipement.</p></div><a href="<?= e(app_url('equipment/list.php')) ?>">← Retour à la liste</a></div>
<section class="form-card"><?php if($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="POST"><?= csrf_field() ?><div class="form-grid">
<div class="field"><label>Nom *</label><input name="name" maxlength="150" required value="<?= e($asset['name']) ?>"></div><div class="field"><label>Type *</label><input name="type" maxlength="80" required value="<?= e($asset['type']) ?>"></div>
<div class="field"><label>Marque</label><input name="brand" maxlength="100" value="<?= e($asset['brand']) ?>"></div><div class="field"><label>Modèle</label><input name="model" maxlength="100" value="<?= e($asset['model']) ?>"></div>
<div class="field"><label>Numéro de série</label><input name="serial_number" maxlength="150" value="<?= e($asset['serial_number']) ?>"></div><div class="field"><label>Date d’achat</label><input type="date" name="purchase_date" value="<?= e($asset['purchase_date']) ?>"></div>
<div class="field"><label>État</label><select name="status"><option value="fonctionnel" <?= $asset['status']==='fonctionnel'?'selected':'' ?>>Fonctionnel</option><option value="en_maintenance" <?= $asset['status']==='en_maintenance'?'selected':'' ?>>En maintenance</option><option value="hors_service" <?= $asset['status']==='hors_service'?'selected':'' ?>>Hors service</option></select></div>
<div class="field"><label>Attribuer à</label><select name="user_id"><option value="">Non attribué</option><?php while($u=mysqli_fetch_assoc($users)): ?><option value="<?= (int)$u['id'] ?>" <?= (string)$asset['user_id']===(string)$u['id']?'selected':'' ?>><?= e($u['fullname']) ?></option><?php endwhile; ?></select></div>
</div><button type="submit">Enregistrer les modifications</button></form></section>
<?php render_footer(); ?>
