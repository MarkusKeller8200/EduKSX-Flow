<?php

namespace Tests\Feature;

use App\Auth\TwoFactor;
use App\Models\User;
use App\Support\BaseData;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Security\SecurityLogReader;
use EduKSX\Core\Tests\Fixtures\SoftAuthenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Passkeys über HTTP mit einem Gerät aus Software (KONZEPT-ANMELDUNG §3a). */
final class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://flow.example']);
        app(BaseData::class)->install();
    }

    public function test_passkey_signs_in_without_password(): void
    {
        [$user, $device] = $this->withPasskey();
        $options = $this->postJson('/anmelden/passkey/optionen')->assertOk()->json();
        $this->assertSame([], $options['allowCredentials'] ?? []);
        $this->postJson('/anmelden/passkey', ['credential' => $device->assert($options)])->assertOk()->assertJson(['next' => '/']);
        $this->assertAuthenticatedAs($user);
        $this->get('/konto')->assertOk();
        $this->assertContains('login.succeeded', array_column(SecurityLogReader::platformPage()['entries'], 'action'));
    }

    public function test_answer_is_valid_only_once_and_only_for_this_address(): void
    {
        [, $device] = $this->withPasskey();
        $options = $this->postJson('/anmelden/passkey/optionen')->json();
        $this->postJson('/anmelden/passkey', ['credential' => $device->assert($options, 'https://flow.example.evil.example')])->assertUnprocessable();
        $this->postJson('/anmelden/passkey', ['credential' => $device->assert($options)])->assertUnprocessable()->assertJsonValidationErrors('passkey');
        $this->assertGuest();
    }

    public function test_locked_account_stays_out(): void
    {
        [$user, $device] = $this->withPasskey();
        $user->forceFill(['disabled_at' => now()])->save();
        $options = $this->postJson('/anmelden/passkey/optionen')->json();
        $this->postJson('/anmelden/passkey', ['credential' => $device->assert($options)])->assertUnprocessable();
        $this->assertGuest();
        $this->signIn();
        $this->post('/admin/sicherheitsprotokoll', ['purpose' => 'incident', 'case' => 'ISV-2027-0042', 'area' => 'platform'])->assertRedirect('/admin/sicherheitsprotokoll?bereich=plattform');
        $this->get('/admin/sicherheitsprotokoll?bereich=plattform')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.0.action', 'login.failed')->where('entries.0.actor', $user->name));
    }

    public function test_passkey_replaces_the_code_only_after_the_password(): void
    {
        [$user, $device] = $this->withPasskey();
        $this->postJson('/anmelden/code/passkey/optionen')->assertConflict();
        $this->withSession([TwoFactor::SESSION_PENDING_ID => $user->id, TwoFactor::SESSION_PENDING_AT => now()->getTimestamp()]);
        $options = $this->postJson('/anmelden/code/passkey/optionen')->assertOk()->json();
        $this->assertCount(1, $options['allowCredentials']);
        $this->postJson('/anmelden/code/passkey', ['credential' => $device->assert($options)])->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_passkey_confirms_a_sensitive_action(): void
    {
        [$user, $device] = $this->withPasskey();
        $this->actingAs($user)->withSession([TwoFactor::SESSION_CONFIRMED => now()->subHour()->getTimestamp()]);
        $this->postJson('/konto/passkeys/optionen')->assertForbidden()->assertJson(['step_up' => '/bestaetigen']);
        $options = $this->postJson('/bestaetigen/passkey/optionen')->assertOk()->json();
        $this->postJson('/bestaetigen/passkey', ['credential' => $device->assert($options)])->assertOk();
        $this->postJson('/konto/passkeys/optionen')->assertOk();
    }

    public function test_own_passkeys_are_renamed_and_removed_by_their_owner_only(): void
    {
        [$user] = $this->withPasskey();
        $id = Passkeys::forOwner($user->id)[0]['id'];
        $this->signIn();
        $this->put("/konto/passkeys/{$id}", ['label' => 'Fremd'])->assertSessionHasErrors('passkey');
        $this->delete("/konto/passkeys/{$id}")->assertSessionHasErrors('passkey');
        $this->actingAs($user);
        $this->put("/konto/passkeys/{$id}", ['label' => 'Laptop Büro'])->assertSessionHasNoErrors();
        $this->assertSame('Laptop Büro', Passkeys::forOwner($user->id)[0]['label']);
        $this->delete("/konto/passkeys/{$id}")->assertSessionHasNoErrors();
        $this->assertSame(0, Passkeys::count($user->id));
    }

    public function test_reset_by_the_administration_removes_the_passkeys(): void
    {
        [$user] = $this->withPasskey();
        $this->signIn();
        $this->post("/admin/konten/{$user->id}/reset")->assertSessionHasNoErrors();
        $this->assertSame(0, Passkeys::count($user->id));
    }

    /** @return array{User, SoftAuthenticator} Konto mit eingerichtetem Passkey, danach abgemeldet */
    private function withPasskey(): array
    {
        $user = $this->signIn('editor');
        $device = new SoftAuthenticator('https://flow.example', 'flow.example');
        $options = $this->postJson('/konto/passkeys/optionen')->assertOk()->json();
        $this->assertSame($user->email, $options['user']['displayName']);
        $this->postJson('/konto/passkeys', ['credential' => $device->register($options), 'label' => 'Telefon'])->assertCreated();
        $this->post('/abmelden');
        $this->assertGuest();

        return [$user, $device];
    }
}
