<?php

declare(strict_types=1);

namespace MonClubTT\Tests\Integration;

use Exception;
use MonClubTT_Constantes;
use MonClubTT_SynchroFFTTWP;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/wp-donnees.php';

/** Synchronisation complète avec des réponses HTTP simulées. */
final class SynchroFFTTWPTest extends TestCase
{
    /** @var array<string, string> Corps renvoyé par page de l'API ; absente : la FFTT ne répond pas. */
    private array $reponses = [];

    protected function setUp(): void
    {
        monclubtt_test_reinitialiser();
        update_option(MonClubTT_Constantes::MONCLUBTT_ID_APPLICATION, 'AM001');
        update_option(MonClubTT_Constantes::MONCLUBTT_MOT_DE_PASSE, 'secret');
        update_option(MonClubTT_Constantes::MONCLUBTT_NUM_CLUB, '10330011');
        monclubtt_test_pre_http_request(function (string $url): array {
            foreach ($this->reponses as $page => $corps) {
                if (str_contains($url, $page)) {
                    return ['response' => ['code' => 200], 'body' => $corps, 'headers' => ['content-type' => 'text/xml']];
                }
            }
            return ['response' => ['code' => 503], 'body' => '', 'headers' => ['content-type' => 'text/xml']];
        });
    }

    protected function tearDown(): void
    {
        monclubtt_test_reinitialiser();
    }

    public function test_should_keep_teams_and_last_sync_date_when_fftt_is_down(): void
    {
        $this->reponses = [
            'xml_licence_b.php'  => '<liste/>',
            'xml_equipe.php'     => '<liste><equipe><libequipe>A 1</libequipe><liendivision>cx_poule=1&amp;D1=2</liendivision></equipe></liste>',
            'xml_result_equ.php' => '<liste><classement><equipe>A 1</equipe></classement></liste>',
        ];
        $this->assertSame(['joueurs' => 0, 'equipes' => 2, 'sans_reponse' => 0], MonClubTT_SynchroFFTTWP::lancer());
        $this->assertIsInt(get_option('monclubtt_last_sync'));
        update_option('monclubtt_last_sync', 1);
        $avant = $GLOBALS['monclubtt_test_transients'];

        foreach ([[], ['xml_licence_b.php' => '<liste/>']] as $reponses) {
            $this->reponses = $reponses;
            try {
                MonClubTT_SynchroFFTTWP::lancer();
                $this->fail('la panne doit être signalée');
            } catch (Exception $e) {
                $this->assertStringContainsString('sont gardées', $e->getMessage());
            }
            $this->assertSame(1, get_option('monclubtt_last_sync'));
        }

        $equipes = static fn (array $transients): array => array_filter($transients, static fn ($v): bool => is_array($v) && isset($v[0]['libequipe']));
        $this->assertCount(4, $equipes($avant), 'deux listes, et leur copie de secours');
        $this->assertSame($equipes($avant), $equipes($GLOBALS['monclubtt_test_transients']));

        // Une liste sur deux, et la poule de l'autre : signalé, pas bloquant.
        $this->reponses = ['xml_licence_b.php' => '<liste/>', 'type=M' => '<liste/>'];
        $this->assertSame(['joueurs' => 0, 'equipes' => 1, 'sans_reponse' => 3], MonClubTT_SynchroFFTTWP::lancer());
    }
}
