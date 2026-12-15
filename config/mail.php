<?php
$mail_config_file = __DIR__ . '/mail.local.php';
if (!is_file($mail_config_file)) {
    return null;
}
$config = require $mail_config_file;
return is_array($config) ? $config : null;
