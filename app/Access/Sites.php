<?php

namespace App\Access;

use App\Engine\Directory;
use App\Models\CatalogEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Schulhäuser der angemeldeten Person (KONZEPT-FLOW 3.7). Ohne Zuteilung gilt ein Konto für alle Schulhäuser; ein Ablauf ohne
 * Schulhaus gilt für die ganze Schule und ist für alle zuständigen Funktionen sichtbar.
 */
final class Sites
{
    public function __construct(private readonly Request $request, private readonly Directory $directory) {}

    /** @return list<string>|null Schulhäuser der Person; null = alle */
    public function own(): ?array
    {
        $user = $this->request->user();
        $sites = $user instanceof User ? ($user->sites ?? []) : [];

        return $sites === [] ? null : $sites;
    }

    public function sees(?string $site): bool
    {
        $own = $this->own();

        return $own === null || $site === null || in_array($site, $own, true);
    }

    /**
     * Abfrage auf Abläufe der eigenen Schulhäuser einschränken.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $runs
     * @return TQuery
     */
    public function limit(Builder $runs): Builder
    {
        $own = $this->own();
        if ($own !== null) {
            $runs->where(fn (Builder $q) => $q->whereNull('site_code')->orWhereIn('site_code', $own));
        }

        return $runs;
    }

    /** @return Collection<string, CatalogEntry> Schulhäuser, die die Person einem Ablauf geben kann */
    public function selectable(): Collection
    {
        $own = $this->own();

        return $this->directory->sites()->filter(fn (CatalogEntry $s): bool => $s->is_active && ($own === null || in_array($s->code, $own, true)));
    }

    /** @return array{options: list<array{code: string, name: string}>, required: bool, default: string} Auswahl für die Oberfläche */
    public function choice(): array
    {
        $options = array_values($this->selectable()->map(fn (CatalogEntry $s): array => ['code' => $s->code, 'name' => $s->name])->all());
        $required = $this->own() !== null;

        return ['options' => $options, 'required' => $required, 'default' => $required && count($options) === 1 ? $options[0]['code'] : ''];
    }

    /** Eingabe prüfen: Wer einem Schulhaus zugeteilt ist, startet nur dort und nie für die ganze Schule. */
    public function check(mixed $input): ?string
    {
        $code = is_string($input) ? trim($input) : '';
        $code = $code === '' ? $this->choice()['default'] : $code;
        if ($code === '') {
            return $this->own() === null ? null : throw ValidationException::withMessages(['site' => $this->selectable()->isEmpty() ? 'Ihrem Konto ist kein aktives Schulhaus zugeteilt. Bitte bei der Administration melden.' : 'Bitte das Schulhaus wählen.']);
        }

        return $this->selectable()->has($code) ? $code : throw ValidationException::withMessages(['site' => 'Dieses Schulhaus steht nicht zur Auswahl.']);
    }
}
