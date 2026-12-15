<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf_token();$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
if(!$id||$id<1){http_response_code(400);exit('Identifiant invalide.');}
$stmt=mysqli_prepare($conn,'DELETE FROM assets WHERE id=?');mysqli_stmt_bind_param($stmt,'i',$id);
if(mysqli_stmt_execute($stmt)){mysqli_stmt_close($stmt);flash_set('success','Équipement supprimé.');redirect('equipment/list.php');}
error_log('ITCare equipment delete: '.mysqli_stmt_error($stmt));mysqli_stmt_close($stmt);http_response_code(500);exit('Suppression impossible.');
