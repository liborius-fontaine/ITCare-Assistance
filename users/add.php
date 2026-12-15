<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$error='';$fullname='';$email='';$role='user';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf_token();
 $fullname=trim((string)($_POST['fullname']??''));$email=trim((string)($_POST['email']??''));$password=(string)($_POST['password']??'');$role=(string)($_POST['role']??'user');
 if($fullname===''||strlen($fullname)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150)$error='Nom complet ou adresse e-mail invalide.';
 elseif(strlen($password)<10||strlen($password)>72)$error='Le mot de passe doit comporter entre 10 et 72 caractères.';
 elseif(!in_array($role,['admin','technician','user'],true))$error='Rôle invalide.';
 else{
  $stmt=mysqli_prepare($conn,'SELECT id FROM users WHERE email=? LIMIT 1');mysqli_stmt_bind_param($stmt,'s',$email);mysqli_stmt_execute($stmt);$exists=mysqli_num_rows(mysqli_stmt_get_result($stmt))>0;mysqli_stmt_close($stmt);
  if($exists)$error='Cette adresse e-mail est déjà utilisée.';
  else{$hash=password_hash($password,PASSWORD_DEFAULT);$stmt=mysqli_prepare($conn,'INSERT INTO users(fullname,email,password,role) VALUES(?,?,?,?)');mysqli_stmt_bind_param($stmt,'ssss',$fullname,$email,$hash,$role);if(mysqli_stmt_execute($stmt)){mysqli_stmt_close($stmt);flash_set('success','Compte créé avec le rôle '.$role.'.');redirect('users/list.php');}$error='Création du compte impossible.';error_log('ITCare admin user create: '.mysqli_stmt_error($stmt));mysqli_stmt_close($stmt);}
 }
}
render_header('Ajouter un utilisateur');
?>
<div class="page-head"><div><h1>Ajouter un compte</h1><p>Créer un compte utilisateur, technicien ou administrateur.</p></div><a href="<?=e(app_url('users/list.php'))?>">← Retour aux utilisateurs</a></div>
<section class="form-card"><?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?><form method="POST"><?=csrf_field()?><div class="field"><label for="fullname">Nom complet *</label><input id="fullname" name="fullname" maxlength="100" required value="<?=e($fullname)?>"></div><div class="field"><label for="email">Adresse e-mail *</label><input id="email" type="email" name="email" maxlength="150" required value="<?=e($email)?>"></div><div class="field"><label for="password">Mot de passe temporaire *</label><input id="password" type="password" name="password" minlength="10" maxlength="72" required><p class="help">Communiquez les identifiants de manière sécurisée. 10 caractères minimum.</p></div><div class="field"><label for="role">Rôle *</label><select id="role" name="role"><option value="user" <?=$role==='user'?'selected':''?>>Utilisateur</option><option value="technician" <?=$role==='technician'?'selected':''?>>Technicien</option><option value="admin" <?=$role==='admin'?'selected':''?>>Administrateur</option></select></div><button type="submit">Créer le compte</button></form></section>
<?php render_footer();?>
