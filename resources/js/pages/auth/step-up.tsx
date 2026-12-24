import CodeForm from '@/components/code-form';
import AuthLayout from '@/layouts/auth-layout';

export default function StepUp() {
    return (
        <AuthLayout title="Aktion bestätigen">
            <p className="text-sm">
                Änderungen in der Administration verlangen einen frischen Code.
                Er gilt danach einige Minuten.
            </p>
            <CodeForm url="/bestaetigen" />
        </AuthLayout>
    );
}
