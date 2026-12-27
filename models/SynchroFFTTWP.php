<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'MonClubTT_SynchroFFTTWP' ) ) {

/**
 * Synchronisation des données FFTT : joueurs, équipes, classements et
 * rencontres des poules, caches vidés puis rechargés depuis l'API.
 *
 * Lancée à la main (Données FFTT, widget du tableau de bord) et par le cron
 * de WordPress aux créneaux de MonClubTT_SynchroFFTT. Chaque créneau est un
 * événement unique, replanifié après son passage à l'heure locale : une
 * récurrence de 7 × 24 h glisserait d'une heure au changement d'heure.
 */
class MonClubTT_SynchroFFTTWP {

    const CRON_HOOK = 'monclubtt_synchro_auto';

    /** Résultat du dernier passage automatique : quand, ok, message. */
    const OPTION_ETAT = 'monclubtt_synchro_auto';

    public static function enregistrer() {
        add_action('init', array(__CLASS__, 'planifier'));
        add_action(self::CRON_HOOK, array(__CLASS__, 'executer'));
    }

    /** Planifie chaque créneau qui ne l'est pas (première fois, événement perdu). */
    public static function planifier() {
        $maintenant = new DateTimeImmutable('now', wp_timezone());
        foreach (MonClubTT_SynchroFFTT::CRENEAUX as $cle => $creneau) {
            if (wp_next_scheduled(self::CRON_HOOK, array($cle)) !== false) {
                continue;
            }
            $passage = MonClubTT_SynchroFFTT::prochainPassage($creneau[0], $creneau[1], $creneau[2], $maintenant);
            wp_schedule_single_event($passage->getTimestamp(), self::CRON_HOOK, array($cle));
        }
    }

    /**
     * Passage du cron : synchronise, garde le résultat pour l'admin, puis
     * replanifie le créneau. Une erreur est consignée, jamais propagée.
     */
    public static function executer($creneau = '') {
        try {
            $resultats = self::lancer();
            $etat = array(
                'ok'      => true,
                'message' => sprintf('%d joueurs, %d équipes', $resultats['joueurs'], $resultats['equipes']),
            );
            if ($resultats['sans_reponse'] > 0) {
                $etat = array('ok' => false, 'message' => self::messageIncomplet($resultats['sans_reponse']));
            }
        } catch (Throwable $e) {
            $etat = array('ok' => false, 'message' => $e->getMessage());
        }
        update_option(self::OPTION_ETAT, $etat + array('quand' => time(), 'creneau' => (string) $creneau), false);
        self::planifier();
    }

    /** Désactivation du plugin : plus de passage automatique. */
    public static function desplanifier() {
        wp_unschedule_hook(self::CRON_HOOK);
    }

    /** Créneaux, prochain passage et dernier échec, pour l'admin. */
    public static function etat_html() {
        $html = '<p><strong>Synchronisation automatique :</strong> le dimanche à 20 h et le lundi à 6 h.';

        $prochains = array();
        foreach (array_keys(MonClubTT_SynchroFFTT::CRENEAUX) as $cle) {
            $quand = wp_next_scheduled(self::CRON_HOOK, array($cle));
            if ($quand !== false) {
                $prochains[] = $quand;
            }
        }
        if ($prochains) {
            $html .= '<br><small style="color: #666;">Prochaine : ' . esc_html(monclubtt_date_locale(min($prochains))) . '</small>';
        }

        $etat = get_option(self::OPTION_ETAT);
        if (is_array($etat) && empty($etat['ok']) && !empty($etat['quand'])) {
            $html .= '<br><span style="color: #b32d2e;">Échec le ' . esc_html(monclubtt_date_locale((int) $etat['quand']))
                . ' : ' . esc_html((string) ($etat['message'] ?? '')) . '</span>';
        }

        return $html . '</p>';
    }

    /**
     * Lance la synchronisation complète.
     *
     * @param list<string> $debugLog Étapes franchies, renseignées même en cas d'échec.
     * @return array<string, int> Nombre de joueurs et d'équipes récupérés.
     * @throws Exception Paramètres manquants, API injoignable ou aucune donnée reçue.
     */
    public static function lancer(&$debugLog = array()) {
        delete_transient(MonClubTT_AccesFFTTApi::TRANSIENT_INIT);
        $debugLog = array();
        $api = MonClubTT_AccesFFTTApi::getInstance();
        if (!is_object($api)) {
            throw new Exception('Erreur de connexion à l\'API FFTT');
        }

        $numClub = MonClubTT_ParametresPlugin::getNumClub();

        // Vérifier les paramètres de connexion
        if (empty($numClub)) {
            throw new Exception('Numéro de club non configuré');
        }
        $debugLog[] = "Numéro de club: " . $numClub;

        $idApp = MonClubTT_ParametresPlugin::getIdApplication();
        $motDePasse = MonClubTT_ParametresPlugin::getMotDePasse();
        if (empty($idApp) || empty($motDePasse)) {
            throw new Exception('Identifiants API FFTT non configurés');
        }
        $debugLog[] = "ID Application: configuré";

        $api->forcerRelecture(true);
        try {
            $syncResults = self::relire($api, $numClub, $debugLog);
        } finally {
            $api->forcerRelecture(false);
        }

        // Enregistrer l'horodatage de la dernière synchronisation
        update_option('monclubtt_last_sync', time());

        /** Données FFTT synchronisées : la gestion des équipes met à jour ses joueurs. */
        do_action('monclubtt_apres_synchro');

        return $syncResults;
    }

    /** Une partie des appels n'a pas eu de réponse : le reste est à jour. */
    public static function messageIncomplet($nombre) {
        return sprintf('Synchronisation incomplète : %d appel(s) sans réponse de la FFTT, anciennes données gardées', (int) $nombre);
    }

    /**
     * Relit joueurs, équipes et poules. Les données gardées ne sont remplacées
     * que par une vraie réponse de la FFTT.
     *
     * @param MonClubTT_AccesFFTTApi $api
     * @param string                 $numClub
     * @param list<string>           $debugLog
     * @return array<string, int>
     * @throws Exception FFTT sans réponse ou aucune donnée reçue.
     */
    private static function relire($api, $numClub, &$debugLog) {
        $syncResults = array();

        // Synchronisation des joueurs
        $sansReponse = 'La FFTT ne répond pas. Les données déjà enregistrées sont gardées.';
        $joueurs = new MonClubTT_Joueurs();
        if ($api->getEchecs() > 0) {
            throw new Exception($sansReponse);
        }
        $joueursListe = $joueurs->getJoueurs('MF');
        $syncResults['joueurs'] = count($joueursListe);
        $debugLog[] = "Joueurs récupérés: " . $syncResults['joueurs'];

        // Synchronisation des équipes
        $equipesM = $api->getEquipesByClub($numClub, 'M');
        $equipesF = $api->getEquipesByClub($numClub, 'F');
        $syncResults['equipes'] = count($equipesM) + count($equipesF);
        $debugLog[] = "Équipes M récupérées: " . count($equipesM);
        $debugLog[] = "Équipes F récupérées: " . count($equipesF);

        if ($api->getEchecs() === 2) {
            throw new Exception($sansReponse);
        }

        // Vérifier si aucune donnée n'a été récupérée
        if ($syncResults['joueurs'] === 0 && $syncResults['equipes'] === 0) {
            throw new Exception('Aucune donnée récupérée. Vérifiez vos identifiants API et le numéro de club.');
        }

        // Pour chaque équipe, synchroniser classements et rencontres
        $allEquipes = array_merge($equipesM, $equipesF);
        foreach ($allEquipes as $equipe) {
            if (isset($equipe['iddiv']) && isset($equipe['idpoule'])) {
                $api->getPouleClassement($equipe['iddiv'], $equipe['idpoule']);
                $api->getPouleRencontres($equipe['iddiv'], $equipe['idpoule']);
            }
        }

        if ($api->getEchecs() > 0) {
            $debugLog[] = self::messageIncomplet($api->getEchecs());
        }

        $syncResults['sans_reponse'] = $api->getEchecs();

        return $syncResults;
    }
}

}
