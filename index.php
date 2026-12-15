<?php
/**
 * Page d'accueil publique d'ITCare Assistant.
 * Elle présente la plateforme sans nécessiter de connexion à MySQL.
 */
require_once __DIR__ . '/config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL ?: '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$baseUrl = rtrim(BASE_URL, '/');
$url = static function (string $path) use ($baseUrl): string {
    return $baseUrl . '/' . ltrim($path, '/');
};

$destinations = [
    'admin' => 'dashboards/admin.php',
    'technician' => 'dashboards/technician.php',
    'user' => 'dashboards/user.php',
];
$role = (string) ($_SESSION['user_role'] ?? '');
if (!empty($_SESSION['user_id'])) {
    if (isset($destinations[$role])) {
        header('Location: ' . $url($destinations[$role]));
        exit;
    }

    // Une session ancienne ou incomplète ne doit pas bloquer l'accueil public.
    $_SESSION = [];
    session_regenerate_id(true);
}

$year = date('Y');
$homeUrl = htmlspecialchars($url('index.php'), ENT_QUOTES, 'UTF-8');
$loginUrl = htmlspecialchars($url('login.php'), ENT_QUOTES, 'UTF-8');
$registerUrl = htmlspecialchars($url('register.php'), ENT_QUOTES, 'UTF-8');
$logoUrl = htmlspecialchars($url('assets/img/logo-mark.png'), ENT_QUOTES, 'UTF-8');
$logoFullUrl = htmlspecialchars($url('assets/img/logo.png'), ENT_QUOTES, 'UTF-8');
$cssUrl = htmlspecialchars($url('assets/css/style.css'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#050E21">
    <meta name="description" content="ITCare Assistant réunit le suivi des incidents, la gestion des équipements informatiques et les comptes rendus d'intervention dans une plateforme claire.">
    <title>ITCare Assistant — Support informatique &amp; gestion du parc</title>
    <link rel="icon" type="image/png" href="<?= $logoUrl ?>">
    <link rel="stylesheet" href="<?= $cssUrl ?>">
</head>
<body class="brand-site">
    <header class="brand-header" id="top">
        <div class="brand-header-inner">
            <a class="brand-identity" href="<?= $homeUrl ?>" aria-label="ITCare Assistant, accueil">
                <span class="brand-identity-mark"><img src="<?= $logoUrl ?>" alt=""></span>
                <span class="brand-identity-copy">
                    <strong>ITCare <em>Assistant</em></strong>
                    <small>SUPPORT &amp; GESTION IT</small>
                </span>
            </a>

            <button class="brand-menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" data-brand-menu-toggle>
                <span></span><span></span><span></span>
            </button>

            <nav class="brand-navigation" aria-label="Navigation principale" data-brand-navigation>
                <a href="#plateforme">La plateforme</a>
                <a href="#fonctionnement">Fonctionnement</a>
                <a href="#utilisateurs">Les espaces</a>
                <div class="brand-navigation-actions">
                    <a class="brand-login-link" href="<?= $loginUrl ?>">Se connecter</a>
                    <a class="brand-button brand-button-primary" href="<?= $registerUrl ?>">Créer un compte <span aria-hidden="true">↗</span></a>
                </div>
            </nav>
        </div>
    </header>

    <main>
        <section class="brand-hero">
            <div class="brand-hero-grid-pattern" aria-hidden="true"></div>
            <div class="brand-hero-glow brand-hero-glow-a" aria-hidden="true"></div>
            <div class="brand-hero-glow brand-hero-glow-b" aria-hidden="true"></div>
            <div class="brand-container brand-hero-layout">
                <div class="brand-hero-copy">
                    <div class="brand-overline"><span class="brand-live-dot"></span> SUPPORT INFORMATIQUE · GESTION DU PARC</div>
                    <h1>Le support informatique,<br><span>en toute clarté.</span></h1>
                    <p class="brand-hero-description">ITCare Assistant réunit les demandes d’assistance, les équipements et le suivi des interventions dans un seul espace. Chacun sait quoi faire, où trouver l’information et comment suivre l’évolution d’un incident.</p>
                    <div class="brand-hero-actions">
                        <a class="brand-button brand-button-primary brand-button-large" href="<?= $loginUrl ?>">Accéder à mon espace <span aria-hidden="true">→</span></a>
                        <a class="brand-button brand-button-ghost brand-button-large" href="#plateforme">Découvrir ITCare <span aria-hidden="true">↓</span></a>
                    </div>
                    <div class="brand-hero-assurance">
                        <span class="brand-assurance-check" aria-hidden="true">✓</span>
                        <span>Une interface commune pour les utilisateurs, les techniciens et l’administration.</span>
                    </div>
                    <div class="brand-hero-meta">
                        <div><strong>01</strong><span>Signaler</span></div>
                        <i aria-hidden="true"></i>
                        <div><strong>02</strong><span>Prendre en charge</span></div>
                        <i aria-hidden="true"></i>
                        <div><strong>03</strong><span>Résoudre</span></div>
                    </div>
                </div>

                <div class="brand-hero-art" aria-label="Illustration de l'interface ITCare Assistant">
                    <div class="brand-art-halo" aria-hidden="true"></div>
                    <img class="brand-art-watermark" src="<?= $logoUrl ?>" alt="" aria-hidden="true">
                    <div class="brand-orbit brand-orbit-one" aria-hidden="true"></div>
                    <div class="brand-orbit brand-orbit-two" aria-hidden="true"></div>
                    <div class="brand-product-window">
                        <div class="brand-window-bar">
                            <div class="brand-window-identity"><span class="brand-window-icon"><img src="<?= $logoUrl ?>" alt=""></span><strong>ITCare <em>Assistant</em></strong></div>
                            <div class="brand-window-controls" aria-hidden="true"><i></i><i></i><i></i></div>
                        </div>
                        <div class="brand-window-body">
                            <aside class="brand-window-sidebar">
                                <span class="brand-window-section">ESPACE DE TRAVAIL</span>
                                <span class="brand-window-nav active"><i>▦</i> Tableau de bord</span>
                                <span class="brand-window-nav"><i>▤</i> Tickets</span>
                                <span class="brand-window-nav"><i>▣</i> Équipements</span>
                                <span class="brand-window-nav"><i>◉</i> Utilisateurs</span>
                                <div class="brand-window-user"><span>A</span><div><b>Alex Martin</b><small>Administrateur</small></div></div>
                            </aside>
                            <div class="brand-window-main">
                                <div class="brand-window-heading"><div><small>VOTRE ACTIVITÉ</small><strong>Vue d’ensemble</strong></div><span class="brand-window-avatar">A</span></div>
                                <div class="brand-window-metrics">
                                    <div class="brand-window-metric"><span class="metric-symbol metric-cyan">▤</span><small>Tickets ouverts</small><b>08</b><em>À traiter</em></div>
                                    <div class="brand-window-metric"><span class="metric-symbol metric-blue">◷</span><small>En cours</small><b>03</b><em>En suivi</em></div>
                                    <div class="brand-window-metric"><span class="metric-symbol metric-green">▣</span><small>Équipements</small><b>24</b><em>Enregistrés</em></div>
                                </div>
                                <div class="brand-window-list">
                                    <div class="brand-window-list-head"><strong>Activité récente</strong><span>Exemple</span></div>
                                    <div class="brand-window-row"><span class="brand-row-symbol row-pink">!</span><span class="brand-row-text"><b>Ordinateur ne démarre plus</b><small>Incident · Aujourd’hui</small></span><span class="brand-row-status is-open">Ouvert</span></div>
                                    <div class="brand-window-row"><span class="brand-row-symbol row-cyan">✓</span><span class="brand-row-text"><b>Installation d’un logiciel</b><small>Intervention · Hier</small></span><span class="brand-row-status is-done">Résolu</span></div>
                                    <div class="brand-window-row"><span class="brand-row-symbol row-amber">◷</span><span class="brand-row-text"><b>Problème de connexion</b><small>Incident · Hier</small></span><span class="brand-row-status is-progress">En cours</span></div>
                                </div>
                                <div class="brand-window-foot"><span></span> Illustration de l’interface · données fictives</div>
                            </div>
                        </div>
                    </div>
                    <div class="brand-floating-note brand-floating-note-top"><span class="floating-note-icon">✓</span><div><b>Un suivi centralisé</b><small>Chaque demande a son historique</small></div></div>
                    <div class="brand-floating-note brand-floating-note-bottom"><span class="floating-note-icon">↗</span><div><b>Une vue plus claire</b><small>Les informations au bon endroit</small></div></div>
                    <span class="brand-art-caption">APERÇU DE LA PLATEFORME</span>
                </div>
            </div>
            <div class="brand-container brand-hero-baseline"><span>ITCARE ASSISTANT</span><i></i><span>ASSISTANCE</span><i></i><span>INVENTAIRE</span><i></i><span>INTERVENTIONS</span></div>
        </section>

        <section class="brand-intro-section" id="plateforme">
            <div class="brand-container">
                <div class="brand-section-heading">
                    <span class="brand-section-kicker">UNE PLATEFORME, TROIS MISSIONS</span>
                    <h2>Tout ce qu’il faut pour<br><span>mieux gérer le support IT.</span></h2>
                    <p>ITCare Assistant aide une organisation à suivre ses incidents et son matériel sans disperser les informations entre plusieurs outils.</p>
                </div>
                <div class="brand-feature-grid">
                    <article class="brand-feature-card">
                        <div class="brand-feature-top"><span class="brand-feature-icon feature-cyan">▤</span><span class="brand-feature-index">01</span></div>
                        <span class="brand-feature-label">ASSISTANCE</span>
                        <h3>Les incidents, bien suivis.</h3>
                        <p>Enregistrez une demande, définissez sa priorité et suivez son état jusqu’à sa résolution. Les échanges et les interventions restent liés au ticket.</p>
                        <a href="<?= $loginUrl ?>">Découvrir les tickets <span aria-hidden="true">→</span></a>
                    </article>
                    <article class="brand-feature-card">
                        <div class="brand-feature-top"><span class="brand-feature-icon feature-blue">▣</span><span class="brand-feature-index">02</span></div>
                        <span class="brand-feature-label">PARC INFORMATIQUE</span>
                        <h3>Les équipements, centralisés.</h3>
                        <p>Retrouvez les informations essentielles du matériel : type, marque, modèle, numéro de série, état et utilisateur associé.</p>
                        <a href="<?= $loginUrl ?>">Découvrir l’inventaire <span aria-hidden="true">→</span></a>
                    </article>
                    <article class="brand-feature-card">
                        <div class="brand-feature-top"><span class="brand-feature-icon feature-pink">◎</span><span class="brand-feature-index">03</span></div>
                        <span class="brand-feature-label">INTERVENTIONS</span>
                        <h3>Les actions, documentées.</h3>
                        <p>Les techniciens ajoutent un compte rendu à leurs interventions. L’historique permet de retrouver ce qui a été fait sur chaque demande.</p>
                        <a href="<?= $loginUrl ?>">Découvrir le suivi <span aria-hidden="true">→</span></a>
                    </article>
                </div>
                <div class="brand-feature-note"><span class="brand-feature-note-mark">i</span><p>Une organisation structurée, avec des droits adaptés au rôle de chaque personne.</p></div>
            </div>
        </section>

        <section class="brand-process-section" id="fonctionnement">
            <div class="brand-container brand-process-layout">
                <div class="brand-process-intro">
                    <span class="brand-section-kicker">UN PARCOURS SIMPLE À SUIVRE</span>
                    <h2>Du premier signalement<br><span>à la résolution.</span></h2>
                    <p>Chaque incident suit des étapes identifiables. L’utilisateur sait où en est sa demande et le technicien dispose des informations pour intervenir.</p>
                    <a class="brand-text-link" href="<?= $registerUrl ?>">Commencer avec ITCare <span aria-hidden="true">↗</span></a>
                    <div class="brand-process-mark"><img src="<?= $logoUrl ?>" alt="" aria-hidden="true"><span>Un suivi organisé.<br>Une meilleure visibilité.</span></div>
                </div>
                <div class="brand-process-steps">
                    <article class="brand-process-step"><span class="brand-step-number">01</span><div><span class="brand-step-label">UTILISATEUR</span><h3>Signaler un incident</h3><p>L’utilisateur décrit le problème et sélectionne, si nécessaire, l’équipement concerné.</p></div><span class="brand-step-arrow" aria-hidden="true">↘</span></article>
                    <article class="brand-process-step"><span class="brand-step-number">02</span><div><span class="brand-step-label">ADMINISTRATION</span><h3>Organiser la prise en charge</h3><p>L’administrateur consulte la demande, définit sa priorité et l’attribue à un technicien.</p></div><span class="brand-step-arrow" aria-hidden="true">↘</span></article>
                    <article class="brand-process-step"><span class="brand-step-number">03</span><div><span class="brand-step-label">TECHNICIEN</span><h3>Intervenir et documenter</h3><p>Le technicien met à jour le statut et ajoute un compte rendu de son intervention.</p></div><span class="brand-step-check" aria-hidden="true">✓</span></article>
                </div>
            </div>
        </section>

        <section class="brand-roles-section" id="utilisateurs">
            <div class="brand-container">
                <div class="brand-section-heading brand-section-heading-left">
                    <span class="brand-section-kicker">TROIS ESPACES COMPLÉMENTAIRES</span>
                    <h2>Un rôle pour chacun.<br><span>La même vision d’ensemble.</span></h2>
                    <p>Les fonctionnalités accessibles dépendent du rôle attribué au compte. Chacun retrouve un espace adapté à ses responsabilités.</p>
                </div>
                <div class="brand-role-grid">
                    <article class="brand-role-card">
                        <div class="brand-role-heading"><span class="brand-role-symbol role-admin">A</span><span class="brand-role-number">01 / PILOTAGE</span></div>
                        <h3>Administrateur</h3>
                        <p>Il supervise l’activité et gère les utilisateurs, les équipements, les catégories et l’ensemble des tickets.</p>
                        <div class="brand-role-tags"><span>Gestion</span><span>Organisation</span><span>Vue globale</span></div>
                    </article>
                    <article class="brand-role-card">
                        <div class="brand-role-heading"><span class="brand-role-symbol role-tech">T</span><span class="brand-role-number">02 / INTERVENTION</span></div>
                        <h3>Technicien</h3>
                        <p>Il consulte les tickets qui lui sont affectés, met à jour leur état et renseigne ses interventions.</p>
                        <div class="brand-role-tags"><span>Tickets affectés</span><span>Suivi</span><span>Rapports</span></div>
                    </article>
                    <article class="brand-role-card">
                        <div class="brand-role-heading"><span class="brand-role-symbol role-user">U</span><span class="brand-role-number">03 / DEMANDE</span></div>
                        <h3>Utilisateur</h3>
                        <p>Il déclare ses incidents, suit ses demandes et consulte les équipements qui lui sont attribués.</p>
                        <div class="brand-role-tags"><span>Mes demandes</span><span>Mes équipements</span></div>
                    </article>
                </div>
            </div>
        </section>

        <section class="brand-cta-section">
            <div class="brand-container">
                <div class="brand-cta-card">
                    <div class="brand-cta-watermark" aria-hidden="true"><img src="<?= $logoUrl ?>" alt=""></div>
                    <div class="brand-cta-copy"><span class="brand-section-kicker">ITCARE ASSISTANT</span><h2>Votre support mérite<br><span>un espace bien organisé.</span></h2><p>Connectez-vous pour retrouver votre espace de travail ou créez un compte utilisateur.</p></div>
                    <div class="brand-cta-actions"><a class="brand-button brand-button-primary brand-button-large" href="<?= $loginUrl ?>">Se connecter <span aria-hidden="true">→</span></a><a class="brand-cta-secondary" href="<?= $registerUrl ?>">Créer un compte <span aria-hidden="true">↗</span></a></div>
                </div>
            </div>
        </section>
    </main>

    <footer class="brand-footer">
        <div class="brand-container brand-footer-main">
            <a class="brand-identity brand-footer-identity" href="<?= $homeUrl ?>">
                <span class="brand-identity-mark"><img src="<?= $logoUrl ?>" alt=""></span>
                <span class="brand-identity-copy"><strong>ITCare <em>Assistant</em></strong><small>SUPPORT &amp; GESTION IT</small></span>
            </a>
            <p>La gestion du parc informatique et des incidents, dans un espace commun.</p>
            <span class="brand-footer-copy">© <?= htmlspecialchars((string) $year, ENT_QUOTES, 'UTF-8') ?> ITCare Assistant</span>
        </div>
        <div class="brand-container brand-footer-bottom"><span>Une plateforme de gestion et de support informatique.</span><a href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">Retour en haut ↑</a></div>
    </footer>

    <script>
    (function () {
        var toggle = document.querySelector('[data-brand-menu-toggle]');
        var navigation = document.querySelector('[data-brand-navigation]');
        if (!toggle || !navigation) return;

        function closeMenu() {
            navigation.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function () {
            var opened = navigation.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', opened ? 'true' : 'false');
        });

        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeMenu);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeMenu();
        });
    }());
    </script>
</body>
</html>
