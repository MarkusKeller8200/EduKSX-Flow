<?php

namespace App\Providers;

use App\Access\ActiveFunction;
use App\Data\Dictionary;
use App\Data\Purposes;
use App\Engine\Directory;
use App\Engine\ManualGateway;
use App\Engine\OperationGateway;
use App\Engine\SimulatedGateway;
use App\Listeners\ReceiveModuleEvent;
use App\Models\User;
use App\Support\FlowSettings;
use App\Templates\TemplateCatalog;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Events\PlatformEventReceived;
use EduKSX\Core\Settings\Settings;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Mailserver nur über die Umgebung (MAIL_*): Zugangsdaten stehen nie in der Datenbank
        config(['eduksx.mail.environment' => true]);
        // je Anfrage bzw. Auftrag frisch, damit geänderte Stammdaten sofort gelten
        $this->app->scoped(Directory::class);
        $this->app->scoped(TemplateCatalog::class);
        $this->app->scoped(ActiveFunction::class);
        $this->app->bind(OperationGateway::class, fn (Application $app): OperationGateway => match ((string) config('flow.gateway')) {
            'manual' => new ManualGateway,
            'simulated' => new SimulatedGateway,
            default => throw new InvalidArgumentException('FLOW_GATEWAY: manual oder simulated.'),
        });
        $this->app->afterResolving(Settings::class, fn (Settings $settings) => FlowSettings::define($settings));
    }

    public function boot(): void
    {
        Event::listen(PlatformEventReceived::class, ReceiveModuleEvent::class);
        Dictionary::register();
        Purposes::register();
        Abilities::registerGates(fn (mixed $user): array => $user instanceof User ? $user->roleNames() : []);
    }
}
