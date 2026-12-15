<?php
// Copiez ce fichier sous le nom mail.local.php et renseignez votre fournisseur SMTP.
// Utilisez le port 465 avec encryption=ssl ou le port 587 avec encryption=tls.
return [
    'enabled' => false,
    'host' => 'smtp.example.com',
    'port' => 465,
    'encryption' => 'ssl', // ssl ou tls
    'username' => 'votre-adresse@example.com',
    'password' => 'votre-mot-de-passe-smtp',
    'from_email' => 'votre-adresse@example.com',
    'from_name' => 'ITCare Assistant'
];
