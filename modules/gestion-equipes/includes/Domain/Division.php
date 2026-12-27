<?php

declare(strict_types=1);

namespace MonClubTT\GestionEquipes\Domain;

/**
 * Niveau d'une équipe, tel que saisi dans les réglages : saisie libre, qui
 * accepte les libellés ("Pré-Nationale", "Régionale 2") comme les
 * abréviations ("PN", "R2").
 */
final class Division
{
    /** Divisions du championnat régional LNATT (règlement régional, § 2). */
    private const REGIONAL = [
        'pn', 'prenationale', 'prenational',
        'r1', 'regionale1', 'regional1',
        'r2', 'regionale2', 'regional2',
        'r3', 'regionale3', 'regional3',
    ];

    /** "Pré-Nationale" → "prenationale", "R 1" → "r1" : ni accents, ni espaces, ni ponctuation. */
    public static function normalize(string $level): string
    {
        return (string) preg_replace('/[^a-z0-9]+/', '', strtolower(remove_accents($level)));
    }

    /**
     * Le championnat régional exige des équipes complètes : 4 joueurs ayant
     * disputé au moins une partie (règlement régional LNATT, art. 4.6.2).
     * La Pré-Régionale relève des comités, et le niveau national des
     * règlements fédéraux, non vérifiés ici : ni l'une ni l'autre n'est
     * concernée.
     */
    public static function requiresFullTeam(string $level): bool
    {
        return in_array(self::normalize($level), self::REGIONAL, true);
    }
}
