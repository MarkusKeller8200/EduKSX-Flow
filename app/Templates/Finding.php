<?php

namespace App\Templates;

/** Befund der Vorlagenprüfung: Fehler sperren die Freigabe, Warnungen nicht. */
final class Finding
{
    public function __construct(public readonly bool $isError, public readonly ?string $step, public readonly string $text) {}

    /** @return array{error: bool, step: string|null, text: string} */
    public function toArray(): array
    {
        return ['error' => $this->isError, 'step' => $this->step, 'text' => $this->text];
    }
}
