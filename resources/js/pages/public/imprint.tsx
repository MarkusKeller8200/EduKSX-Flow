import { Alert } from '@eduksx/ui';
import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { PublicProps } from '@/types/public';

export default function Imprint({ operator: o, repository }: PublicProps) {
    return (
        <InfoLayout title="Impressum">
            <InfoSection title="Betrieb und Verantwortung für die Inhalte">
                {o.name ? (
                    <address className="not-italic">
                        {o.name}
                        {[o.address, o.postal]
                            .filter((line) => line !== '')
                            .map((line) => (
                                <span key={line} className="block">
                                    {line}
                                </span>
                            ))}
                        {o.email ? (
                            <span className="block">
                                <TextLink href={`mailto:${o.email}`} external>
                                    {o.email}
                                </TextLink>
                            </span>
                        ) : null}
                        {o.website ? (
                            <span className="block">
                                <TextLink href={o.website} external>
                                    {o.website.replace('https://', '')}
                                </TextLink>
                            </span>
                        ) : null}
                    </address>
                ) : (
                    <Alert variant="warning">
                        Der Betreiber ist noch nicht erfasst (Administration,
                        Einstellungen).
                    </Alert>
                )}
            </InfoSection>
            <InfoSection title="Entwicklung">
                <p>
                    Markus Keller,{' '}
                    <TextLink href="https://markussx.ch/eduksx" external>
                        markussx.ch/eduksx
                    </TextLink>
                    . Quellcode:{' '}
                    <TextLink href={repository} external>
                        GitHub
                    </TextLink>
                    .
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
