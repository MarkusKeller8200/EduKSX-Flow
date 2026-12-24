import { ApiEndpoint } from '@eduksx/ui';
import type { ApiParameter, HttpMethod } from '@eduksx/ui';
import TextLink from '@/components/text-link';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';

type Schema = {
    type?: string | string[];
    $ref?: string;
    properties?: Record<string, Schema>;
    required?: string[];
    description?: string;
    enum?: string[];
};
type Parameter = {
    $ref?: string;
    name: string;
    in: ApiParameter['in'];
    required?: boolean;
    description?: string;
    schema?: Schema;
};
type Operation = {
    operationId: string;
    tags: string[];
    summary: string;
    description?: string;
    parameters?: Parameter[];
    requestBody?: { content: Record<string, { schema: Schema }> };
    'x-eduksx-ability'?: string;
};
type Spec = {
    info: { version: string; description: string };
    tags: { name: string; description: string }[];
    servers: { url: string }[];
    paths: Record<string, Record<string, Operation>>;
    components: Record<string, Record<string, unknown>>;
};

const typeOf = (schema: Schema | undefined): string =>
    schema?.enum?.join(' | ') ??
    (Array.isArray(schema?.type) ? schema.type.join(' | ') : schema?.type) ??
    'object';

export default function ApiPage({ spec }: { spec: Spec }) {
    const resolve = <T extends { $ref?: string }>(value: T): T => {
        const [, , group, name] = value.$ref?.split('/') ?? [];

        return name ? (spec.components[group][name] as T) : value;
    };
    const parametersOf = (operation: Operation): ApiParameter[] => {
        const body = Object.values(operation.requestBody?.content ?? {})[0];
        const schema = body ? resolve(body.schema) : undefined;

        return [
            ...(operation.parameters ?? []).map(resolve).map((p) => ({
                name: p.name,
                in: p.in,
                type: typeOf(p.schema),
                required: p.required,
                description: p.description,
            })),
            ...Object.entries(schema?.properties ?? {}).map(
                ([name, value]) => ({
                    name,
                    in: 'body' as const,
                    type: typeOf(resolve(value)),
                    required: schema?.required?.includes(name),
                    description: value.description,
                }),
            ),
        ];
    };
    const operations = Object.entries(spec.paths).flatMap(([path, methods]) =>
        Object.entries(methods)
            .filter(([method]) => method !== 'parameters')
            .map(([method, operation]) => ({
                path: spec.servers[0].url + path,
                method: method.toUpperCase() as HttpMethod,
                operation,
            })),
    );

    return (
        <InfoLayout title="API" lead={spec.info.description} wide>
            <p>
                Version {spec.info.version},{' '}
                <TextLink href="/openapi/flow-v1.json" external>
                    Beschreibung als OpenAPI-Datei
                </TextLink>
            </p>
            {spec.tags.map((tag) => (
                <InfoSection key={tag.name} title={tag.name}>
                    <p className="text-sm text-muted-foreground">
                        {tag.description}
                    </p>
                    {operations
                        .filter(({ operation }) =>
                            operation.tags.includes(tag.name),
                        )
                        .map(({ path, method, operation }) => (
                            <ApiEndpoint
                                key={operation.operationId}
                                method={method}
                                path={path}
                                summary={operation.summary}
                                description={operation.description}
                                permission={operation['x-eduksx-ability']}
                                parameters={parametersOf(operation)}
                            />
                        ))}
                </InfoSection>
            ))}
        </InfoLayout>
    );
}
