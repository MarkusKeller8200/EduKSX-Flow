import { Alert, Markdown } from '@eduksx/ui';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';

export default function Versions({
    current,
    changelog,
}: {
    current: { version: string; stage: string; build: string | null };
    changelog: string;
}) {
    return (
        <InfoLayout title="Versionen">
            <Alert variant="info">
                Hier läuft Version {current.version}
                {current.stage === 'stabil' ? '' : ` (${current.stage})`}
                {current.build ? `, Stand ${current.build.slice(0, 7)}` : ''}.
            </Alert>
            <InfoSection title="Änderungen">
                <Markdown
                    // Titel der Datei steht schon als Überschrift da
                    source={changelog.replace(/^# .*\n/, '')}
                    headingOffset={2}
                />
            </InfoSection>
        </InfoLayout>
    );
}
