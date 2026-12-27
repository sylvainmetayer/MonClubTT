<?php

declare(strict_types=1);

namespace MonClubTT\Tests\Unit\GestionEquipes;

use MonClubTT\GestionEquipes\Domain\AppearanceHistory;
use MonClubTT\GestionEquipes\Domain\BurnageChecker;
use MonClubTT\GestionEquipes\Domain\MatchAppearance;
use MonClubTT\GestionEquipes\Domain\Player;
use MonClubTT\GestionEquipes\Domain\TeamComposition;
use MonClubTT\GestionEquipes\Repository\PlayerRepository;
use MonClubTT\GestionEquipes\Repository\TeamCompositionRepository;
use MonClubTT\GestionEquipes\Repository\TeamForfeitRepository;
use PHPUnit\Framework\TestCase;

/**
 * Brûlage et règles de participation (FFTT II.112, II.609, LNATT 4.1) :
 * chaque règle seule, puis ses exceptions.
 */
final class BurnageCheckerTest extends TestCase
{
    private const SAISON = '2026-2027';

    /** @var MatchAppearance[] */
    private array $rencontres = [];

    /** @var TeamComposition[] */
    private array $compositions = [];

    /** @var array<int, Player> */
    private array $joueurs = [];

    /** @var list<array{int, int, string}> phase, journée, équipe */
    private array $forfaits = [];

    protected function setUp(): void
    {
        $GLOBALS['monclubtt_test_options'] = [];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['monclubtt_test_options']);
    }

    private function aJoue(int $joueur, int $journee, string $equipe, int $phase = 1): void
    {
        $this->rencontres[] = new MatchAppearance(
            0,
            self::SAISON,
            $phase,
            $journee,
            $equipe,
            BurnageChecker::extractTeamRank($equipe) ?? 0,
            $joueur,
            1,
            '',
            null
        );
    }

    private function estCompose(int $joueur, int $journee, string $equipe, int $phase = 1): void
    {
        $this->compositions[] = new TeamComposition(0, self::SAISON, $phase, $journee, $equipe, count($this->compositions) + 1, $joueur);
    }

    private function joueur(int $id, bool $etranger = false, int $points = 0, string $saisonPoints = self::SAISON): void
    {
        $this->joueurs[$id] = new Player(
            $id,
            '',
            'Prénom',
            'Nom',
            '',
            '',
            '',
            500,
            '',
            $etranger,
            false,
            false,
            '',
            null,
            true,
            $points,
            $saisonPoints
        );
    }

    /** @param array<string, string> $niveauParEquipe */
    private function niveaux(array $niveauParEquipe): void
    {
        $equipes = [];
        foreach ($niveauParEquipe as $code => $niveau) {
            $equipes[] = ['code' => $code, 'level' => $niveau];
        }
        $GLOBALS['monclubtt_test_options']['monclubtt_ge_teams'] = $equipes;
    }

    private function checker(): BurnageChecker
    {
        $historique = new class ($this->rencontres) implements AppearanceHistory {
            /** @param MatchAppearance[] $rencontres */
            public function __construct(private array $rencontres)
            {
            }

            public function findByPlayerAndPhase(string $season, int $phase, int $playerId): array
            {
                return array_values(array_filter(
                    $this->rencontres,
                    static fn (MatchAppearance $r): bool => $r->season === $season && $r->phase === $phase && $r->playerId === $playerId
                ));
            }

            public function findByPhaseAndRound(string $season, int $phase, int $round): array
            {
                return array_values(array_filter(
                    $this->rencontres,
                    static fn (MatchAppearance $r): bool => $r->season === $season && $r->phase === $phase && $r->round === $round
                ));
            }
        };

        $compositions = $this->createStub(TeamCompositionRepository::class);
        $compositions->method('findByTeamAndRound')->willReturnCallback(
            fn (string $s, int $p, int $j, string $e): array => array_values(array_filter(
                $this->compositions,
                static fn (TeamComposition $c): bool => $c->phase === $p && $c->round === $j && $c->teamCode === $e
            ))
        );

        $joueurs = $this->createStub(PlayerRepository::class);
        $joueurs->method('findById')->willReturnCallback(fn (int $id): ?Player => $this->joueurs[$id] ?? null);

        $forfaits = $this->createStub(TeamForfeitRepository::class);
        $forfaits->method('isForfeit')->willReturnCallback(
            fn (string $s, int $p, int $j, string $e): bool => in_array([$p, $j, $e], $this->forfaits, true)
        );
        $forfaits->method('teamsForRound')->willReturnCallback(
            fn (string $s, int $p, int $j): array => array_column(
                array_filter($this->forfaits, static fn (array $f): bool => $f[0] === $p && $f[1] === $j),
                2
            )
        );

        return new BurnageChecker($historique, $compositions, $joueurs, $forfaits);
    }

    /** @return array{bool, ?string} brûlé, motif */
    private function statut(int $joueur, int $journee, string $equipe, int $phase = 1): array
    {
        $statut = $this->checker()->statusFor(self::SAISON, $phase, $journee, $equipe, $joueur);

        return [$statut->burned, $statut->reason];
    }

    // --- Lecture du numéro d'équipe et du niveau -------------------------

    public function test_should_read_team_rank_from_first_number_of_code(): void
    {
        $this->assertSame(1, BurnageChecker::extractTeamRank('T1'));
        $this->assertSame(12, BurnageChecker::extractTeamRank('Équipe 12'));
        // Premier nombre du code, pas le dernier : une équipe « U13-2 » porte le numéro 13.
        $this->assertSame(13, BurnageChecker::extractTeamRank('U13-2'));
        $this->assertNull(BurnageChecker::extractTeamRank('Vétérans'));
    }

    public function test_should_require_minimum_points_only_in_pre_nationale_and_r1(): void
    {
        $this->assertSame(1200, BurnageChecker::minimumPointsForLevel('Pré-Nationale'));
        $this->assertSame(1200, BurnageChecker::minimumPointsForLevel('PN'));
        $this->assertSame(1000, BurnageChecker::minimumPointsForLevel('Régionale 1'));
        $this->assertSame(1000, BurnageChecker::minimumPointsForLevel('r1'));
        $this->assertSame(1000, BurnageChecker::minimumPointsForLevel('R 1'));
        $this->assertSame(1000, BurnageChecker::minimumPointsForLevel('Regionale1'));
        $this->assertSame(1200, BurnageChecker::minimumPointsForLevel('Prénationale'));
        $this->assertNull(BurnageChecker::minimumPointsForLevel('R2'));
        $this->assertNull(BurnageChecker::minimumPointsForLevel(''));
    }

    // --- Règle 2 : brûlage après 2 rencontres ----------------------------

    public function test_should_not_burn_player_without_history(): void
    {
        $this->assertSame([false, null], $this->statut(7, 1, 'T3'));
    }

    public function test_should_not_burn_after_a_single_match(): void
    {
        $this->aJoue(7, 1, 'T1');

        $this->assertSame([false, null], $this->statut(7, 3, 'T4'));
    }

    public function test_should_burn_for_weaker_team_after_two_matches_in_same_team(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(7, 2, 'T1');

        $this->assertSame([true, 'rule2'], $this->statut(7, 3, 'T2'));
        $this->assertSame([false, null], $this->statut(7, 3, 'T1'));
    }

    public function test_should_use_weakest_of_two_strongest_teams_as_ceiling(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(7, 2, 'T3');

        $this->assertSame([false, null], $this->statut(7, 3, 'T3'));
        $this->assertSame([true, 'rule2'], $this->statut(7, 3, 'T4'));
    }

    public function test_should_not_burn_retroactively_for_matches_played_later(): void
    {
        $this->aJoue(7, 3, 'T1');
        $this->aJoue(7, 4, 'T1');

        $this->assertSame([false, null], $this->statut(7, 3, 'T2'));
        $this->assertSame([false, null], $this->statut(7, 4, 'T2'));
        $this->assertSame([true, 'rule2'], $this->statut(7, 5, 'T2'));
    }

    public function test_should_ignore_matches_of_another_phase(): void
    {
        $this->aJoue(7, 1, 'T1', 1);
        $this->aJoue(7, 2, 'T1', 1);

        $this->assertSame([false, null], $this->statut(7, 3, 'T2', 2));
    }

    public function test_should_skip_burning_rules_for_team_code_without_number(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(7, 2, 'T1');

        $this->assertSame([false, null], $this->statut(7, 3, 'Vétérans'));
    }

    public function test_should_not_burn_for_matches_played_in_team_without_number(): void
    {
        $this->aJoue(7, 1, 'Vétérans');
        $this->aJoue(7, 2, 'Vétérans');

        $this->assertSame([false, null], $this->statut(7, 3, 'T1'));
    }

    public function test_should_ignore_team_without_number_when_computing_ceiling(): void
    {
        $this->aJoue(7, 1, 'Vétérans');
        $this->aJoue(7, 2, 'T1');
        $this->aJoue(7, 3, 'T2');

        $this->assertSame([false, null], $this->statut(7, 4, 'T2'));
        $this->assertSame([true, 'rule2'], $this->statut(7, 4, 'T3'));
    }

    // --- Règle 3 : limite de la 2e journée -------------------------------

    public function test_should_allow_one_player_coming_from_stronger_team_at_round_two(): void
    {
        $this->aJoue(7, 1, 'T1');

        $this->assertSame([false, null], $this->statut(7, 2, 'T2'));
    }

    public function test_should_burn_second_player_coming_from_stronger_team_at_round_two(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(8, 1, 'T1');
        $this->estCompose(8, 2, 'T2');

        $this->assertSame([true, 'rule3'], $this->statut(7, 2, 'T2'));
    }

    public function test_should_not_count_teammate_who_played_round_one_in_same_or_weaker_team(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(8, 1, 'T2');
        $this->aJoue(9, 1, 'T3');
        $this->estCompose(8, 2, 'T2');
        $this->estCompose(9, 2, 'T2');

        $this->assertSame([false, null], $this->statut(7, 2, 'T2'));
    }

    public function test_should_not_count_round_one_in_team_without_number_for_round_two_limit(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(8, 1, 'Vétérans');
        $this->estCompose(8, 2, 'T2');

        $this->assertSame([false, null], $this->statut(7, 2, 'T2'));
        $this->assertSame([false, null], $this->statut(8, 2, 'T2'));
    }

    public function test_should_apply_round_two_limit_only_at_round_two(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(8, 1, 'T1');
        $this->estCompose(8, 3, 'T2');

        $this->assertSame([false, null], $this->statut(7, 3, 'T2'));
    }

    // --- Forfaits ---------------------------------------------------------

    public function test_should_burn_player_of_another_team_after_forfeit_at_round_one(): void
    {
        $this->forfaits[] = [1, 1, 'T2'];
        $this->aJoue(7, 1, 'T3');

        $this->assertSame([true, 'forfeit'], $this->statut(7, 2, 'T2'));
        $this->assertSame([false, null], $this->statut(8, 2, 'T2'));
    }

    public function test_should_burn_previous_round_players_of_forfeit_team_for_weaker_teams(): void
    {
        $this->forfaits[] = [1, 3, 'T1'];
        $this->aJoue(7, 2, 'T1');

        $this->assertSame([true, 'forfeit'], $this->statut(7, 3, 'T2'));
        $this->assertSame([false, null], $this->statut(8, 3, 'T2'));
    }

    public function test_should_not_burn_for_stronger_team_when_weaker_team_forfeits(): void
    {
        $this->forfaits[] = [1, 3, 'T3'];
        $this->aJoue(7, 2, 'T3');

        $this->assertSame([false, null], $this->statut(7, 3, 'T2'));
    }

    // --- Plafond du joueur (onglet Dispos) --------------------------------

    public function test_should_report_no_ceiling_without_two_matches_or_forfeit(): void
    {
        $this->aJoue(7, 1, 'T1');

        $this->assertNull($this->checker()->maxTeamRankFor(self::SAISON, 1, 3, 7));
    }

    public function test_should_report_rule_two_ceiling_of_player(): void
    {
        $this->aJoue(7, 1, 'T1');
        $this->aJoue(7, 2, 'T3');

        $this->assertSame(['rank' => 3, 'reason' => 'rule2'], $this->checker()->maxTeamRankFor(self::SAISON, 1, 3, 7));
        $this->assertNull($this->checker()->maxTeamRankFor(self::SAISON, 1, 2, 7));
    }

    public function test_should_report_forfeit_ceiling_when_lower_than_rule_two(): void
    {
        $this->aJoue(7, 1, 'T3');
        $this->aJoue(7, 2, 'T1');
        $this->forfaits[] = [1, 3, 'T1'];

        $this->assertSame(['rank' => 1, 'reason' => 'forfeit'], $this->checker()->maxTeamRankFor(self::SAISON, 1, 3, 7));
        $this->assertSame(['rank' => 3, 'reason' => 'rule2'], $this->checker()->maxTeamRankFor(self::SAISON, 1, 4, 7));
    }

    // --- Points minimum ---------------------------------------------------

    public function test_should_burn_player_below_minimum_points_of_division(): void
    {
        $this->niveaux(['T1' => 'Pré-Nationale']);
        $this->joueur(7, points: 1199);
        $this->joueur(8, points: 1200);

        $this->assertSame([true, 'min_points'], $this->statut(7, 1, 'T1'));
        $this->assertSame([false, null], $this->statut(8, 1, 'T1'));
    }

    public function test_should_not_block_on_points_of_another_season_or_unknown(): void
    {
        $this->niveaux(['T1' => 'R1']);
        $this->joueur(7, points: 800, saisonPoints: '2025-2026');
        $this->joueur(8, points: 0);

        $this->assertSame([false, null], $this->statut(7, 1, 'T1'));
        $this->assertSame([false, null], $this->statut(8, 1, 'T1'));
    }

    public function test_should_not_require_points_in_division_without_minimum(): void
    {
        $this->niveaux(['T1' => 'Régionale 2']);
        $this->joueur(7, points: 500);

        $this->assertSame([false, null], $this->statut(7, 1, 'T1'));
    }

    public function test_should_keep_player_qualified_in_phase_two_after_three_matches_with_team(): void
    {
        $this->niveaux(['T1' => 'R1']);
        $this->joueur(7, points: 900);
        $this->joueur(8, points: 900);
        foreach ([1, 2, 3] as $journee) {
            $this->aJoue(7, $journee, 'T1', 1);
        }
        $this->aJoue(8, 1, 'T1', 1);
        $this->aJoue(8, 2, 'T1', 1);
        $this->aJoue(8, 3, 'T2', 1);

        $this->assertSame([false, null], $this->statut(7, 1, 'T1', 2));
        $this->assertSame([true, 'min_points'], $this->statut(8, 1, 'T1', 2));
    }

    // --- Étrangers --------------------------------------------------------

    public function test_should_burn_second_foreign_player_of_team(): void
    {
        $this->joueur(7, etranger: true);
        $this->joueur(8, etranger: true);
        $this->joueur(9);
        $this->estCompose(8, 1, 'T1');
        $this->estCompose(9, 1, 'T1');

        $this->assertSame([true, 'foreign'], $this->statut(7, 1, 'T1'));
        $this->assertSame([false, null], $this->statut(9, 1, 'T1'));
    }

    public function test_should_allow_single_foreign_player_even_when_already_in_composition(): void
    {
        $this->joueur(7, etranger: true);
        $this->joueur(9);
        $this->estCompose(7, 1, 'T1');
        $this->estCompose(9, 1, 'T1');

        $this->assertSame([false, null], $this->statut(7, 1, 'T1'));
    }

    public function test_should_still_check_foreign_limit_for_team_code_without_number(): void
    {
        $this->joueur(7, etranger: true);
        $this->joueur(8, etranger: true);
        $this->estCompose(8, 1, 'Vétérans');

        $this->assertSame([true, 'foreign'], $this->statut(7, 1, 'Vétérans'));
    }
}
