<?php
/**
 * Fonctions communes utilisées par les pages de l'application.
 * Ce fichier reste en PHP procédural pour respecter les consignes du cours.
 */

function app_url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($path, '/');

    return $base . ($path !== '' ? '/' . $path : '/');
}

/** Redirige toujours vers une page de l'application. */
function redirect(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

/** Protège une valeur avant son affichage dans une page HTML. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_valid_date(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }

    $parts = explode('-', $value);

    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash_set('warning', 'Connectez-vous pour accéder à cette page.');
        redirect('login.php');
    }
}

/** Vérifie qu'un utilisateur possède l'un des rôles autorisés. */
function require_role(array $roles): void
{
    require_login();

    if (!in_array($_SESSION['user_role'] ?? '', $roles, true)) {
        http_response_code(403);
        render_header('Accès refusé');
        echo '<section class="panel">';
        echo '<h1>Accès refusé</h1>';
        echo '<p class="muted">Votre rôle ne permet pas d’accéder à cette page.</p>';
        echo '<a class="button" href="' . e(app_url('index.php')) . '">Retour au tableau de bord</a>';
        echo '</section>';
        render_footer();
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Refuse une requête POST si son jeton de sécurité est absent ou incorrect. */
function verify_csrf_token(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');

    if ($stored === '' || $submitted === '' || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        exit('Requête refusée : jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/** Affiche les messages enregistrés avant une redirection. */
function flash_render(): void
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);

    foreach ($flashes as $flash) {
        $allowed_types = ['success', 'warning', 'error', 'info'];
        $type = in_array($flash['type'] ?? '', $allowed_types, true)
            ? $flash['type']
            : 'info';

        echo '<div class="alert alert-' . e($type) . '">';
        echo e($flash['message'] ?? '');
        echo '</div>';
    }
}

/** Lit les préférences enregistrées dans le cookie du navigateur. */
function get_preferences(): array
{
    $raw = $_COOKIE['itcare_preferences'] ?? '';
    $preferences = json_decode((string) $raw, true);

    if (!is_array($preferences)) {
        $preferences = [];
    }

    $theme = $preferences['theme'] ?? 'light';
    if (!in_array($theme, ['light', 'dark'], true)) {
        $theme = 'light';
    }

    $page_size = $preferences['page_size'] ?? 10;
    if (!is_scalar($page_size) || !in_array((int) $page_size, [10, 20, 50], true)) {
        $page_size = 10;
    } else {
        $page_size = (int) $page_size;
    }

    $allowed_shortcuts = ['dashboard', 'tickets', 'equipment', 'preferences'];
    $saved_shortcuts = is_array($preferences['shortcuts'] ?? null)
        ? $preferences['shortcuts']
        : [];

    $shortcuts = array_values(array_unique(array_filter(
        $saved_shortcuts,
        function ($shortcut) use ($allowed_shortcuts) {
            return is_string($shortcut)
                && in_array($shortcut, $allowed_shortcuts, true);
        }
    )));

    return [
        'theme' => $theme,
        'page_size' => $page_size,
        'shortcuts' => $shortcuts,
    ];
}

/** Enregistre les préférences pendant 30 jours dans un cookie non sensible. */
function save_preferences(array $preferences): void
{
    $allowed_shortcuts = ['dashboard', 'tickets', 'equipment', 'preferences'];

    $theme = $preferences['theme'] ?? 'light';
    if (!in_array($theme, ['light', 'dark'], true)) {
        $theme = 'light';
    }

    $page_size = $preferences['page_size'] ?? 10;
    if (!is_scalar($page_size) || !in_array((int) $page_size, [10, 20, 50], true)) {
        $page_size = 10;
    } else {
        $page_size = (int) $page_size;
    }

    $shortcuts = is_array($preferences['shortcuts'] ?? null)
        ? $preferences['shortcuts']
        : [];

    $clean_preferences = [
        'theme' => $theme,
        'page_size' => $page_size,
        'shortcuts' => array_values(array_unique(array_filter(
            $shortcuts,
            function ($shortcut) use ($allowed_shortcuts) {
                return is_string($shortcut)
                    && in_array($shortcut, $allowed_shortcuts, true);
            }
        ))),
    ];

    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookie_value = json_encode($clean_preferences, JSON_UNESCAPED_UNICODE);

    setcookie('itcare_preferences', $cookie_value, [
        'expires' => time() + (30 * 24 * 60 * 60),
        'path' => BASE_URL ?: '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    // Met aussi à jour la valeur en mémoire pour que la page suivante la voie.
    $_COOKIE['itcare_preferences'] = $cookie_value;
}

function delete_preferences_cookie(): void
{
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    setcookie('itcare_preferences', '', [
        'expires' => time() - 3600,
        'path' => BASE_URL ?: '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    unset($_COOKIE['itcare_preferences']);
}

function role_label(string $role): string
{
    $labels = [
        'admin' => 'Administrateur',
        'technician' => 'Technicien',
        'user' => 'Utilisateur',
    ];

    return $labels[$role] ?? 'Compte';
}

/** Construit la navigation commune de l'application. */
/**
 * Icônes vectorielles (SVG en ligne). Aucune police d'icônes ni bibliothèque externe :
 * le dessin hérite de la couleur du texte (currentColor).
 */
function ui_icon(string $name, string $class = 'icon'): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.6"/><rect x="14" y="3" width="7" height="5" rx="1.6"/><rect x="14" y="12" width="7" height="9" rx="1.6"/><rect x="3" y="16" width="7" height="5" rx="1.6"/>',
        'ticket'    => '<path d="M3 9a2 2 0 0 0 0 6v2a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-2a2 2 0 0 1 0-6V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 11v2M13 17v2"/>',
        'equipment' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'tag'       => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'settings'  => '<path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h11M19 18h1"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="17" cy="18" r="2"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'      => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'star'      => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1L12 2Z"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alert'     => '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'wrench'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4 2.6-2.6Z"/>',
        'check'     => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
        'trash'     => '<path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
    ];
    $body = $paths[$name] ?? $paths['dashboard'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" '
        . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $body . '</svg>';
}

function render_header(string $title): void
{
    global $ITCARE_GUEST_LAYOUT;

    $preferences = get_preferences();
    $role = (string) ($_SESSION['user_role'] ?? '');
    $name = (string) ($_SESSION['user_name'] ?? '');
    $ITCARE_GUEST_LAYOUT = !is_logged_in();

    $script_name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $current_path = ltrim($script_name, '/');
    $base_path = trim(BASE_URL, '/');
    if ($base_path !== '' && str_starts_with($current_path, $base_path . '/')) {
        $current_path = substr($current_path, strlen($base_path) + 1);
    }

    echo '<!DOCTYPE html><html lang="fr"><head>';
    echo '<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<meta name="theme-color" content="#050E21">';
    echo '<meta name="description" content="ITCare Assistant — support informatique, gestion du parc et suivi des incidents.">';
    echo '<title>' . e($title) . ' | ' . e(APP_NAME) . '</title>';
    echo '<link rel="icon" type="image/png" href="' . e(app_url('assets/img/logo-mark.png')) . '">';
    echo '<link rel="stylesheet" href="' . e(app_url('assets/css/style.css')) . '">';
    echo '</head><body class="app-site theme-' . e($preferences['theme']) . '">';

    if (!is_logged_in()) {
        echo '<div class="auth-layout">';
        echo '<aside class="auth-brand-panel">';
        echo '<a class="auth-logo-link" href="' . e(app_url('index.php')) . '" aria-label="Retour à l’accueil ITCare Assistant">';
        echo '<img class="auth-logo" src="' . e(app_url('assets/img/logo.png')) . '" alt="ITCare Assistant — Support informatique et gestion du parc">';
        echo '</a>';
        echo '<div class="auth-brand-copy">';
        echo '<span class="auth-kicker">SUPPORT INFORMATIQUE &amp; PARC</span>';
        echo '<h1>Le support informatique, plus simple.</h1>';
        echo '<p>Centralisez les équipements, signalez les incidents et suivez leur résolution dans un seul espace.</p>';
        echo '<div class="auth-feature-list">';
        echo '<div><span class="feature-symbol">01</span><span>Suivi clair des demandes d’assistance</span></div>';
        echo '<div><span class="feature-symbol">02</span><span>Inventaire des équipements informatiques</span></div>';
        echo '<div><span class="feature-symbol">03</span><span>Collaboration entre utilisateurs et techniciens</span></div>';
        echo '</div></div>';
        echo '<div class="auth-brand-bottom">Une plateforme simple pour mieux prendre soin de votre informatique.<br><a class="auth-home-link" href="' . e(app_url('index.php')) . '">← Retour à la présentation</a></div>';
        echo '</aside>';
        echo '<main class="auth-main"><div class="auth-container">';
        echo '<div class="auth-topline"><span>ESPACE SÉCURISÉ</span><span>ITCare Assistant</span></div>';
        flash_render();
        return;
    }

    $groups = [];
    if ($role === 'admin') {
        $groups = [
            'Pilotage' => [['Tableau de bord', 'index.php', 'dashboard']],
            'Support & Parc' => [['Tickets', 'tickets/list.php', 'ticket'], ['Équipements', 'equipment/list.php', 'equipment']],
            'Administration' => [['Utilisateurs', 'users/list.php', 'users'], ['Catégories', 'categories/list.php', 'tag']],
            'Mon espace' => [['Préférences', 'preferences.php', 'settings']],
        ];
    } elseif ($role === 'technician') {
        $groups = [
            'Pilotage' => [['Tableau de bord', 'index.php', 'dashboard']],
            'Support' => [['Mes tickets', 'tickets/list.php', 'ticket']],
            'Mon espace' => [['Préférences', 'preferences.php', 'settings']],
        ];
    } else {
        $groups = [
            'Pilotage' => [['Tableau de bord', 'index.php', 'dashboard']],
            'Support & Parc' => [['Mes équipements', 'equipment/mine.php', 'equipment'], ['Mes tickets', 'tickets/list.php', 'ticket'], ['Nouveau ticket', 'tickets/add.php', 'plus']],
            'Mon espace' => [['Préférences', 'preferences.php', 'settings']],
        ];
    }

    $shortcut_routes = [
        'dashboard' => ['Tableau de bord', 'index.php'],
        'tickets' => [$role === 'user' ? 'Mes tickets' : 'Tickets', 'tickets/list.php'],
        'preferences' => ['Préférences', 'preferences.php'],
    ];
    if ($role === 'user') {
        $shortcut_routes['equipment'] = ['Mes équipements', 'equipment/mine.php'];
    } elseif ($role === 'admin') {
        $shortcut_routes['equipment'] = ['Équipements', 'equipment/list.php'];
    }

    echo '<div class="app-layout">';
    echo '<aside class="sidebar" id="app-sidebar">';
    echo '<a class="sidebar-brand" href="' . e(app_url('index.php')) . '" aria-label="ITCare Assistant — tableau de bord">';
    echo '<span class="sidebar-brand-mark"><img src="' . e(app_url('assets/img/logo-mark.png')) . '" alt=""></span>';
    echo '<span class="sidebar-brand-copy"><strong>ITCare <em>Assistant</em></strong><small>SUPPORT &amp; GESTION IT</small></span>';
    echo '</a>';
    echo '<div class="sidebar-caption">ESPACE DE TRAVAIL</div>';
    echo '<nav class="sidebar-nav" aria-label="Navigation principale">';
    foreach ($groups as $group_title => $items) {
        echo '<div class="nav-group"><div class="nav-group-title">' . e($group_title) . '</div>';
        foreach ($items as $item) {
            [$label, $path, $symbol] = $item;
            $section = dirname($path);
            $is_active = $current_path === $path
                || ($section !== '.' && str_starts_with($current_path, $section . '/'))
                || ($path === 'index.php' && str_starts_with($current_path, 'dashboards/'));
            echo '<a class="sidebar-link' . ($is_active ? ' active' : '') . '" href="' . e(app_url($path)) . '"' . ($is_active ? ' aria-current="page"' : '') . '>';
            echo '<span class="nav-symbol" aria-hidden="true">' . ui_icon($symbol) . '</span><span>' . e($label) . '</span>';
            if ($is_active) {
                echo '<span class="active-marker" aria-hidden="true"></span>';
            }
            echo '</a>';
        }
        echo '</div>';
    }
    echo '</nav>';

    $saved_shortcuts = [];
    foreach ($preferences['shortcuts'] as $shortcut) {
        if (isset($shortcut_routes[$shortcut])) {
            $saved_shortcuts[] = $shortcut_routes[$shortcut];
        }
    }
    if ($saved_shortcuts) {
        echo '<div class="sidebar-favorites"><div class="nav-group-title">RACCOURCIS FAVORIS</div>';
        foreach ($saved_shortcuts as [$label, $path]) {
            echo '<a class="favorite-link" href="' . e(app_url($path)) . '"><span aria-hidden="true">' . ui_icon('star', 'icon icon-sm') . '</span>' . e($label) . '</a>';
        }
        echo '</div>';
    }

    $initial_match = [];
    preg_match('/^./u', trim($name), $initial_match);
    $initial = strtoupper($initial_match[0] ?? 'U');
    echo '<div class="sidebar-profile"><div class="profile-avatar">' . e($initial) . '</div>';
    echo '<div class="profile-details"><strong>' . e($name) . '</strong><span>' . e(role_label($role)) . '</span></div>';
    echo '</div></aside>';
    echo '<button class="sidebar-overlay" type="button" aria-label="Fermer le menu" data-sidebar-close></button>';
    echo '<div class="main-area">';
    echo '<header class="topbar">';
    echo '<button class="mobile-menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" data-sidebar-toggle><span></span><span></span><span></span></button>';
    echo '<div class="topbar-heading"><span class="topbar-kicker">ITCARE / ' . e(strtoupper(role_label($role))) . '</span><strong>' . e($title) . '</strong></div>';
    echo '<div class="topbar-actions">';
    if ($role === 'user') {
        echo '<a class="button button-primary topbar-cta" href="' . e(app_url('tickets/add.php')) . '">' . ui_icon('plus', 'icon icon-sm') . ' Nouveau ticket</a>';
    } elseif ($role === 'admin') {
        echo '<a class="button button-primary topbar-cta" href="' . e(app_url('tickets/list.php')) . '">Voir les tickets</a>';
    } else {
        echo '<a class="button button-primary topbar-cta" href="' . e(app_url('tickets/list.php')) . '">Mes tickets</a>';
    }
    echo '<form class="theme-form" method="POST" action="' . e(app_url('preferences.php')) . '">';
    echo csrf_field() . '<input type="hidden" name="action" value="toggle_theme">';
    $theme_label = $preferences['theme'] === 'dark' ? 'Mode clair' : 'Mode sombre';
    $theme_symbol = ui_icon($preferences['theme'] === 'dark' ? 'sun' : 'moon');
    echo '<button class="theme-toggle" type="submit" title="' . e($theme_label) . '"><span aria-hidden="true">' . $theme_symbol . '</span><span class="theme-toggle-label">' . e($theme_label) . '</span></button>';
    echo '</form>';
    echo '<span class="role-pill">' . e(role_label($role)) . '</span>';
    echo '<form class="logout-form" method="POST" action="' . e(app_url('logout.php')) . '">' . csrf_field() . '<button class="logout-button" type="submit" title="Se déconnecter"><span aria-hidden="true">' . ui_icon('logout') . '</span><span>Quitter</span></button></form>';
    echo '</div></header>';
    echo '<main class="main-content"><div class="content-inner">';
    flash_render();
}

function render_footer(): void
{
    global $ITCARE_GUEST_LAYOUT;

    if (!empty($ITCARE_GUEST_LAYOUT)) {
        echo '</div><div class="auth-copyright">© ' . date('Y') . ' ITCare Assistant · Support informatique &amp; gestion du parc</div></main></div>';
        echo '</body></html>';
        return;
    }

    echo '</div><footer class="app-footer"><span>© ' . date('Y') . ' ITCare Assistant</span><span>Une gestion plus simple du parc informatique et des incidents.</span></footer></main>';
    echo '</div></div>';
    echo '<script>
    (function () {
        var sidebar = document.getElementById("app-sidebar");
        var toggle = document.querySelector("[data-sidebar-toggle]");
        var closeButtons = document.querySelectorAll("[data-sidebar-close]");
        function closeMenu() {
            if (!sidebar) return;
            sidebar.classList.remove("is-open");
            document.body.classList.remove("sidebar-visible");
            if (toggle) toggle.setAttribute("aria-expanded", "false");
        }
        if (toggle && sidebar) {
            toggle.addEventListener("click", function () {
                var isOpen = sidebar.classList.toggle("is-open");
                document.body.classList.toggle("sidebar-visible", isOpen);
                toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
            });
        }
        closeButtons.forEach(function (button) { button.addEventListener("click", closeMenu); });
        document.addEventListener("keydown", function (event) { if (event.key === "Escape") closeMenu(); });
        if (sidebar) sidebar.querySelectorAll("a").forEach(function (link) { link.addEventListener("click", closeMenu); });
    }());
    </script></body></html>';
}

/** Les raccourcis sont désormais affichés dans la navigation latérale. */
function render_preference_shortcuts(): void
{
    // Conservée pour compatibilité avec les anciens appels des tableaux de bord.
}

function status_label(string $status): string
{
    $labels = [
        'nouveau' => 'Ouvert',
        'en_attente' => 'En attente',
        'en_cours' => 'En cours',
        'resolu' => 'Résolu',
        'ferme' => 'Fermé',
        'fonctionnel' => 'Fonctionnel',
        'en_maintenance' => 'En maintenance',
        'hors_service' => 'Hors service',
    ];

    return $labels[$status] ?? $status;
}

function priority_label(string $priority): string
{
    $labels = [
        'basse' => 'Basse',
        'normale' => 'Normale',
        'haute' => 'Haute',
        'critique' => 'Urgente',
    ];

    return $labels[$priority] ?? $priority;
}

/** Classe CSS associée à une priorité pour distinguer visuellement les urgences. */
function priority_badge_class(string $priority): string
{
    $classes = [
        'basse' => 'success',
        'normale' => 'info',
        'haute' => 'warning',
        'critique' => 'danger',
    ];

    return $classes[$priority] ?? 'info';
}

/** Classe CSS associée à l'état d'un ticket ou d'un équipement. */
function status_badge_class(string $status): string
{
    $classes = [
        'nouveau' => 'info',
        'en_attente' => 'warning',
        'en_cours' => 'warning',
        'resolu' => 'success',
        'ferme' => 'success',
        'fonctionnel' => 'success',
        'en_maintenance' => 'warning',
        'hors_service' => 'danger',
    ];

    return $classes[$status] ?? 'info';
}
