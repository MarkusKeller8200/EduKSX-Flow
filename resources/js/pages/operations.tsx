import { router, usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import AppLayout from '@/layouts/app-layout';
import { plural } from '@/lib/format';
import type { SharedProps } from '@/types/shared';

type Module = {
    id: string;
    name: string;
    purpose: string | null;
    reachable: boolean;
    operations: {
        key: string;
        title: string;
        parameters: string[];
        results: string[];
        response_type: 'immediate' | 'callback';
        uses: number;
    }[];
};

export default function Operations({
    simulation,
    gateway,
    modules,
}: {
    simulation: boolean;
    gateway: string;
    modules: Module[];
}) {
    const { auth } = usePage<SharedProps>().props;
    const canToggle = simulation && auth?.function?.code === 'ICT';

    return (
        <AppLayout
            title="Vorgangsregister"
            description="Vorgänge, die Flow in anderen Modulen aufrufen kann. Jedes Modul meldet seine Vorgänge selbst an und prüft jeden Aufruf mit seinen eigenen Rechten."
        >
            {gateway === 'simulated' ? (
                <Alert variant="info">
                    Die Aufrufe laufen als Simulation. Es geht nichts an andere
                    Module.
                </Alert>
            ) : null}
            {modules.map((m) => (
                <Card key={m.id}>
                    <CardHeader
                        title={
                            <span className="flex flex-wrap items-center gap-2">
                                EduKSX-{m.name}
                                {m.reachable ? null : (
                                    <Badge variant="destructive">
                                        nicht erreichbar
                                    </Badge>
                                )}
                            </span>
                        }
                        description={m.purpose}
                        action={
                            canToggle ? (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        router.post(
                                            `/vorgaenge/${m.id}/erreichbar`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {m.reachable
                                        ? 'Ausfall simulieren'
                                        : 'Ausfall beenden'}
                                </Button>
                            ) : undefined
                        }
                    />
                    <CardContent>
                        {m.operations.length > 0 ? (
                            <Table
                                scrollLabel={`Vorgänge von EduKSX-${m.name}`}
                            >
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Vorgang</TableHead>
                                        <TableHead>Angaben</TableHead>
                                        <TableHead>Ergebnis</TableHead>
                                        <TableHead>Verwendet</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {m.operations.map((o) => (
                                        <TableRow key={o.key}>
                                            <TableCell>
                                                {o.title}
                                                <code className="block text-xs text-muted-foreground">
                                                    {o.key}
                                                </code>
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {o.parameters.join(', ')}
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {o.results.join(', ')}
                                                <span className="block text-xs text-muted-foreground">
                                                    {o.response_type ===
                                                    'callback'
                                                        ? 'Rückmeldung später'
                                                        : 'sofort'}
                                                </span>
                                            </TableCell>
                                            <TableCell>
                                                {o.uses > 0
                                                    ? plural(
                                                          o.uses,
                                                          'Schritt',
                                                          'Schritte',
                                                      )
                                                    : 'nein'}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Noch kein Vorgang angemeldet.
                            </p>
                        )}
                    </CardContent>
                </Card>
            ))}
        </AppLayout>
    );
}
