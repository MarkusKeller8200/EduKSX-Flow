<?php

namespace App\Access;

use App\Engine\ActingAs;
use App\Engine\Directory;
use App\Models\User;
use Illuminate\Http\Request;

/** Funktion, in der die angemeldete Person gerade handelt. Wer mehrere Funktionen hat, wählt sie in der Kopfzeile. */
final class ActiveFunction
{
    public const SESSION = 'flow.function';

    public function __construct(private readonly Request $request, private readonly Directory $directory) {}

    public function code(): ?string
    {
        $functions = $this->available();
        $chosen = $this->request->hasSession() ? $this->request->session()->get(self::SESSION) : null;

        return is_string($chosen) && in_array($chosen, $functions, true) ? $chosen : ($functions[0] ?? null);
    }

    /** @return list<string> */
    public function available(): array
    {
        $user = $this->request->user();

        return $user instanceof User ? $user->functions : [];
    }

    public function choose(string $code): bool
    {
        if (! in_array($code, $this->available(), true)) {
            return false;
        }
        $this->request->session()->put(self::SESSION, $code);

        return true;
    }

    /** Wer handelt: «Name, Funktion»; in Vertretung mit der vertretenen Funktion. */
    public function actingAs(?string $for = null): ActingAs
    {
        $user = $this->request->user();
        $code = $this->code() ?? '';
        $label = ($user instanceof User ? $user->name : 'Unbekannt').($code !== '' ? ', '.$this->directory->name($code) : '');
        if ($for !== null && $for !== $code) {
            $label .= $this->directory->isExternal($for) ? ' (erfasst für '.$this->directory->name($for).')' : ' (in Vertretung für '.$this->directory->name($for).')';
        }

        return new ActingAs($for ?? $code, $label);
    }
}
