<?php

namespace App\Engine;

/** In welcher Funktion eine Person handelt. Journal und Protokoll nennen Funktion und Person. */
final class ActingAs
{
    public function __construct(public readonly string $function, public readonly string $label) {}

    public static function flow(): self
    {
        return new self('', 'Flow');
    }
}
