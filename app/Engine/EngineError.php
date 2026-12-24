<?php

namespace App\Engine;

use RuntimeException;

/** Fachlich nicht erlaubte Aktion; die Meldung geht an die Person. */
final class EngineError extends RuntimeException {}
