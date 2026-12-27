<?php

declare(strict_types=1);

namespace MonClubTT\Tests\Integration;

use MonClubTT_AccesFFTTApi;
use MonClubTT_Constantes;
use PHPUnit\Framework\TestCase;
use WP_Error;

require_once __DIR__ . '/wp-donnees.php';
require_once __DIR__ . '/../../models/ParametresPlugin.php';
require_once __DIR__ . '/../../models/AccesFFTTApi.php';

/**
 * Client de l'API FFTT avec des réponses HTTP simulées : signature des
 * appels, lecture du XML et de son encodage, échecs, cache et journal.
 */
final class AccesFFTTApiTest extends TestCase
{
    /** @var list<string> URL appelées, hors initialisation du serial. */
    private array $appels = [];

    /** @var list<string> */
    private array $initialisations = [];

    protected function setUp(): void
    {
        monclubtt_test_reinitialiser();
        update_option(MonClubTT_Constantes::MONCLUBTT_ID_APPLICATION, 'AM001');
        update_option(MonClubTT_Constantes::MONCLUBTT_MOT_DE_PASSE, 'secret');
        update_option(MonClubTT_Constantes::MONCLUBTT_NUM_CLUB, '10330011');
    }

    protected function tearDown(): void
    {
        monclubtt_test_reinitialiser();
    }

    /** @param string|WP_Error|callable(string): (string|WP_Error) $reponse Corps XML, erreur, ou fonction de l'URL. */
    private function api(string|WP_Error|callable $reponse, int $code = 200): MonClubTT_AccesFFTTApi
    {
        monclubtt_test_pre_http_request(function (string $url) use ($reponse, $code) {
            if (str_contains($url, 'xml_initialisation.php')) {
                $this->initialisations[] = $url;
                return ['response' => ['code' => 200], 'body' => ''];
            }
            $this->appels[] = $url;
            $corps = is_callable($reponse) ? $reponse($url) : $reponse;

            return $corps instanceof WP_Error
                ? $corps
                : ['response' => ['code' => $code], 'body' => $corps, 'headers' => ['content-type' => 'text/xml']];
        });

        return new MonClubTT_AccesFFTTApi();
    }

    private function activerLeJournal(): void
    {
        update_option(MonClubTT_Constantes::MONCLUBTT_API_LOGS_ACTIFS, '1');
        $GLOBALS['monclubtt_test_admin'] = true;
    }

    /** @return list<string> */
    private function journal(): array
    {
        return array_column(MonClubTT_AccesFFTTApi::getApiLogs(), 'message');
    }

    // --- Signature et initialisation -------------------------------------

    public function test_should_sign_each_call_with_app_id_serial_and_hmac_of_timestamp(): void
    {
        $api = $this->api('<liste><club><numero>10330011</numero></club></liste>');

        $api->getClub('10330011');

        $params = [];
        parse_str((string) parse_url($this->appels[0], PHP_URL_QUERY), $params);
        $this->assertSame('10330011', $params['club']);
        $this->assertSame('AM001', $params['id']);
        $this->assertMatchesRegularExpression('/^[A-Z]{15}$/', $api->getSerial());
        $this->assertSame($api->getSerial(), $params['serie']);
        $this->assertIsString($params['tm']);
        $this->assertMatchesRegularExpression('/^\d{17}$/', $params['tm']);
        $this->assertSame(hash_hmac('sha1', $params['tm'], md5('secret')), $params['tmc']);
    }

    public function test_should_keep_serial_between_instances(): void
    {
        $premier = $this->api('<liste/>')->getSerial();

        $this->assertSame($premier, $this->api('<liste/>')->getSerial());
    }

    public function test_should_initialize_serial_once_before_first_real_call(): void
    {
        $api = $this->api('<liste><club><numero>1</numero></club></liste>');
        $this->assertSame([], $this->initialisations);

        $api->getClub('1');
        $api->getClub('2');

        $this->assertCount(1, $this->initialisations);
        $this->assertCount(2, $this->appels);
    }

    // --- Lecture du XML ---------------------------------------------------

    public function test_should_wrap_single_element_in_list(): void
    {
        $un   = $this->api('<liste><joueur><licence>1</licence></joueur></liste>')->getJoueursByClub('1');
        $deux = $this->api('<liste><joueur><licence>1</licence></joueur><joueur><licence>2</licence></joueur></liste>')->getJoueursByClub('1');

        $this->assertSame([['licence' => '1']], $un);
        $this->assertSame([['licence' => '1'], ['licence' => '2']], $deux);
        $this->assertSame([], $this->api('<liste/>')->getJoueursByClub('1'));
    }

    public function test_should_convert_latin1_content_to_utf8(): void
    {
        $latin1 = mb_convert_encoding('<?xml version="1.0" encoding="ISO-8859-1"?><liste><club><nom>Bègles Événement</nom></club></liste>', 'ISO-8859-1', 'UTF-8');

        $this->assertSame(['nom' => 'Bègles Événement'], $this->api($latin1)->getClub('1'));
    }

    public function test_should_not_convert_twice_utf8_content_declared_as_latin1(): void
    {
        $utf8 = '<?xml version="1.0" encoding="ISO-8859-1"?><liste><club><nom>Bègles Événement</nom></club></liste>';

        $this->assertSame(['nom' => 'Bègles Événement'], $this->api($utf8)->getClub('1'));
    }

    public function test_should_complete_player_with_default_nationality_and_progressions(): void
    {
        $api = $this->api('<liste><joueur><licence>3312345</licence><natio></natio><point>1250.5</point><apoint>1240</apoint><valinit>1200</valinit></joueur></liste>');

        $joueur = $api->getJoueur('3312345');

        $this->assertSame('F', $joueur['natio']);
        $this->assertSame(10.5, $joueur['progmois']);
        $this->assertSame(50.5, $joueur['progann']);
        $this->assertStringContainsString('3312345', $joueur['photo']);
    }

    public function test_should_return_null_for_unknown_player(): void
    {
        $this->assertNull($this->api('<liste/>')->getJoueur('0'));
    }

    // --- Échecs -----------------------------------------------------------

    public function test_should_fail_without_exception_on_network_http_empty_or_invalid_answer(): void
    {
        $this->activerLeJournal();

        $this->assertFalse($this->api(new WP_Error('http_request_failed', 'Délai dépassé'))->getData('https://fftt.test/a.php'));
        $this->assertFalse($this->api('<erreur/>', 500)->getData('https://fftt.test/b.php'));
        $this->assertFalse($this->api('')->getData('https://fftt.test/c.php'));
        $this->assertFalse($this->api('<liste><club>')->getData('https://fftt.test/d.php'));

        $journal = implode("\n", $this->journal());
        $this->assertStringContainsString('Erreur HTTP : Délai dépassé', $journal);
        $this->assertStringContainsString('Code HTTP 500', $journal);
        $this->assertStringContainsString('RÉPONSE VIDE', $journal);
        $this->assertStringContainsString('Erreur parsing XML', $journal);
    }

    public function test_should_read_valid_empty_answer_as_empty_result_not_as_error(): void
    {
        $this->activerLeJournal();
        $api = $this->api('<liste/>');

        $this->assertSame([], $api->getData('https://fftt.test/a.php'));
        $this->assertSame([], $api->getEquipesByClub('10330011', 'F'));
        $this->assertStringNotContainsString('Erreur', implode("\n", $this->journal()));
    }

    public function test_should_not_cache_empty_match_sheet(): void
    {
        $api = $this->api('<liste/>');

        $this->assertFalse($api->getRencontreDetail('42'));
        $this->assertFalse($api->getRencontreDetail('42'));
        $this->assertCount(2, $this->appels);
    }

    public function test_should_return_empty_collection_when_call_fails(): void
    {
        $this->assertSame([], $this->api('', 500)->getJoueursByClub('1'));
        $this->assertNull($this->api('', 500)->getClub('1'));
    }

    // --- Équipes et cache -------------------------------------------------

    public function test_should_read_division_and_pool_from_team_link(): void
    {
        $api = $this->api('<liste>'
            . '<equipe><libequipe>US TALENCE 1</libequipe><liendivision>cx_poule=123&amp;D1=456&amp;organisme_pere=7</liendivision></equipe>'
            . '<equipe><libequipe>US TALENCE 2</libequipe><liendivision>http://x.test/p?D1=9&amp;cx_poule=8</liendivision></equipe>'
            . '<equipe><libequipe>US TALENCE 3</libequipe><liendivision></liendivision></equipe>'
            . '</liste>');

        $equipes = $api->getEquipesByClub('10330011', 'M');

        $this->assertSame(
            [['123', '456'], ['8', '9'], [null, null]],
            array_map(static fn (array $e): array => [$e['idpoule'], $e['iddiv']], $equipes)
        );
    }

    public function test_should_serve_teams_from_cache_until_forced(): void
    {
        $api = $this->api('<liste><equipe><libequipe>A 1</libequipe></equipe></liste>');

        $api->getEquipesByClub('10330011', 'M');
        $api->getEquipesByClub('10330011', 'M');
        $this->assertCount(1, $this->appels);
        $this->assertIsInt($api->getCacheUpdatedAt('equipes_club', ['numclu' => '10330011', 'type' => 'M']));

        $api->getEquipesByClub('10330011', 'F');
        $this->assertCount(2, $this->appels);

        $api->forcerRelecture(true);
        $api->getEquipesByClub('10330011', 'M');
        $this->assertCount(3, $this->appels);
    }

    /** Une panne pendant la synchro ne vide plus les pages du site. */
    public function test_should_keep_previous_data_when_forced_read_fails(): void
    {
        $corps = '<liste><equipe><libequipe>A 1</libequipe></equipe><licence><licence>1</licence></licence>'
            . '<classement><equipe>A 1</equipe></classement><tour><libelle>Tour 1</libelle></tour></liste>';
        $api = $this->api(function () use (&$corps) {
            return $corps;
        });
        $lire = static fn (): array => [
            $api->getEquipesByClub('1', 'M'),
            $api->getLicencesDuClubEnCache('1'),
            $api->getPouleClassement('4', '5'),
            $api->getPouleRencontres('4', '5'),
        ];
        $avant = $lire();
        $this->assertNotContains([], $avant);

        $corps = new WP_Error('http_request_failed', 'Délai dépassé');
        $api->forcerRelecture(true);
        $this->assertSame($avant, $lire());
        $this->assertSame(4, $api->getEchecs());

        $api->forcerRelecture(false);
        $this->assertSame(0, $api->getEchecs());
        $this->assertSame($avant, $lire());
        $this->assertCount(8, $this->appels, 'le cache sert de nouveau');
    }

    public function test_should_replace_previous_data_with_an_empty_but_valid_answer(): void
    {
        $corps = '<liste><equipe><libequipe>A 1</libequipe></equipe></liste>';
        $api = $this->api(function () use (&$corps) {
            return $corps;
        });
        $api->getEquipesByClub('1', 'F');

        $corps = '<liste/>';
        $api->forcerRelecture(true);

        $this->assertSame([], $api->getEquipesByClub('1', 'F'));
        $this->assertSame(0, $api->getEchecs());
    }

    /** Cache expiré pendant la panne : la dernière liste reçue sert encore. */
    public function test_should_serve_last_known_list_when_cache_expired_and_call_fails(): void
    {
        $corps = '<liste><equipe><libequipe>A 1</libequipe></equipe></liste>';
        $api = $this->api(function () use (&$corps) {
            return $corps;
        });
        $equipes = $api->getEquipesByClub('1', 'M');
        foreach (array_keys($GLOBALS['monclubtt_test_transients']) as $cle) {
            if (!str_ends_with((string) $cle, '__derniere')) {
                delete_transient($cle);
            }
        }
        $corps = '';

        $this->assertNotSame([], $equipes);
        $this->assertSame($equipes, $api->getEquipesByClub('1', 'M'));
        $this->assertSame($equipes, $api->getEquipesByClub('1', 'M'));
        $this->assertCount(2, $this->appels, 'un seul nouvel appel');
    }

    public function test_should_keep_empty_list_only_5_minutes_when_nothing_was_known(): void
    {
        $api = $this->api('', 500);

        $this->assertSame([], $api->getEquipesByClub('1', 'M'));
        $this->assertSame([], $api->getEquipesByClub('1', 'M'));

        $this->assertCount(1, $this->appels, 'pas un appel par page pendant la panne');
        $this->assertSame([300], array_values(array_intersect($GLOBALS['monclubtt_test_durees'], [300])));
        $this->assertFalse($api->getCacheUpdatedAt('equipes_club', ['numclu' => '1', 'type' => 'M']));
    }

    public function test_should_fall_back_to_men_for_unknown_team_type(): void
    {
        $this->api('<liste/>')->getEquipesByClub('10330011', 'X');

        $this->assertStringContainsString('type=M', $this->appels[0]);
    }

    public function test_should_not_cache_failed_match_sheet(): void
    {
        $corps = '';
        $api = $this->api(function () use (&$corps) {
            return $corps;
        });

        $this->assertFalse($api->getRencontreDetail('42'));
        $corps = '<liste><resultat><equa>A</equa></resultat></liste>';

        $this->assertSame(['resultat' => ['equa' => 'A']], $api->getRencontreDetail('42'));
        $this->assertSame(['resultat' => ['equa' => 'A']], $api->getRencontreDetail('42'));
        $this->assertCount(2, $this->appels);
    }

    // --- Durée du cache ---------------------------------------------------

    public function test_should_expire_cache_at_next_8_or_13_oclock(): void
    {
        $api = $this->api('<liste/>');
        $ttl = static function (string $heure) use ($api): int {
            $GLOBALS['monclubtt_test_maintenant'] = strtotime("2026-11-24 $heure");
            return $api->computeHalfDayTtlPublic();
        };

        $this->assertSame(3600, $ttl('07:00:00'));
        $this->assertSame(5 * 3600, $ttl('08:00:00'));
        $this->assertSame(60, $ttl('12:59:30'));
        $this->assertSame(19 * 3600, $ttl('13:00:00'));
    }

    // --- Journal des appels ----------------------------------------------

    public function test_should_log_calls_without_credentials_only_when_enabled_for_admin(): void
    {
        $this->api('<liste/>')->getClub('1');
        $this->assertSame([], MonClubTT_AccesFFTTApi::getApiLogs());

        update_option(MonClubTT_Constantes::MONCLUBTT_API_LOGS_ACTIFS, '1');
        $this->api('<liste/>')->getClub('1');
        $this->assertSame([], MonClubTT_AccesFFTTApi::getApiLogs(), 'visiteur : rien');

        $GLOBALS['monclubtt_test_admin'] = true;
        $api = $this->api('<liste><club><numero>1</numero></club></liste>');
        $api->getClub('1');

        $journal = implode("\n", $this->journal());
        $this->assertStringContainsString('xml_club_detail.php?club=1', $journal);
        $this->assertStringContainsString('Réponse OK (HTTP 200)', $journal);
        $this->assertStringNotContainsString($api->getSerial(), $journal);
        $this->assertStringNotContainsString('tmc=', str_replace('tmc=[REDACTED]', '', $journal));

        MonClubTT_AccesFFTTApi::clearApiLogs();
        $this->assertSame([], MonClubTT_AccesFFTTApi::getApiLogs());
    }

    public function test_should_keep_only_last_50_log_entries(): void
    {
        $this->activerLeJournal();
        $api = $this->api('<liste><club><numero>1</numero></club></liste>');

        for ($i = 0; $i < 30; $i++) {
            $api->getClub((string) $i);
        }

        $journal = $this->journal();
        $this->assertCount(50, $journal);
        $this->assertSame('Réponse OK (HTTP 200)', end($journal));
    }
}
