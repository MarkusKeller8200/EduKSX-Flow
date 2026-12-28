import { Link, router } from '@inertiajs/react';
import { Button, buttonClasses } from '@eduksx/ui';
import { useState } from 'react';
import FormDialog, { functionOptions, REASON } from '@/components/form-dialog';
import type { FormField, FormSpec } from '@/components/form-dialog';
import { day } from '@/lib/format';
import { startField } from '@/lib/start-field';
import type { FlowFunction, Step } from '@/types/flow';

/** Was die aktive Funktion bei diesem Schritt tun kann. Ob es erlaubt ist, entscheidet der Server (`can`). */
export default function StepActions({
    runId,
    step,
    functions,
    interventions = false,
}: {
    runId: string;
    step: Step;
    functions: FlowFunction[];
    /** auch Eingriffe der Prozessverantwortlichen zeigen */
    interventions?: boolean;
}) {
    const [form, setForm] = useState<FormSpec | null>(null);
    const [busy, setBusy] = useState(false);
    const url = (action: string) =>
        `/ablaeufe/${runId}/schritte/${step.code}/${action}`;
    const post = (action: string) =>
        router.post(
            url(action),
            {},
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );
    const open = (
        action: string,
        title: string,
        submit: string,
        fields: FormField[],
        description?: string,
    ) =>
        setForm({
            title,
            submit,
            fields,
            url: url(action),
            description: description ?? step.title,
        });
    const completion = completionForm(step);
    const { can } = step;

    return (
        <div className="flex flex-wrap gap-2">
            {can.complete ? (
                <Button
                    size="sm"
                    loading={busy}
                    onClick={() =>
                        completion.fields
                            ? open(
                                  'completion',
                                  completion.label,
                                  completion.submit,
                                  completion.fields,
                                  completion.description,
                              )
                            : post('completion')
                    }
                >
                    {completion.label}
                </Button>
            ) : null}
            {can.advance ? (
                <Button
                    size="sm"
                    variant="outline"
                    loading={busy}
                    title={`Läuft sonst automatisch am ${day(step.due_on)}`}
                    onClick={() => post('trigger')}
                >
                    Jetzt auslösen
                </Button>
            ) : null}
            {can.confirm ? (
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() =>
                        setForm(confirmationForm(step, url('confirmation')))
                    }
                >
                    Rückmeldung erfassen
                </Button>
            ) : null}
            {can.retry ? (
                <Button
                    size="sm"
                    variant="outline"
                    loading={busy}
                    onClick={() => post('retry')}
                >
                    Erneut versuchen
                </Button>
            ) : null}
            {step.status === 'running' && step.child_run_id ? (
                <Link
                    href={`/ablaeufe/${step.child_run_id}`}
                    className={buttonClasses({
                        size: 'sm',
                        variant: 'outline',
                    })}
                >
                    Zum Unterprozess
                </Link>
            ) : null}
            {can.delegate ? (
                <Button
                    size="sm"
                    variant="ghost"
                    disabled={can.delegate_blocked}
                    title={
                        can.delegate_blocked
                            ? 'Laut Funktionendiagramm nicht delegierbar'
                            : 'Die Verantwortung bleibt bei Ihnen.'
                    }
                    onClick={() =>
                        open('delegation', 'Aufgabe delegieren', 'Delegieren', [
                            {
                                name: 'to',
                                label: 'An Funktion',
                                type: 'select',
                                required: true,
                                options: functionOptions(functions),
                                hint: 'Die Verantwortung bleibt bei Ihnen.',
                            },
                            REASON,
                        ])
                    }
                >
                    Delegieren
                </Button>
            ) : null}
            {can.revoke_delegation ? (
                <Button
                    size="sm"
                    variant="ghost"
                    loading={busy}
                    onClick={() => post('revoke-delegation')}
                >
                    Delegation zurücknehmen
                </Button>
            ) : null}
            {interventions && can.intervene ? (
                <>
                    <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                            open(
                                'skip',
                                'Schritt überspringen',
                                'Überspringen',
                                [REASON],
                            )
                        }
                    >
                        Überspringen
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                            open(
                                'role',
                                'Zuständigkeit ändern',
                                'Zuständigkeit ändern',
                                [
                                    {
                                        name: 'role',
                                        label: 'Neue zuständige Funktion',
                                        type: 'select',
                                        required: true,
                                        options: functionOptions(functions),
                                    },
                                    REASON,
                                ],
                            )
                        }
                    >
                        Zuständigkeit
                    </Button>
                </>
            ) : null}
            {interventions && can.reopen ? (
                <Button
                    size="sm"
                    variant="ghost"
                    onClick={() =>
                        open(
                            'reopen',
                            'Schritt wieder öffnen',
                            'Wieder öffnen',
                            [REASON],
                        )
                    }
                >
                    Wieder öffnen
                </Button>
            ) : null}
            <FormDialog form={form} onClose={() => setForm(null)} />
        </div>
    );
}

/** Knopf und Angaben je Aufgabentyp (KONZEPT-FLOW 3.1). */
function completionForm(step: Step): {
    label: string;
    submit: string;
    fields?: FormField[];
    description?: string;
} {
    switch (step.type) {
        case 'call':
            return {
                label: `Aufruf an EduKSX-${step.operation?.module ?? '?'}`,
                submit: 'Auslösen',
            };
        case 'approval':
            return {
                label: 'Entscheiden',
                submit: 'Entscheid festhalten',
                description: [
                    step.title,
                    step.needs_four_eyes
                        ? 'Vier-Augen-Prinzip: Eine zweite Funktion bestätigt den Entscheid.'
                        : '',
                ]
                    .filter(Boolean)
                    .join('. '),
                fields: [
                    {
                        name: 'decision',
                        label: 'Entscheid',
                        type: 'select',
                        required: true,
                        options: [
                            { value: 'approved', label: 'Genehmigt' },
                            { value: 'rejected', label: 'Abgelehnt' },
                        ],
                    },
                    {
                        name: 'reason',
                        label: 'Begründung',
                        type: 'textarea',
                        hint: 'Nötig bei einer Ablehnung.',
                    },
                ],
            };
        case 'decision':
            return {
                label: 'Entscheiden',
                submit: 'Entscheidung festhalten',
                fields: [
                    {
                        name: 'choice',
                        label: 'Entscheidung',
                        type: 'select',
                        required: true,
                        options: step.options.map((o) => ({
                            value: o,
                            label: o,
                        })),
                    },
                ],
            };
        case 'evidence':
            return {
                label: 'Nachweis erfassen',
                submit: 'Erfassen',
                fields: [
                    {
                        name: 'evidence',
                        label: 'Ablageort oder Aktenzeichen',
                        required: true,
                        hint: 'Nur der Verweis. Das Dokument selbst gehört in die Geschäftsverwaltung.',
                    },
                ],
            };
        case 'form':
            return {
                label: 'Formular ausfüllen',
                submit: 'Erfassen',
                fields: step.form_fields.map((f) => ({
                    ...startField(f, []),
                    name: `form.${f.key}`,
                })),
            };
        case 'appointment':
            return {
                label: 'Termin festhalten',
                submit: 'Festhalten',
                fields: [
                    {
                        name: 'date',
                        label: 'Datum',
                        type: 'date',
                        required: true,
                    },
                    { name: 'location', label: 'Ort' },
                ],
            };
        default:
            return { label: 'Erledigt', submit: 'Erledigt' };
    }
}

function confirmationForm(step: Step, url: string): FormSpec {
    const results = step.operation?.results ?? [];

    return {
        title: 'Rückmeldung erfassen',
        description: `EduKSX-${step.operation?.module ?? '?'} hat den Vorgang erledigt. Tragen Sie ein, was für spätere Schritte nötig ist.`,
        submit: 'Übernehmen',
        url,
        fields: results.map((name) => ({
            name: `values.${name}`,
            label: name,
        })),
        initial: Object.fromEntries(results.map((n) => [`values.${n}`, ''])),
    };
}
