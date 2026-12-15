<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);if(!$id||$id<1){http_response_code(400);exit('Identifiant invalide.');}
$stmt=mysqli_prepare($conn,'SELECT id,fullname,email,role FROM users WHERE id=?');mysqli_stmt_bind_param($stmt,'i',$id);mysqli_stmt_execute($stmt);$user=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));mysqli_stmt_close($stmt);if(!$user){http_response_code(404);exit('Utilisateur introuvable.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf_token();$fullname=trim((string)($_POST['fullname']??''));$email=trim((string)($_POST['email']??''));$submitted_role=(string)($_POST['role']??$user['role']);
 $role=((int)$id===current_user_id())?$user['role']:$submitted_role;
 if($fullname===''||strlen($fullname)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150){$error='Nom complet ou adresse e-mail invalide.';}
 elseif(!in_array($role,['admin','technician','user'],true)){$error='Rôle invalide.';}
 else{
  if($user['role']==='admin'&&$role!=='admin'){$count_result=mysqli_query($conn,"SELECT COUNT(*) AS total FROM users WHERE role='admin'");$admin_count=(int)(mysqli_fetch_assoc($count_result)['total']??0);if($admin_count<=1)$error='Impossible de rétrograder le dernier administrateur.';}
  if($error===''){
   $stmt=mysqli_prepare($conn,'UPDATE users SET fullname=?,email=?,role=? WHERE id=?');mysqli_stmt_bind_param($stmt,'sssi',$fullname,$email,$role,$id);
   if(mysqli_stmt_execute($stmt)){mysqli_stmt_close($stmt);flash_set('success','Compte utilisateur modifié.');redirect('users/list.php');}
   $error=mysqli_stmt_errno($stmt)===1062?'Cette adresse e-mail est déjà utilisée.':'Modification impossible.';error_log('ITCare user update: '.mysqli_stmt_error($stmt));mysqli_stmt_close($stmt);
   $user=array_merge($user,['fullname'=>$fullname,'email'=>$email,'role'=>$role]);
  }
 }
}
render_header('Modifier un utilisateur');
?>
<div class="page-head"><div><h1>Modifier un compte</h1><p>Compte #<?= (int)$id ?>. Les mots de passe ne sont jamais affichés.</p></div><a href="<?=e(app_url('users/list.php'))?>">← Retour aux utilisateurs</a></div>
<section class="form-card"><?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?><form method="POST"><?=csrf_field()?><div class="field"><label for="fullname">Nom complet</label><input id="fullname" name="fullname" maxlength="100" required value="<?=e($user['fullname'])?>"></div><div class="field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" maxlength="150" required value="<?=e($user['email'])?>"></div><div class="field"><label for="role">Rôle</label><?php if((int)$id===current_user_id()):?><input type="text" value="<?=e($user['role'])?> (non modifiable depuis votre propre compte)" disabled><?php else:?><select id="role" name="role"><option value="user" <?=$user['role']==='user'?'selected':''?>>Utilisateur</option><option value="technician" <?=$user['role']==='technician'?'selected':''?>>Technicien</option><option value="admin" <?=$user['role']==='admin'?'selected':''?>>Administrateur</option></select><?php endif;?></div><button type="submit">Enregistrer</button></form></section>
<?php render_footer();?>
