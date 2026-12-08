<?php

declare(strict_types=1);

namespace MonClubTT\Tests\Unit\GestionEquipes;

use MonClubTT\GestionEquipes\Domain\Availability;
use MonClubTT\GestionEquipes\Domain\BurnageStatus;
use MonClubTT\GestionEquipes\Domain\Division;
use MonClubTT\GestionEquipes\Domain\JourneeDates;
use MonClubTT\GestionEquipes\Domain\MagicLink;
use MonClubTT\GestionEquipes\Domain\MatchAppearance;
use MonClubTT\GestionEquipes\Domain\PhaseSquad;
use MonClubTT\GestionEquipes\Domain\Player;
use MonClubTT\GestionEquipes\Domain\QualificationRules;
use MonClubTT\GestionEquipes\Domain\TeamComposition;
use PHPUnit\Framework\TestCase;

/**
 * Petits objets du domaine : niveaux d'équipe, liens magiques, lecture des
 * lignes de base de données.
 */
final class DomainModelsTest extends TestCase
{
    public function test_should_normalize_level_labels_and_abbreviations(): void
    {
        $this->assertSame('prenationale', Division::normalize('  Pré-Nationale '));
        $this->assertSame('r1', Division::normalize('R 1'));
        $this->assertSame('regionale2', Division::normalize('Régionale 2'));
    }

    public function test_should_require_full_team_only_in_regional_divisions(): void
    {
        foreach (['PN', 'Pré-Nationale', 'Prénationale', 'R1', 'R 1', 'Régionale 2', 'Regionale2', 'r3'] as $niveau) {
            $this->assertTrue(Division::requiresFullTeam($niveau), $niveau);
        }
        foreach (['Pré-Régionale', 'D1', 'Nationale 3', ''] as $niveau) {
            $this->assertFalse(Division::requiresFullTeam($niveau), $niveau);
        }
    }

    public function test_should_expire_magic_link_once_its_utc_date_is_past(): void
    {
        $lien = static fn (int $decalage): MagicLink => new MagicLink(1, 7, '2026-2027', gmdate('Y-m-d H:i:s', time() + $decalage), null);

        $this->assertTrue($lien(-60)->isExpired());
        $this->assertFalse($lien(3600)->isExpired());
    }

    public function test_should_read_player_row_with_optional_columns_missing(): void
    {
        $joueur = Player::fromRow([
            'id' => '7', 'external_id' => 'x', 'first_name' => 'Jean', 'last_name' => 'Le Gall',
            'license_number' => '3312345', 'phone' => '', 'ranking' => '812', 'usual_team' => 'T2',
            'is_foreign' => '0', 'is_young' => '1', 'is_mutation' => '0',
        ]);

        $this->assertSame('Jean Le Gall', $joueur->fullName());
        $this->assertSame('JLG', $joueur->initials());
        $this->assertSame('ÉD', Player::fromRow(['first_name' => 'élodie', 'last_name' => 'Durand'] + $joueur->toArray())->initials());
        $this->assertTrue($joueur->isActive);
        $this->assertSame(0, $joueur->bestOfficialPoints);
        $this->assertSame('', $joueur->email);
        $this->assertSame($joueur->toArray(), Player::fromRow($joueur->toArray())->toArray());
    }

    public function test_should_drop_captain_flag_of_empty_slot(): void
    {
        $ligne = ['id' => 1, 'season' => '2026-2027', 'phase' => 1, 'round' => 2, 'team_code' => 'T1', 'slot_number' => 3, 'is_captain' => 1];

        $this->assertFalse(TeamComposition::fromRow($ligne + ['player_id' => null])->isCaptain);
        $this->assertTrue(TeamComposition::fromRow($ligne + ['player_id' => 7])->isCaptain);
    }

    public function test_should_round_trip_database_rows(): void
    {
        $rencontre = ['id' => 3, 'season' => '2026-2027', 'phase' => 1, 'round' => 2, 'team_code' => 'T1', 'team_rank' => 1,
            'player_id' => 7, 'slot_number' => 4, 'validated_at' => '2026-10-04 18:00:00', 'validated_by' => null];
        $dispo = ['id' => 3, 'player_id' => 7, 'season' => '2026-2027', 'phase' => 1, 'round' => 2,
            'status' => Availability::STATUS_UNCERTAIN, 'status_fin' => Availability::STATUS_UNKNOWN, 'comment' => 'retour tardif'];
        $effectif = ['id' => 3, 'season' => '2026-2027', 'phase' => 2, 'team_code' => 'T1', 'player_id' => 7, 'position' => 2, 'is_captain' => true];

        $this->assertSame($rencontre, MatchAppearance::fromRow($rencontre)->toArray());
        $this->assertSame($dispo, Availability::fromRow($dispo)->toArray());
        $this->assertSame($effectif, PhaseSquad::fromRow($effectif)->toArray());
        $this->assertContains($dispo['status'], Availability::VALID_STATUSES);
    }

    public function test_should_combine_both_days_of_a_two_day_round(): void
    {
        $dispo = static fn (string $jour1, string $jour2): Availability => new Availability(1, 7, '2026-2027', 1, 2, $jour1, '', $jour2);
        [$oui, $non, $peutEtre, $sansReponse] = [Availability::STATUS_AVAILABLE, Availability::STATUS_UNAVAILABLE,
            Availability::STATUS_UNCERTAIN, Availability::STATUS_UNKNOWN];

        $this->assertSame($oui, $dispo($non, $oui)->combined(true));
        $this->assertSame($sansReponse, $dispo($non, $sansReponse)->combined(true));
        $this->assertSame($non, $dispo($non, $non)->combined(true));
        $this->assertSame($peutEtre, $dispo($non, $peutEtre)->combined(true));
        // Journée sur un seul jour : le 2e jour n'est pas lu.
        $this->assertSame($non, $dispo($non, $oui)->combined(false));
    }

    public function test_should_read_round_dates_and_detect_two_day_rounds(): void
    {
        $GLOBALS['monclubtt_test_options'] = [
            JourneeDates::optionDebut(1) => ['2026-09-19', ' 2026-10-03 ', '2026-10-17'],
            JourneeDates::optionFin(1) => ['2026-09-20', '', '2026-10-17'],
        ];

        try {
            $this->assertSame(['2026-09-19', '2026-10-03', '2026-10-17', '', '', '', ''], JourneeDates::debuts(1));
            $this->assertTrue(JourneeDates::aDeuxJours(1, 1));
            $this->assertFalse(JourneeDates::aDeuxJours(1, 2));
            // 2e jour égal au premier, ou journée sans date : un seul jour.
            $this->assertFalse(JourneeDates::aDeuxJours(1, 3));
            $this->assertFalse(JourneeDates::aDeuxJours(1, 7));
            $this->assertFalse(JourneeDates::aDeuxJours(2, 1));
            $this->assertSame('2026-09-20', JourneeDates::dernierJour('2026-09-19', '2026-09-20'));
            $this->assertSame('2026-09-19', JourneeDates::dernierJour('2026-09-19', '2026-09-18'));
        } finally {
            unset($GLOBALS['monclubtt_test_options']);
        }
    }

    public function test_should_read_magic_link_row_and_expose_burnage_status(): void
    {
        $lien = MagicLink::fromRow(['id' => '4', 'player_id' => '7', 'season' => '2026-2027', 'expires_at' => '2020-01-01 00:00:00']);

        $this->assertSame([4, 7, null], [$lien->id, $lien->playerId, $lien->usedAt]);
        $this->assertTrue($lien->isExpired());
        $this->assertSame(['burned' => false, 'reason' => null, 'detail' => ''], BurnageStatus::ok()->toArray());
    }

    public function test_should_describe_each_rule_with_known_status(): void
    {
        $statuts = [QualificationRules::CONTROLLED, QualificationRules::SIGNALED, QualificationRules::NOT_CONTROLLED];

        foreach (QualificationRules::all() as $regle) {
            $this->assertContains($regle['status'], $statuts);
            $this->assertNotSame('', $regle['title'] . $regle['summary'] . $regle['reference'] . $regle['detail']);
        }
    }
}
