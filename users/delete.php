<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf_token();$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if(!$id||$id<1){http_response_code(400);exit('Identifiant invalide.');}
if($id===current_user_id()){flash_set('error','Vous ne pouvez pas supprimer votre propre compte depuis cette page.');redirect('users/list.php');}
$stmt=mysqli_prepare($conn,'SELECT role FROM users WHERE id=?');mysqli_stmt_bind_param($stmt,'i',$id);mysqli_stmt_execute($stmt);$target=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));mysqli_stmt_close($stmt);
if(!$target){flash_set('warning','Compte introuvable.');redirect('users/list.php');}
if($target['role']==='admin'){$r=mysqli_query($conn,"SELECT COUNT(*) AS total FROM users WHERE role='admin'");$count=(int)(mysqli_fetch_assoc($r)['total']??0);if($count<=1){flash_set('error','Impossible de supprimer le dernier administrateur.');redirect('users/list.php');}}
$stmt=mysqli_prepare($conn,'DELETE FROM users WHERE id=?');mysqli_stmt_bind_param($stmt,'i',$id);
if(mysqli_stmt_execute($stmt)){mysqli_stmt_close($stmt);flash_set('success','Compte supprimé.');redirect('users/list.php');}
error_log('ITCare user delete: '.mysqli_stmt_error($stmt));mysqli_stmt_close($stmt);flash_set('error','Suppression impossible.');redirect('users/list.php');
