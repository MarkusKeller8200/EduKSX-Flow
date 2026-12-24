import { useForm } from '@inertiajs/react';
import {
    Alert,
    Button,
    Checkbox,
    DatePicker,
    Dialog,
    Field,
    Input,
    MultiSelect,
    NativeSelect,
    Textarea,
} from '@eduksx/ui';
import type { ReactNode } from 'react';

export type Option = { value: string; label: string; hint?: string };
export type Value = string | number | boolean | null | string[];
export type Values = Record<string, Value>;

export type FormField = {
    name: string;
    label: string;
    type?:
        | 'text'
        | 'email'
        | 'textarea'
        | 'number'
        | 'date'
        | 'select'
        | 'multi'
        | 'checkbox';
    options?: Option[];
    hint?: string;
    required?: boolean;
    placeholder?: string;
    /** Feld nur zeigen, wenn die übrigen Angaben passen */
    when?: (values: Values) => boolean;
};

export type FormSpec = {
    title: string;
    description?: ReactNode;
    url: string;
    method?: 'post' | 'put' | 'delete';
    submit: string;
    tone?: 'destructive';
    fields?: FormField[];
    initial?: Values;
    size?: 'sm' | 'md' | 'lg';
    /** Eingaben in das umwandeln, was der Server erwartet; Vorgabe: Felder «gruppe.name» als Unterliste */
    payload?: (values: Values) => Record<string, unknown>;
    /** Vorsatz der Fehlerschlüssel, z. B. «steps.3.» */
    errorPrefix?: string;
};

/**
 * Dialog mit Formular nach Angaben. Er bleibt bei Fehlern offen und schliesst nach dem Speichern. `form` null = zu.
 */
export default function FormDialog({
    form,
    onClose,
}: {
    form: FormSpec | null;
    onClose: () => void;
}) {
    return form ? (
        <OpenDialog key={form.url + form.title} spec={form} onClose={onClose} />
    ) : null;
}

function OpenDialog({
    spec,
    onClose,
}: {
    spec: FormSpec;
    onClose: () => void;
}) {
    const fields = spec.fields ?? [];
    const form = useForm<Values>({
        ...Object.fromEntries(
            fields.map((f) => [
                f.name,
                f.type === 'multi' ? [] : f.type === 'checkbox' ? false : '',
            ]),
        ),
        ...spec.initial,
    });
    const errors = form.errors as Record<string, string | undefined>;
    form.transform((values) => (spec.payload ?? nest)(values));
    const errorOf = (name: string) =>
        errors[(spec.errorPrefix ?? '') + name] ?? errors[name];
    const visible = fields.filter((f) => f.when?.(form.data) ?? true);
    // Fehler ohne sichtbares Feld gehören trotzdem gezeigt
    const other = Object.entries(errors)
        .filter(
            ([key]) =>
                !visible.some(
                    (f) =>
                        key === f.name ||
                        key === (spec.errorPrefix ?? '') + f.name,
                ),
        )
        .map(([, message]) => message);
    const submit = () =>
        form[spec.method ?? 'post'](spec.url, {
            preserveScroll: true,
            onSuccess: onClose,
        });

    return (
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title={spec.title}
            description={spec.description}
            size={spec.size}
            footer={
                <>
                    <Button variant="outline" onClick={onClose}>
                        Abbrechen
                    </Button>
                    <Button
                        type="submit"
                        form="form-dialog"
                        variant={spec.tone ?? 'default'}
                        loading={form.processing}
                    >
                        {spec.submit}
                    </Button>
                </>
            }
        >
            <form
                id="form-dialog"
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    submit();
                }}
            >
                {other.length > 0 ? (
                    <Alert variant="destructive" announce>
                        {[...new Set(other)].join(' ')}
                    </Alert>
                ) : null}
                {visible.map((field) => (
                    <FormControl
                        key={field.name}
                        field={field}
                        value={form.data[field.name]}
                        error={errorOf(field.name)}
                        onChange={(value) => form.setData(field.name, value)}
                    />
                ))}
            </form>
        </Dialog>
    );
}

/** Felder «gruppe.name» als Unterliste senden. */
function nest(values: Values): Record<string, Value | Values> {
    const result: Record<string, Value | Values> = {};
    for (const [name, value] of Object.entries(values)) {
        const [group, ...rest] = name.split('.');
        if (rest.length === 0) {
            result[name] = value;
        } else {
            result[group] = {
                ...(result[group] as Values | undefined),
                [rest.join('.')]: value,
            };
        }
    }

    return result;
}

/** Eingabefeld nach Angaben, auch ausserhalb des Dialogs. */
export function FormControl({
    field,
    value,
    error,
    onChange,
}: {
    field: FormField;
    value: Value | undefined;
    error?: string;
    onChange: (value: Value) => void;
}) {
    if (field.type === 'checkbox') {
        return (
            <Checkbox
                label={field.label}
                hint={field.hint}
                error={error}
                checked={value === true}
                onChange={(e) => onChange(e.target.checked)}
            />
        );
    }
    const text = typeof value === 'object' ? '' : String(value ?? '');

    return (
        <Field
            label={field.label}
            hint={field.hint}
            error={error}
            required={field.required}
        >
            {field.type === 'textarea' ? (
                <Textarea
                    value={text}
                    placeholder={field.placeholder}
                    onChange={(e) => onChange(e.target.value)}
                />
            ) : field.type === 'select' ? (
                <NativeSelect
                    value={text}
                    onChange={(e) => onChange(e.target.value)}
                >
                    <option value="">
                        {field.placeholder ??
                            (field.required ? 'Bitte wählen' : '–')}
                    </option>
                    {field.options?.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </NativeSelect>
            ) : field.type === 'multi' ? (
                <MultiSelect
                    label={field.label}
                    options={field.options ?? []}
                    value={Array.isArray(value) ? value : []}
                    onChange={onChange}
                />
            ) : field.type === 'date' ? (
                <DatePicker
                    value={text === '' ? null : text}
                    onChange={(v) => onChange(v ?? '')}
                />
            ) : (
                <Input
                    type={field.type ?? 'text'}
                    value={text}
                    placeholder={field.placeholder}
                    onChange={(e) => onChange(e.target.value)}
                />
            )}
        </Field>
    );
}

export const REASON: FormField = {
    name: 'reason',
    label: 'Begründung',
    type: 'textarea',
    required: true,
    hint: 'Steht im Journal.',
};

export function functionOptions(
    functions: { code: string; name: string }[],
): Option[] {
    return functions.map((f) => ({
        value: f.code,
        label: `${f.name} (${f.code})`,
    }));
}
