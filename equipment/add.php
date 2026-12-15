<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$error = '';
$values = ['name'=>'','type'=>'','brand'=>'','model'=>'','serial_number'=>'','purchase_date'=>'','status'=>'fonctionnel','user_id'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    foreach (['name','type','brand','model','serial_number','purchase_date','status','user_id'] as $key) { $values[$key] = trim((string)($_POST[$key] ?? '')); }
    $date_valid = $values['purchase_date'] === '' || is_valid_date($values['purchase_date']);
    $valid_status = in_array($values['status'], ['fonctionnel','en_maintenance','hors_service'], true);
    if ($values['name'] === '' || strlen($values['name']) > 150 || $values['type'] === '' || strlen($values['type']) > 80) {
        $error = 'Le nom (150 caractères maximum) et le type (80 caractères maximum) sont obligatoires.';
    } elseif (!$valid_status) {
        $error = 'État de l’équipement invalide.';
    } elseif ($values['purchase_date'] !== '' && (!$date_valid)) {
        $error = 'Date d’achat invalide.';
    } else {
        $name=$values['name']; $type=$values['type'];
        $brand=$values['brand'] !== '' ? $values['brand'] : null;
        $model=$values['model'] !== '' ? $values['model'] : null;
        $serial=$values['serial_number'] !== '' ? $values['serial_number'] : null;
        $purchase=$values['purchase_date'] !== '' ? $values['purchase_date'] : null;
        $user_id=$values['user_id'] !== '' ? (int)$values['user_id'] : null;
        if ($user_id !== null) {
            $check=mysqli_prepare($conn,'SELECT id FROM users WHERE id=?'); mysqli_stmt_bind_param($check,'i',$user_id); mysqli_stmt_execute($check); $found=mysqli_num_rows(mysqli_stmt_get_result($check))>0; mysqli_stmt_close($check);
            if (!$found) { $error='Utilisateur sélectionné introuvable.'; }
        }
        if ($error === '') {
            $stmt=mysqli_prepare($conn,'INSERT INTO assets (name,type,brand,model,serial_number,purchase_date,status,user_id) VALUES (?,?,?,?,?,?,?,?)');
            mysqli_stmt_bind_param($stmt,'sssssssi',$name,$type,$brand,$model,$serial,$purchase,$values['status'],$user_id);
            if (mysqli_stmt_execute($stmt)) { mysqli_stmt_close($stmt); flash_set('success','Équipement ajouté au parc.'); redirect('equipment/list.php'); }
            $error = mysqli_stmt_errno($stmt)===1062 ? 'Ce numéro de série est déjà enregistré.' : 'Enregistrement impossible.';
            error_log('ITCare equipment create: '.mysqli_stmt_error($stmt)); mysqli_stmt_close($stmt);
        }
    }
}
$users=mysqli_query($conn,'SELECT id,fullname FROM users ORDER BY fullname');
render_header('Ajouter un équipement');
?>
<div class="page-head"><div><h1>Ajouter un équipement</h1><p>Enregistrez un nouvel élément du parc.</p></div><a href="<?= e(app_url('equipment/list.php')) ?>">← Retour à la liste</a></div>
<section class="form-card"><?php if($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="POST"><?= csrf_field() ?><div class="form-grid">
<div class="field"><label for="name">Nom *</label><input id="name" name="name" maxlength="150" required value="<?= e($values['name']) ?>" placeholder="Ex. Ordinateur accueil"></div>
<div class="field"><label for="type">Type *</label><input id="type" name="type" maxlength="80" required value="<?= e($values['type']) ?>" placeholder="Ex. Ordinateur portable"></div>
<div class="field"><label for="brand">Marque</label><input id="brand" name="brand" maxlength="100" value="<?= e($values['brand']) ?>"></div>
<div class="field"><label for="model">Modèle</label><input id="model" name="model" maxlength="100" value="<?= e($values['model']) ?>"></div>
<div class="field"><label for="serial_number">Numéro de série</label><input id="serial_number" name="serial_number" maxlength="150" value="<?= e($values['serial_number']) ?>"></div>
<div class="field"><label for="purchase_date">Date d’achat</label><input id="purchase_date" type="date" name="purchase_date" value="<?= e($values['purchase_date']) ?>"></div>
<div class="field"><label for="status">État</label><select id="status" name="status"><option value="fonctionnel" <?= $values['status']==='fonctionnel'?'selected':'' ?>>Fonctionnel</option><option value="en_maintenance" <?= $values['status']==='en_maintenance'?'selected':'' ?>>En maintenance</option><option value="hors_service" <?= $values['status']==='hors_service'?'selected':'' ?>>Hors service</option></select></div>
<div class="field"><label for="user_id">Attribuer à</label><select id="user_id" name="user_id"><option value="">Non attribué</option><?php while($u=mysqli_fetch_assoc($users)): ?><option value="<?= (int)$u['id'] ?>" <?= (string)$values['user_id']===(string)$u['id']?'selected':'' ?>><?= e($u['fullname']) ?></option><?php endwhile; ?></select></div>
</div><button type="submit">Enregistrer l’équipement</button></form></section>
<?php render_footer(); ?>
