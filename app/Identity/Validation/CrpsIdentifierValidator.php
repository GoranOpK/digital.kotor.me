<?php

namespace App\Identity\Validation;

final class CrpsIdentifierValidator
{
    public const MARK_ENTREPRENEUR = 1;

    public const MARK_OD = 2;

    public const MARK_KD = 3;

    public const MARK_AD = 4;

    public const MARK_DOO = 5;

    public const MARK_FOREIGN_BRANCH = 6;

    public const MARK_NGO = 7;

    public const MARK_INSTITUTION = 8;

    public const MARK_COOPERATIVE = 9;

    public const MARK_OTHER_BUSINESS = 10;

    public const MARK_INVESTMENT_FUND = 11;

    public const MARK_BANKRUPTCY_ESTATE = 12;

    public const MARK_EEIG = 13;

    public const MESSAGE_INACTIVE_MARK = 'CRPS identifikaciona oznaka 13 nije aktivna.';

    public const MESSAGE_INVALID = 'CRPS registracioni broj nije ispravan.';

    /**
     * @return array{mark: int, serial: int}|null
     */
    public function components(mixed $value): ?array
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $crps = (string) $value;
        if (preg_match('/^[0-9]{8}$/', $crps) === 1) {
            return [
                'mark' => (int) $crps[0],
                'serial' => (int) substr($crps, 1, 7),
            ];
        }

        if (preg_match('/^[0-9]{9}$/', $crps) !== 1) {
            return null;
        }

        $mark = (int) substr($crps, 0, 2);
        if ($mark < self::MARK_OTHER_BUSINESS || $mark > self::MARK_EEIG) {
            return null;
        }

        return [
            'mark' => $mark,
            'serial' => (int) substr($crps, 2, 7),
        ];
    }

    public function isValid(mixed $value, ?int $expectedMark = null): bool
    {
        $parsed = $this->components($value);
        if ($parsed === null || $parsed['mark'] < self::MARK_ENTREPRENEUR || $parsed['mark'] > self::MARK_BANKRUPTCY_ESTATE) {
            return false;
        }

        if ($expectedMark !== null && $parsed['mark'] !== $expectedMark) {
            return false;
        }

        return $parsed['serial'] >= 1 && $parsed['serial'] <= 9999999;
    }

    public function isInactiveMark(mixed $value): bool
    {
        $parsed = $this->components($value);

        return $parsed !== null
            && $parsed['mark'] === self::MARK_EEIG
            && $parsed['serial'] >= 1
            && $parsed['serial'] <= 9999999;
    }

    public function diagnosticMessage(mixed $value, ?int $expectedMark, string $mismatchMessage): ?string
    {
        if ($this->isInactiveMark($value)) {
            return self::MESSAGE_INACTIVE_MARK;
        }

        if ($this->isValid($value, $expectedMark)) {
            return null;
        }

        if ($expectedMark !== null && $this->isValid($value)) {
            return $mismatchMessage;
        }

        return self::MESSAGE_INVALID;
    }
}
