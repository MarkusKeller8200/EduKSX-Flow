<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\FlowSettings;
use App\Support\Organization;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Mail\MailConnections;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SettingsController extends Controller
{
    public function index(Settings $settings): Response
    {
        $groups = [];
        foreach ($this->keys($settings) as $key) {
            $d = $settings->definition($key);
            $groups[$d->group][] = ['key' => $key, 'label' => $d->label, 'type' => $d->type, 'hint' => $d->hint, 'min' => $d->min, 'max' => $d->max, 'options' => $d->options, 'value' => $settings->get($key), 'default' => $d->defaultValue(), 'locked' => $settings->locked($key) !== null];
        }

        return Inertia::render('admin/settings', ['groups' => array_map(fn (string $label, array $items): array => ['label' => $label, 'settings' => $items], array_keys($groups), $groups)]);
    }

    public function update(Request $request, Settings $settings): RedirectResponse
    {
        $input = $request->array('values');
        $values = $errors = [];
        foreach ($this->keys($settings) as $key) {
            if (! array_key_exists($key, $input) || $settings->locked($key) !== null) {
                continue;
            }
            $definition = $settings->definition($key);
            $value = is_scalar($input[$key]) ? $input[$key] : '';
            try {
                $values[$key] = $definition->validate($definition->type === 'text' ? trim((string) $value) : $value);
            } catch (InvalidArgumentException $e) {
                $errors[$key] = $e->getMessage();
            }
        }
        if (($values[FlowSettings::NOTICE_MAIL] ?? false) === true && ! $settings->bool(FlowSettings::NOTICE_MAIL) && ! MailConnections::configured()) {
            $errors[FlowSettings::NOTICE_MAIL] = 'Es ist noch kein Mailserver eingetragen. Das macht der Betrieb (docs/BETRIEB.md).';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $user = (string) $request->user()?->getAuthIdentifier();
        $changed = $settings->set($values, $user);
        if ($changed !== []) {
            SecurityLog::record('settings.updated', Organization::id(), ['keys' => $changed], null, new Actor('user', $user));
        }

        return back()->with('status', $changed === [] ? 'Keine Änderung.' : 'Die Einstellungen sind gespeichert.');
    }

    /**
     * Einstellungen von Flow; die technischen Werte des Core setzt der Betrieb.
     *
     * @return list<string>
     */
    private function keys(Settings $settings): array
    {
        return array_values(array_intersect([...FlowSettings::OPERATOR, FlowSettings::RETENTION, FlowSettings::LOG_RETENTION, FlowSettings::PLANNER_AUTOSTART, FlowSettings::NOTICE_MAIL, FlowSettings::SEARCH_INDEX, ...FlowSettings::LINKS], array_keys($settings->definitions())));
    }
}
