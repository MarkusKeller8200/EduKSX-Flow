<?php

namespace Tests\Feature;

use App\Mail\NewNotices;
use App\Models\FlowFunction;
use App\Models\Notice;
use App\Support\BaseData;
use App\Support\FlowSettings;
use App\Support\Today;
use EduKSX\Core\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/** Hinweise an Funktionspostfächer: ausgeschaltet als Vorgabe, nie mit Namen (KONZEPT-FLOW 3.3). */
final class NoticeMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
        $this->function('SL')->update(['mailbox' => 'schulleitung@schule.example']);
        $this->notice('SL', 'Eintritt von Lea Muster');
    }

    public function test_nothing_is_sent_until_it_is_switched_on_and_a_server_is_set(): void
    {
        Mail::fake();
        $this->artisan('flow:hinweise-senden')->assertSuccessful();
        $this->server();
        $this->artisan('flow:hinweise-senden')->assertSuccessful();
        config(['mail.default' => 'log']);
        app(Settings::class)->set([FlowSettings::NOTICE_MAIL => true], null);
        $this->artisan('flow:hinweise-senden')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_administration_can_only_switch_it_on_with_a_server(): void
    {
        $this->signIn();
        $input = ['values' => [FlowSettings::NOTICE_MAIL => true]];
        $this->put('/admin/einstellungen', $input)->assertSessionHasErrors(FlowSettings::NOTICE_MAIL);
        $this->server();
        $this->put('/admin/einstellungen', $input)->assertSessionHasNoErrors();
        $this->assertTrue(app(Settings::class)->bool(FlowSettings::NOTICE_MAIL));
    }

    public function test_one_mail_per_function_without_names_and_never_twice(): void
    {
        $this->switchOn();
        $this->notice('SL', 'Austritt von Jonas Beispiel');
        $this->notice('SV', 'Ohne Postfach');
        $this->travel(-8)->days();
        $this->notice('SL', 'Schon lange her');
        $this->travelBack();
        $version = $this->function('SL')->lock_version;

        $this->artisan('flow:hinweise-senden')->assertSuccessful();
        Mail::assertSentCount(1);
        Mail::assertSent(NewNotices::class, function (NewNotices $mail): bool {
            $text = $mail->render();

            return $mail->hasTo('schulleitung@schule.example') && $mail->count === 2 && str_contains($text, '2 neue Mitteilungen') && str_contains($text, url('/aufgaben')) && ! str_contains($text, 'Muster') && ! str_contains($text, 'Beispiel');
        });
        $this->assertSame($version, $this->function('SL')->lock_version);

        $this->artisan('flow:hinweise-senden')->assertSuccessful();
        Mail::assertSentCount(1);
        $this->notice('SL', 'Neu');
        $this->artisan('flow:hinweise-senden')->assertSuccessful();
        Mail::assertSentCount(2);
    }

    public function test_failure_is_logged_without_address_and_tried_again(): void
    {
        $this->switchOn();
        $log = Log::spy();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('schulleitung@schule.example abgelehnt'));
        $this->artisan('flow:hinweise-senden')->assertFailed();
        $log->shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => ! str_contains($message.json_encode($context), '@'));
        $this->assertNull($this->function('SL')->mailed_notice_id);
    }

    public function test_only_functions_with_an_account_get_a_mailbox(): void
    {
        $this->signIn();
        $function = $this->function('SV');
        $input = [...$function->only(['name', 'function_group', 'is_active', 'lock_version']), 'is_external' => false];
        $url = "/einstellungen/funktionen/{$function->id}";
        $this->put($url, [...$input, 'mailbox' => 'keine Adresse'])->assertSessionHasErrors('mailbox');
        $this->put($url, [...$input, 'is_external' => true, 'mailbox' => 'sekretariat@schule.example'])->assertSessionHasErrors('mailbox');
        $this->put($url, [...$input, 'mailbox' => 'sekretariat@schule.example'])->assertSessionHasNoErrors();
        $this->assertSame('sekretariat@schule.example', $this->function('SV')->mailbox);
    }

    private function switchOn(): void
    {
        Mail::fake();
        $this->server();
        app(Settings::class)->set([FlowSettings::NOTICE_MAIL => true], null);
    }

    private function server(): void
    {
        config(['mail.default' => 'smtp', 'mail.from.address' => 'flow@schule.example']);
    }

    private function function(string $code): FlowFunction
    {
        return FlowFunction::query()->where('code', $code)->firstOrFail();
    }

    private function notice(string $function, string $text): void
    {
        Notice::query()->create(['function_code' => $function, 'day' => Today::date(), 'text' => $text]);
    }
}
