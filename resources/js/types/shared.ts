import type { FooterLink, ModuleLink } from '@eduksx/ui';

export type Rule =
    | 'runs.start'
    | 'templates.edit'
    | 'templates.release'
    | 'steering'
    | 'responsibilities.edit'
    | 'catalogs.edit'
    | 'substitutions.edit'
    | 'calls.confirm'
    | 'triggers.fire'
    | 'logs.read'
    | 'administration.access'
    | 'users.manage'
    | 'settings.write'
    | 'persons.read_sensitive';

export type CodeName = { code: string; name: string };

export type Auth = {
    user: { name: string; role: string };
    can: Record<Rule, boolean>;
    function: CodeName | null;
    functions: CodeName[];
    /** eingerichtete Passkeys des eigenen Kontos */
    passkeys: number;
    notices: number;
};

export type SharedProps = {
    name: string;
    auth: Auth | null;
    today: { date: string; simulated: boolean; can_simulate: boolean };
    flash: { status: string | null };
    footer: {
        version: string;
        stage: string;
        build: string | null;
        versionHref: string;
        helpHref: string;
        privacyHref: string;
        legalHref: string;
        sourceUrl: string;
        imprintHref: string;
        apiHref: string;
        developerHref: string;
        aiHref: string;
        dataLicense: string;
        pagesUrl: string | null;
        sponsorUrl: string | null;
        issuesUrl: string | null;
        links: FooterLink[];
    };
    appearance: { theme: string; themes: string[] };
    organization: string;
    modules: ModuleLink[];
    errors: Record<string, string>;
    [key: string]: unknown;
};
