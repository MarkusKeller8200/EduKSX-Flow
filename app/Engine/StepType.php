<?php

namespace App\Engine;

/** Aufgabentypen (KONZEPT-FLOW 3.1). Aus dem Typ folgt, welche Ergebnisse ein Schritt für spätere Schritte liefert. */
enum StepType: string
{
    case Task = 'task';
    case Call = 'call';
    case Approval = 'approval';
    case Decision = 'decision';
    case Evidence = 'evidence';
    case Appointment = 'appointment';
    case Form = 'form';
    case Wait = 'wait';
    case Notification = 'notification';
    case Subprocess = 'subprocess';

    public function label(): string
    {
        return match ($this) {
            self::Task => 'Aufgabe',
            self::Call => 'Aufruf an Modul',
            self::Approval => 'Genehmigung',
            self::Decision => 'Entscheidung',
            self::Evidence => 'Nachweis',
            self::Appointment => 'Termin',
            self::Form => 'Formular',
            self::Wait => 'Warten bis Frist',
            self::Notification => 'Benachrichtigung',
            self::Subprocess => 'Unterprozess',
        };
    }

    /** @return list<string> Ergebnisfelder ohne Aufrufe (dort bestimmt sie der Vorgang) und Formulare (dort die Vorlage) */
    public function resultFields(): array
    {
        return match ($this) {
            self::Approval => ['decision', 'reason'],
            self::Decision => ['choice'],
            self::Evidence => ['evidence'],
            self::Appointment => ['date', 'location'],
            self::Subprocess => ['run'],
            default => [],
        };
    }

    /** Erledigt eine Person diesen Schritt (statt Flow selbst)? */
    public function isManual(): bool
    {
        return in_array($this, [self::Task, self::Approval, self::Decision, self::Evidence, self::Appointment, self::Form], true);
    }
}
