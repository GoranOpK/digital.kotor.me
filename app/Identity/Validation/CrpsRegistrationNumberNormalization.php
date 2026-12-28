<?php

namespace App\Identity\Validation;

final class CrpsRegistrationNumberNormalization
{
    private function __construct(
        private readonly bool $empty,
        private readonly ?string $value,
        private readonly ?string $message,
        private readonly ?string $original = null,
    ) {
    }

    public static function empty(): self
    {
        return new self(true, null, null);
    }

    public static function normalized(string $value, string $original): self
    {
        return new self(false, $value, null, $original);
    }

    public static function rejected(string $message): self
    {
        return new self(false, null, $message);
    }

    public function isEmpty(): bool
    {
        return $this->empty;
    }

    public function accepted(): bool
    {
        return $this->value !== null;
    }

    public function value(): ?string
    {
        return $this->value;
    }

    public function message(): ?string
    {
        return $this->message;
    }

    public function original(): ?string
    {
        return $this->original;
    }
}
