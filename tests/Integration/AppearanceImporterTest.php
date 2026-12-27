<?php

declare(strict_types=1);

namespace MonClubTT\Tests\Integration;

use MonClubTT\GestionEquipes\Domain\Player;
use MonClubTT\GestionEquipes\Domain\TeamComposition;
use MonClubTT\GestionEquipes\Front\Assets;
use MonClubTT\GestionEquipes\Repository\MatchAppearanceRepository;
use MonClubTT\GestionEquipes\Repository\PlayerRepository;
use MonClubTT\GestionEquipes\Repository\TeamCompositionRepository;
use MonClubTT\GestionEquipes\Repository\ValidatedRoundRepository;
use MonClubTT\GestionEquipes\Sync\AppearanceImporter;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/wp-donnees.php';

/**
 * Import des feuilles de match FFTT : rattachement des équipes par numéro,
 * rapprochement des joueurs par nom, et ce qui est écrit en base pour une
 * rencontre jouée, exempte, sans feuille ou pas encore jouée.
 */
final class AppearanceImporterTest extends TestCase
{
    /** @var list<string> Écritures faites par l'import, dans l'ordre. */
    private array $ecritures = [];

    /** @var array<array<string, mixed>> Feuille renvoyée par identifiant de rencontre. */
    private array $feuilles = [];

    private ?Player $homonyme = null;

    /** @var list<TeamComposition> Composition déjà enregistrée pour la journée. */
    private array $composition = [];

    private bool $validee = false;

    protected function setUp(): void
    {
        monclubtt_test_reinitialiser(strtotime('2026-10-05 10:00:00'));
        update_option('monclubtt_ge_teams', [['code' => 'E1'], ['code' => 'E2']]);
    }

    protected function tearDown(): void
    {
        monclubtt_test_reinitialiser();
    }

    /**
     * @param list<mixed> $rencontres une entrée illisible de l'API n'est pas forcément un tableau
     * @return array{imported: int, rounds: list<string>, exempt: list<string>, empty: list<string>, unmatched: list<string>, unmapped: list<string>}
     */
    private function importer(array $rencontres, string $libelleEquipe = 'US TALENCE 2'): array
    {
        add_filter('monclubtt_get_equipes', static fn (): array => [
            ['libequipe' => $libelleEquipe, 'idequipe' => '77', 'iddiv' => '456', 'idpoule' => '123'],
            ['libequipe' => 'US TALENCE 9', 'idequipe' => '99'],
        ]);
        add_filter('monclubtt_get_rencontres_poule', static fn (): array => $rencontres);
        add_filter('monclubtt_get_feuille_rencontre', fn ($valeur, array $args) => $this->feuilles[$args['renc_id']] ?? null);

        $joueurs = $this->createStub(PlayerRepository::class);
        $joueurs->method('findAll')->willReturn(array_merge([
            $this->joueur(1, 'Émile', 'Le Gall'),
            $this->joueur(2, 'Anna', 'MARTIN'),
            $this->joueur(3, 'Léo', 'Petit'),
        ], $this->homonyme !== null ? [$this->homonyme] : []));

        $noter = fn (string $quoi) => function (...$args) use ($quoi): void {
            $args = array_map(
                static fn ($a) => is_array($a)
                    ? implode('+', array_map(static fn (TeamComposition $s): string => "{$s->slotNumber}:{$s->playerId}", $a))
                    : var_export($a, true),
                $args
            );
            $this->ecritures[] = $quoi . '(' . implode(', ', $args) . ')';
        };

        $rencontresJouees = $this->createStub(MatchAppearanceRepository::class);
        $rencontresJouees->method('deleteForRound')->willReturnCallback($noter('deleteForRound'));
        $rencontresJouees->method('recordForRound')->willReturnCallback($noter('recordForRound'));
        $validations = $this->createStub(ValidatedRoundRepository::class);
        $validations->method('markValidated')->willReturnCallback($noter('markValidated'));
        $compositions = $this->createStub(TeamCompositionRepository::class);
        $validations->method('isValidated')->willReturnCallback(fn (): bool => $this->validee);
        $compositions->method('findByTeamAndRound')->willReturnCallback(fn (): array => $this->composition);
        $compositions->method('clearTeam')->willReturnCallback($noter('clearTeam'));
        $compositions->method('setSlot')->willReturnCallback($noter('setSlot'));

        return (new AppearanceImporter($joueurs, $rencontresJouees, $validations, $compositions))->run();
    }

    private function joueur(int $id, string $prenom, string $nom): Player
    {
        return new Player($id, '', $prenom, $nom, '', '', '', 500, '', false, false, false, '', null);
    }

    /**
     * Rencontre de la poule où l'équipe du club (identifiant 77) reçoit.
     *
     * @param array<string, mixed> $surcharge
     * @return array<string, mixed>
     */
    private function rencontre(array $surcharge = []): array
    {
        return $surcharge + [
            'libelle'    => 'Poule 1 - tour n°3 du 04/10/2026',
            'equa'       => 'US TALENCE 2',
            'equb'       => 'CA BEGLES 1',
            'scorea'     => '9',
            'scoreb'     => '5',
            'dateprevue' => '04/10/2026',
            'lien'       => 'renc_id=42&is_retour=0&phase=1&equip_1=US+TALENCE+2&equip_2=CA+BEGLES+1&equip_id1=77&equip_id2=88',
        ];
    }

    /**
     * @param list<array{string, string}> $lignes joueur de l'équipe A, joueur de l'équipe B
     * @return array<string, mixed>
     */
    private function feuille(array $lignes, string $equa = 'US TALENCE 2', string $equb = 'CA BEGLES 1'): array
    {
        return [
            'resultat' => ['equa' => $equa, 'equb' => $equb],
            'joueur'   => array_map(static fn (array $l): array => ['xja' => $l[0], 'xjb' => $l[1]], $lignes),
        ];
    }

    // --- Lecture des libellés --------------------------------------------

    public function test_should_read_team_number_at_end_of_fftt_label(): void
    {
        $this->assertSame(3, AppearanceImporter::teamNumber('US TALENCE 3'));
        $this->assertSame(3, AppearanceImporter::teamNumber('US TALENCE 3 - Phase 1'));
        $this->assertSame(12, AppearanceImporter::teamNumber('TT 33 CLUB 12 - phase 2'));
        $this->assertNull(AppearanceImporter::teamNumber('US TALENCE'));
    }

    public function test_should_build_name_key_without_accents_case_or_extra_spaces(): void
    {
        $this->assertSame('LE GALL EMILE', AppearanceImporter::nameKey("  Le  Gall \t Émile "));
    }

    // --- Rencontre jouée --------------------------------------------------

    public function test_should_record_sheet_players_validate_round_and_fill_composition(): void
    {
        $this->feuilles['42'] = $this->feuille([['LE GALL Emile', 'X Un'], ['MARTIN Anna', 'X Deux'], ['PETIT Léo', 'X Trois']]);

        $rapport = $this->importer([$this->rencontre()]);

        $this->assertSame(3, $rapport['imported']);
        $this->assertSame(['E2 J3 (phase 1)'], $rapport['rounds']);
        $this->assertSame([], $rapport['unmapped'], 'équipe sans poule : ignorée sans bruit');
        $this->assertSame([], $rapport['unmatched']);
        $this->assertSame([
            "deleteForRound('2026-2027', 1, 3, 'E2')",
            "recordForRound('2026-2027', 1, 3, 'E2', 2, 1:1+2:2+3:3, NULL)",
            "markValidated('2026-2027', 1, 3, 'E2', NULL)",
            "clearTeam('2026-2027', 1, 3, 'E2')",
            "setSlot('2026-2027', 1, 3, 'E2', 1, 1)",
            "setSlot('2026-2027', 1, 3, 'E2', 2, 2)",
            "setSlot('2026-2027', 1, 3, 'E2', 3, 3)",
        ], $this->ecritures);
        $this->assertSame('2026-10-05 10:00:00', get_option('monclubtt_ge_last_appearance_import'));
    }

    public function test_should_find_club_side_by_team_name_when_sheet_order_differs(): void
    {
        $this->feuilles['42'] = $this->feuille([['X Un', 'MARTIN Anna']], 'CA BEGLES 1', 'US TALENCE 2');

        $rapport = $this->importer([$this->rencontre()]);

        $this->assertSame(1, $rapport['imported']);
        $this->assertContains("setSlot('2026-2027', 1, 3, 'E2', 1, 2)", $this->ecritures);
    }

    public function test_should_read_sheet_with_single_player_row(): void
    {
        $this->feuilles['42'] = ['resultat' => ['equa' => 'US TALENCE 2', 'equb' => 'CA BEGLES 1'], 'joueur' => ['xja' => 'MARTIN Anna', 'xjb' => 'X Un']];

        $this->assertSame(1, $this->importer([$this->rencontre()])['imported']);
    }

    /** La feuille officielle fait foi : la journée est validée même si un joueur n'est pas reconnu. */
    public function test_should_report_unknown_player_and_import_the_others(): void
    {
        $this->feuilles['42'] = $this->feuille([['INCONNU Paul', 'X Un'], ['MARTIN Anna', 'X Deux']]);

        $rapport = $this->importer([$this->rencontre()]);

        $this->assertSame(['INCONNU Paul (E2 J3 (phase 1))'], $rapport['unmatched']);
        $this->assertSame(1, $rapport['imported']);
        $this->assertContains("recordForRound('2026-2027', 1, 3, 'E2', 2, 2:2, NULL)", $this->ecritures);
        $this->assertContains("markValidated('2026-2027', 1, 3, 'E2', NULL)", $this->ecritures);
    }

    private function place(int $slot, ?int $joueur): TeamComposition
    {
        return new TeamComposition(0, '2026-2027', 1, 3, 'E2', $slot, $joueur);
    }

    /** Le coach a ajouté le joueur non reconnu, avec ou sans revalider : l'import suivant le garde. */
    public function test_should_keep_player_added_by_hand_after_partial_import(): void
    {
        $this->feuilles['42'] = $this->feuille([['INCONNU Paul', 'X Un'], ['MARTIN Anna', 'X Deux']]);
        $this->composition    = [$this->place(1, 3), $this->place(2, 2), $this->place(3, null)];
        $this->validee        = true;

        $this->importer([$this->rencontre()]);

        $this->assertSame([
            "deleteForRound('2026-2027', 1, 3, 'E2')",
            "recordForRound('2026-2027', 1, 3, 'E2', 2, 1:3+2:2, NULL)",
        ], $this->ecritures, 'composition intacte, rencontre du joueur ajouté comptée');
    }

    public function test_should_still_write_partial_sheet_when_nobody_was_added_by_hand(): void
    {
        $this->feuilles['42'] = $this->feuille([['INCONNU Paul', 'X Un'], ['MARTIN Anna', 'X Deux']]);

        $cas = [
            'import partiel précédent'        => [true, [$this->place(2, 2)]],
            'joueur de la feuille absent'     => [true, [$this->place(1, 1), $this->place(2, 3)]],
            'composition prévue avant le match' => [false, [$this->place(1, 3), $this->place(2, 2)]],
        ];
        foreach ($cas as $nom => [$this->validee, $this->composition]) {
            $this->ecritures = [];
            $this->importer([$this->rencontre()]);
            $this->assertContains("clearTeam('2026-2027', 1, 3, 'E2')", $this->ecritures, $nom);
            $this->assertContains("recordForRound('2026-2027', 1, 3, 'E2', 2, 2:2, NULL)", $this->ecritures, $nom);
        }
    }

    public function test_should_let_complete_sheet_replace_manual_entry(): void
    {
        $this->feuilles['42'] = $this->feuille([['MARTIN Anna', 'X Un']]);
        $this->composition    = [$this->place(1, 2), $this->place(2, 3)];
        $this->validee        = true;

        $this->importer([$this->rencontre()]);

        $this->assertContains("recordForRound('2026-2027', 1, 3, 'E2', 2, 1:2, NULL)", $this->ecritures);
    }

    // --- Saison -----------------------------------------------------------

    public function test_should_start_season_on_july_first(): void
    {
        $this->assertSame('2025-2026', Assets::seasonOf('2026-06-30'));
        $this->assertSame('2026-2027', Assets::seasonOf('2026-07-01'));
        $GLOBALS['monclubtt_test_maintenant'] = strtotime('2026-08-15 10:00:00');
        $this->assertSame('2026-2027', Assets::computeSeason());
    }

    /** En été, la FFTT publie encore les poules de la saison passée. */
    public function test_should_not_import_last_season_matches_into_the_new_one(): void
    {
        $GLOBALS['monclubtt_test_maintenant'] = strtotime('2026-07-15 10:00:00');
        $this->feuilles['42'] = $this->feuille([['MARTIN Anna', 'X Un']]);

        $rapport = $this->importer([$this->rencontre(['dateprevue' => '26/04/2026'])]);

        $this->assertSame(0, $rapport['imported']);
        $this->assertSame([], $this->ecritures);
    }

    /** Limite connue : entre deux homonymes, le dernier joueur lu reçoit la rencontre, sans avertissement. */
    public function test_should_give_match_to_last_read_player_among_namesakes(): void
    {
        $this->homonyme = $this->joueur(9, 'anna', 'Martin');
        $this->feuilles['42'] = $this->feuille([['MARTIN Anna', 'X Un']]);

        $rapport = $this->importer([$this->rencontre()]);

        $this->assertSame([], $rapport['unmatched']);
        $this->assertContains("setSlot('2026-2027', 1, 3, 'E2', 1, 9)", $this->ecritures);
    }

    public function test_should_write_nothing_when_no_sheet_player_is_known(): void
    {
        $this->feuilles['42'] = $this->feuille([['INCONNU Paul', 'X Un']]);

        $rapport = $this->importer([$this->rencontre()]);

        $this->assertSame(0, $rapport['imported']);
        $this->assertSame([], $this->ecritures);
    }

    // --- Rencontres ignorées ou signalées --------------------------------

    public function test_should_ignore_matches_of_other_teams_unplayed_or_unreadable(): void
    {
        $rapport = $this->importer([
            $this->rencontre(['lien' => 'renc_id=42&phase=1&equip_id1=11&equip_id2=22']),
            $this->rencontre(['scorea' => [], 'scoreb' => []]),
            $this->rencontre(['libelle' => 'Poule 1']),
            $this->rencontre(['lien' => 'renc_id=42&equip_id1=77&equip_id2=88']),
            'pas un tableau',
        ]);

        $this->assertSame(['imported' => 0, 'rounds' => [], 'exempt' => [], 'empty' => [], 'unmatched' => [], 'unmapped' => []], $rapport);
        $this->assertSame([], $this->ecritures);
    }

    public function test_should_report_exempt_round_only_once_its_date_is_reached(): void
    {
        $rapport = $this->importer([
            $this->rencontre(['equb' => []]),
            $this->rencontre(['equb' => [], 'libelle' => 'Poule 1 - tour n°4', 'dateprevue' => '18/10/2026']),
        ]);

        $this->assertSame(['E2 J3 (phase 1)'], $rapport['exempt']);
        $this->assertSame([], $this->ecritures);
    }

    public function test_should_report_played_match_without_sheet_or_without_club_players(): void
    {
        $this->feuilles['43'] = $this->feuille([['X Un', 'X Deux']], 'AUTRE 1', 'AUTRE 2');

        $rapport = $this->importer([
            $this->rencontre(),
            $this->rencontre(['libelle' => 'Poule 1 - tour n°4', 'lien' => 'renc_id=43&phase=1&equip_1=US+TALENCE+2&equip_id1=77&equip_id2=88']),
        ]);

        $this->assertSame(['E2 J3 (phase 1)', 'E2 J4 (phase 1)'], $rapport['empty']);
        $this->assertSame([], $this->ecritures);
    }

    public function test_should_skip_team_without_matching_code(): void
    {
        $this->feuilles['42'] = $this->feuille([['MARTIN Anna', 'X Un']]);

        $rapport = $this->importer([$this->rencontre()], 'US TALENCE 5 - Phase 1');

        $this->assertSame(['US TALENCE 5 - Phase 1'], $rapport['unmapped']);
        $this->assertSame([], $this->ecritures);
    }

    public function test_should_do_nothing_when_main_plugin_filters_are_missing(): void
    {
        $rapport = (new AppearanceImporter(
            $this->createStub(PlayerRepository::class),
            $this->createStub(MatchAppearanceRepository::class),
            $this->createStub(ValidatedRoundRepository::class),
            $this->createStub(TeamCompositionRepository::class),
        ))->run();

        $this->assertSame(0, $rapport['imported']);
        $this->assertFalse(get_option('monclubtt_ge_last_appearance_import'));
    }
}
