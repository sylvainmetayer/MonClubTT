<?php

declare(strict_types=1);

namespace MonClubTT\GestionEquipes\Front;

use MonClubTT\GestionEquipes\Domain\Division;
use MonClubTT\GestionEquipes\Domain\JourneeDates;
use MonClubTT\GestionEquipes\Mail\MagicLinkMailer;
use MonClubTT\GestionEquipes\Domain\QualificationRules;
use MonClubTT\GestionEquipes\Repository\SmsTemplateRepository;

class Assets
{
    /** Max joueurs étrangers par composition — valeur fixe V1. */
    private const MAX_FOREIGN = 2;

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueFrontend']);
        add_action('wp_head', [$this, 'injectManifestLink']);
        add_action('template_redirect', [$this, 'maybeServeServiceWorker'], 0);
    }

    /**
     * Sert le service worker depuis la racine du site.
     *
     * Le scope d'un service worker est limité au dossier de son URL : servi
     * depuis /wp-content/plugins/…/assets/, il ne contrôlerait jamais la page
     * de l'application, et la consultation hors ligne ne marcherait pas.
     */
    public function maybeServeServiceWorker(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- asset public, pas de nonce applicable
        if (! isset($_GET['ttp_service_worker'])) {
            return;
        }

        $file = MONCLUBTT_GE_DIR . 'assets/service-worker.js';
        if (! is_readable($file)) {
            status_header(404);
            exit;
        }

        status_header(200);
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /');
        header('Cache-Control: no-cache');
        readfile($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- passthrough d'un asset du plugin, WP_Filesystem inutile ici
        exit;
    }

    /**
     * Portée du service worker : la page de l'application. Enregistré sur tout
     * le site, il contrôlait aussi les pages d'équipe et le jeu de pong.
     */
    public static function serviceWorkerScope(): string
    {
        global $post;
        $url  = $post ? (string) get_permalink($post) : '';
        $path = $url !== '' ? (string) wp_parse_url($url, PHP_URL_PATH) : '';

        return $path !== '' ? $path : '/';
    }

    /** URL du service worker, servie depuis la racine : sa portée peut alors être n'importe quelle page. */
    public static function serviceWorkerUrl(): string
    {
        return add_query_arg([
            'ttp_service_worker' => '1',
            'base'               => (string) wp_parse_url(MONCLUBTT_GE_URL, PHP_URL_PATH),
            'v'                  => MONCLUBTT_GE_VERSION,
        ], home_url('/'));
    }

    public function enqueueFrontend(): void
    {
        global $post;
        if (! $post || ! has_shortcode($post->post_content, 'tt_team_planner')) {
            return;
        }

        wp_enqueue_style('ttp-app', MONCLUBTT_GE_URL . 'assets/css/app.css', [], MONCLUBTT_GE_VERSION);
        wp_enqueue_script('ttp-roster', MONCLUBTT_GE_URL . 'assets/js/roster.js', [], MONCLUBTT_GE_VERSION, true);
        wp_enqueue_script('ttp-team-check', MONCLUBTT_GE_URL . 'assets/js/team-check.js', [], MONCLUBTT_GE_VERSION, true);
        wp_enqueue_script('ttp-share-image', MONCLUBTT_GE_URL . 'assets/js/share-image.js', ['ttp-roster', 'ttp-team-check', 'ttp-sms'], MONCLUBTT_GE_VERSION, true);
        wp_enqueue_script('ttp-sms', MONCLUBTT_GE_URL . 'assets/js/sms.js', [], MONCLUBTT_GE_VERSION, true);
        wp_enqueue_script('ttp-app', MONCLUBTT_GE_URL . 'assets/js/app.js', ['ttp-roster', 'ttp-team-check', 'ttp-share-image', 'ttp-sms'], MONCLUBTT_GE_VERSION, true);
        wp_localize_script('ttp-app', 'TTPConfig', $this->buildConfig());
    }

    public function injectManifestLink(): void
    {
        global $post;
        if (! $post || ! has_shortcode($post->post_content, 'tt_team_planner')) {
            return;
        }
        if (! self::pwaEnabled()) {
            return;
        }
        echo '<link rel="manifest" href="' . esc_url(rest_url('monclubtt-equipes/v1/manifest')) . '">' . "\n";
        echo '<link rel="apple-touch-icon" href="' . esc_url(self::pwaIconUrl()) . '">' . "\n";
    }

    public function buildConfig(): array
    {
        $season = self::computeSeason();
        $phase  = self::detectPhase();
        $teams  = get_option('monclubtt_ge_teams', []);
        $sms    = (new SmsTemplateRepository())->forUser(get_current_user_id());

        return [
            'apiBase'           => rest_url('monclubtt-equipes/v1'),
            'nonce'             => wp_create_nonce('wp_rest'),
            'clubName'          => \monclubtt_nom_club(),
            'season'            => $season,
            'phase'             => $phase - 1, // 0-indexed pour le JS
            'teamsCount'        => count($teams),
            'teams'             => self::teamsForFront((array) $teams),
            'journeeDates'      => [JourneeDates::debuts(1), JourneeDates::debuts(2)],
            'journeeDatesFin'   => [JourneeDates::fins(1), JourneeDates::fins(2)],
            'rules'             => QualificationRules::all(),
            'version'           => MONCLUBTT_GE_VERSION,
            'maxForeignPlayers' => self::MAX_FOREIGN,
            // Modèle personnel du membre, à défaut celui du club.
            'smsTemplates'      => $sms['templates'],
            'smsCustom'         => $sms['custom'],
            // Texte d'introduction du mail de dispos, modifiable avant chaque envoi.
            'magicLinkMessage'  => MagicLinkMailer::defaultMessage(),
            'canViewAuditLog'   => current_user_can('manage_options'),
            'pwaEnabled'        => self::pwaEnabled(),
            'swUrl'             => self::pwaEnabled() ? self::serviceWorkerUrl() : null,
            'swScope'           => self::serviceWorkerScope(),
        ];
    }

    // ─── Helpers statiques ────────────────────────────────────────────────────

    /**
     * Équipes des réglages, avec ce que le front ne sait pas déduire seul du
     * niveau en saisie libre : l'obligation de jouer à 4 (régional).
     *
     * @param array<mixed> $teams
     * @return list<array<string, mixed>>
     */
    public static function teamsForFront(array $teams): array
    {
        $result = [];
        foreach ($teams as $team) {
            $team = (array) $team;
            $team['full_team_required'] = Division::requiresFullTeam((string) ($team['level'] ?? ''));
            $result[] = $team;
        }

        return $result;
    }

    /**
     * Saison courante calculée depuis la date système.
     * La saison FFTT commence le 1er juillet : 2025-07 → "2025-2026".
     */
    public static function computeSeason(): string
    {
        return self::seasonOf((string) current_time('Y-m-d'));
    }

    /** Saison d'une date AAAA-MM-JJ, sous la même forme. */
    public static function seasonOf(string $date): string
    {
        $start = \MonClubTT_Calendrier::saisonDe($date);
        return $start . '-' . ($start + 1);
    }

    /**
     * Derniers jours des journées saisies d'une phase (le 2e jour du week-end
     * quand il y en a un) : une journée reste en cours jusqu'au dimanche.
     *
     * @return list<string>
     */
    private static function joursDePhase(int $phase): array
    {
        $fins = JourneeDates::fins($phase);
        $out  = [];
        foreach (JourneeDates::debuts($phase) as $i => $debut) {
            if ($debut !== '') {
                $out[] = JourneeDates::dernierJour($debut, $fins[$i]);
            }
        }
        return $out;
    }

    /**
     * Phase active (1 ou 2) détectée depuis les dates saisies en BO.
     *
     * Règle :
     *  1. Si aujourd'hui est dans la plage [première date … dernière date] d'une phase → cette phase.
     *  2. Sinon, la phase dont la prochaine journée est la plus proche dans le futur.
     *  3. Fallback : phase 1.
     */
    public static function detectPhase(): int
    {
        $today = current_time('Y-m-d');

        // Passe 1 — phase en cours
        for ($p = 1; $p <= 2; $p++) {
            $dates = self::joursDePhase($p);
            if (empty($dates)) {
                continue;
            }
            if ($today >= min($dates) && $today <= max($dates)) {
                return $p;
            }
        }

        // Passe 2 — prochaine phase à venir
        $bestTs    = null;
        $bestPhase = 1;
        $nowTs     = strtotime($today);

        for ($p = 1; $p <= 2; $p++) {
            $dates = self::joursDePhase($p);
            foreach ($dates as $d) {
                $ts = strtotime((string) $d);
                if ($ts !== false && $ts >= $nowTs && ($bestTs === null || $ts < $bestTs)) {
                    $bestTs    = $ts;
                    $bestPhase = $p;
                }
            }
        }

        return $bestPhase;
    }

    /** Installation PWA activée en réglages — activée par défaut, le comportement historique. */
    public static function pwaEnabled(): bool
    {
        return get_option('monclubtt_ge_pwa_enabled', '1') === '1';
    }

    /** Nom de l'application, sous l'icône de l'écran d'accueil. */
    public static function pwaName(): string
    {
        return __('Gestion équipes', 'mon-club-tt');
    }

    /** Logo du club et bandeau « GESTION ÉQUIPES », null si le serveur ne peut pas les dessiner. */
    private static function clubIconUrl(int $size): ?string
    {
        return \MonClubTT_AppliWP::urlIcone('gestion', "GESTION\nÉQUIPES", $size);
    }

    /** Icônes du manifest — à défaut de celles du club, le logo livré avec le plugin. */
    public static function pwaIcons(): array
    {
        $small = self::clubIconUrl(192);
        $large = self::clubIconUrl(512);
        if ($small !== null && $large !== null) {
            // « any » seul : un masque rond couperait le texte du bandeau.
            return [
                ['src' => $small, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $large, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ];
        }

        return [
            [
                'src'     => MONCLUBTT_GE_URL . 'assets/icons/icon-192.png',
                'sizes'   => '192x192',
                'type'    => 'image/png',
                'purpose' => 'any maskable',
            ],
            [
                'src'     => MONCLUBTT_GE_URL . 'assets/icons/icon-512.png',
                'sizes'   => '512x512',
                'type'    => 'image/png',
                'purpose' => 'any maskable',
            ],
        ];
    }

    /** Icône pour apple-touch-icon : iOS ignore le manifest. */
    public static function pwaIconUrl(): string
    {
        return self::clubIconUrl(180) ?? MONCLUBTT_GE_URL . 'assets/icons/icon-512.png';
    }
}
