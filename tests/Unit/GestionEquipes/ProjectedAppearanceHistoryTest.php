<?php

declare(strict_types=1);

namespace MonClubTT\Tests\Unit\GestionEquipes;

use MonClubTT\GestionEquipes\Domain\AppearanceHistory;
use MonClubTT\GestionEquipes\Domain\MatchAppearance;
use MonClubTT\GestionEquipes\Domain\ProjectedAppearanceHistory;
use MonClubTT\GestionEquipes\Domain\TeamComposition;
use MonClubTT\GestionEquipes\Repository\TeamCompositionRepository;
use MonClubTT\GestionEquipes\Repository\TeamForfeitRepository;
use MonClubTT\GestionEquipes\Repository\ValidatedRoundRepository;
use PHPUnit\Framework\TestCase;

/**
 * Rencontres jouées + compositions prévues des journées précédentes :
 * ce qui est projeté et ce qui ne l'est pas.
 */
final class ProjectedAppearanceHistoryTest extends TestCase
{
    private const SAISON = '2026-2027';

    /** @var list<array{int, string}> journée, équipe */
    private array $validees = [];

    /** @var list<array{int, string}> journée, équipe */
    private array $forfaits = [];

    /**
     * @param MatchAppearance[] $jouees
     * @param list<array{int, string, ?int}> $prevues journée, équipe, joueur
     */
    private function historique(array $jouees, array $prevues, int $jusquA = 3): ProjectedAppearanceHistory
    {
        $played = new class ($jouees) implements AppearanceHistory {
            /** @param MatchAppearance[] $jouees */
            public function __construct(private array $jouees)
            {
            }

            public function findByPlayerAndPhase(string $season, int $phase, int $playerId): array
            {
                return array_values(array_filter($this->jouees, static fn (MatchAppearance $r): bool => $r->phase === $phase && $r->playerId === $playerId));
            }

            public function findByPhaseAndRound(string $season, int $phase, int $round): array
            {
                return array_values(array_filter($this->jouees, static fn (MatchAppearance $r): bool => $r->phase === $phase && $r->round === $round));
            }
        };

        $slots = [];
        foreach ($prevues as $i => [$journee, $equipe, $joueur]) {
            $slots[] = new TeamComposition(0, self::SAISON, 1, $journee, $equipe, $i + 1, $joueur);
        }
        $compositions = $this->createStub(TeamCompositionRepository::class);
        $compositions->method('findByPhase')->willReturn($slots);

        $validations = $this->createStub(ValidatedRoundRepository::class);
        $validations->method('isValidated')->willReturnCallback(
            fn (string $s, int $p, int $j, string $e): bool => in_array([$j, $e], $this->validees, true)
        );

        $forfaits = $this->createStub(TeamForfeitRepository::class);
        $forfaits->method('isForfeit')->willReturnCallback(
            fn (string $s, int $p, int $j, string $e): bool => in_array([$j, $e], $this->forfaits, true)
        );

        return new ProjectedAppearanceHistory($played, $compositions, $validations, $forfaits, self::SAISON, 1, $jusquA);
    }

    private function jouee(int $joueur, int $journee, string $equipe, int $phase = 1): MatchAppearance
    {
        return new MatchAppearance(1, self::SAISON, $phase, $journee, $equipe, 1, $joueur, 1, '2026-10-01', null);
    }

    /**
     * @param MatchAppearance[] $rencontres
     * @return list<string>
     */
    private function resume(array $rencontres): array
    {
        return array_map(static fn (MatchAppearance $r): string => "J{$r->round} {$r->teamCode} #{$r->playerId} rang {$r->teamRank}", $rencontres);
    }

    public function test_should_add_planned_compositions_of_earlier_rounds_in_round_order(): void
    {
        $historique = $this->historique([$this->jouee(7, 2, 'T1')], [[1, 'T2', 7], [1, 'T2', 8]]);

        $this->assertSame(
            ['J1 T2 #7 rang 2', 'J2 T1 #7 rang 1'],
            $this->resume($historique->findByPlayerAndPhase(self::SAISON, 1, 7))
        );
        $this->assertSame(
            ['J1 T2 #7 rang 2', 'J1 T2 #8 rang 2'],
            $this->resume($historique->findByPhaseAndRound(self::SAISON, 1, 1))
        );
    }

    public function test_should_not_project_studied_round_nor_later_ones(): void
    {
        $historique = $this->historique([], [[3, 'T1', 7], [4, 'T1', 7]]);

        $this->assertSame([], $historique->findByPlayerAndPhase(self::SAISON, 1, 7));
        $this->assertSame([], $historique->findByPhaseAndRound(self::SAISON, 1, 3));
    }

    public function test_should_not_project_empty_slot_validated_team_or_forfeit_team(): void
    {
        $this->validees[] = [1, 'T1'];
        $this->forfaits[] = [2, 'T2'];
        $historique = $this->historique([], [[1, 'T1', 7], [2, 'T2', 7], [1, 'T3', null], [2, 'T3', 7]]);

        $this->assertSame(['J2 T3 #7 rang 3'], $this->resume($historique->findByPlayerAndPhase(self::SAISON, 1, 7)));
    }

    public function test_should_leave_other_season_and_phase_untouched(): void
    {
        $historique = $this->historique([$this->jouee(7, 1, 'T1', 2)], [[1, 'T2', 7]]);

        $this->assertSame(['J1 T1 #7 rang 1'], $this->resume($historique->findByPlayerAndPhase(self::SAISON, 2, 7)));
        $this->assertSame(['J1 T1 #7 rang 1'], $this->resume($historique->findByPhaseAndRound(self::SAISON, 2, 1)));
        $this->assertSame([], $historique->findByPlayerAndPhase('2025-2026', 1, 99));
    }
}
