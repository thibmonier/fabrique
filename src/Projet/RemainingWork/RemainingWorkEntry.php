<?php

declare(strict_types=1);

namespace App\Projet\RemainingWork;

/**
 * One remaining-work entry of a lot, as docs/03 stores it: the day it is dated, its author and its
 * days. Built only through {@see self::create()}, which is the validation of the trust boundary
 * (rule 11): a form constraint informs the user, this refuses.
 */
final readonly class RemainingWorkEntry
{
    public const int MAX_LOT_LENGTH = 120;

    /** NUMERIC(8,2) holds 999 999.99; a project does not have a hundred thousand days left. */
    private const float MAX_DAYS = 99999.99;

    private function __construct(
        public string $projectId,
        public string $lot,
        public \DateTimeImmutable $on,
        /** Exact decimal with two places, "42.50": never a float. */
        public string $days,
        /** collaborateurs.id of a project manager, utilisateurs.id of the director. */
        public string $authorId,
    ) {}

    /**
     * @param string $rawDays what the user typed: "42,5", "42.5" and "42" are accepted
     *
     * @throws InvalidRemainingWork
     */
    public static function create(string $projectId, string $rawLot, string $rawDays, \DateTimeImmutable $on, string $authorId): self
    {
        return new self($projectId, self::lot($rawLot), $on, self::parseDays($rawDays), $authorId);
    }

    /**
     * @return string an exact decimal with two places
     *
     * @throws InvalidRemainingWork
     */
    public static function parseDays(string $raw): string
    {
        $text = str_replace(',', '.', trim($raw));
        if ('' === $text) {
            throw new InvalidRemainingWork('Saisissez un nombre de jours, par exemple 42,5.', 'jours');
        }
        if (1 !== preg_match('/^-?\d+([.]\d{1,2})?$/', $text)) {
            throw new InvalidRemainingWork('Le reste à faire doit être un nombre de jours, avec au plus deux décimales, par exemple 42,5.', 'jours');
        }
        $value = (float) $text;
        if ($value < 0) {
            throw new InvalidRemainingWork('Le reste à faire ne peut pas être négatif : saisissez zéro ou plus.', 'jours');
        }
        if ($value > self::MAX_DAYS) {
            throw new InvalidRemainingWork('Ce nombre de jours est trop grand pour un reste à faire.', 'jours');
        }

        return number_format(abs($value), 2, '.', '');
    }

    /**
     * shortcut: a lot is a free name, there is no table of lots; a typo creates a new lot. Give lots a
     * table when the project sheet manages them (docs/06-cible.md).
     *
     * @throws InvalidRemainingWork
     */
    private static function lot(string $raw): string
    {
        $lot = trim($raw);
        if ('' === $lot) {
            throw new InvalidRemainingWork('Indiquez le lot concerné.', 'lot');
        }
        if (mb_strlen($lot) > self::MAX_LOT_LENGTH || 1 === preg_match('/[\x00-\x1F\x7F]/', $lot)) {
            throw new InvalidRemainingWork('Le nom du lot est invalide : 120 caractères au plus, sans caractère de commande.', 'lot');
        }

        return $lot;
    }
}
