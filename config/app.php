<?php
// Configuration générale de l'application.
if (!defined('APP_NAME')) {
    define('APP_NAME', 'ITCare Assistant');
}

// Détecte automatiquement le dossier du projet dans la racine web Apache.
// Ainsi, les liens restent corrects même si le dossier est renommé.
if (!defined('BASE_URL')) {
    $project_root = realpath(dirname(__DIR__));
    $document_root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $detected_base_url = null;

    if ($project_root !== false && $document_root !== false) {
        $project_path = str_replace('\\', '/', $project_root);
        $document_path = rtrim(str_replace('\\', '/', $document_root), '/');
        $document_prefix = $document_path . '/';

        if (strcasecmp($project_path, $document_path) === 0) {
            $detected_base_url = '';
        } elseif (stripos($project_path, $document_prefix) === 0) {
            $relative_path = substr($project_path, strlen($document_path));
            $detected_base_url = '/' . trim($relative_path, '/');
        }
    }

    // Valeur de secours pour les environnements où DOCUMENT_ROOT n'est pas défini.
    if ($detected_base_url === null) {
        $detected_base_url = '/ITCare-Assistant';
    }

    define('BASE_URL', $detected_base_url);
}
