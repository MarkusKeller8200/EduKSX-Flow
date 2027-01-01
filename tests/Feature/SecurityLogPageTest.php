<?php

namespace Tests\Feature;

use App\Support\BaseData;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Das Sicherheitsprotokoll zeigt Einträge nur zu einem Zweck mit Geschäftsnummer (KONZEPT-ROLLEN §8g AI3). */
final class SecurityLogPageTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/admin/sicherheitsprotokoll';

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    private function viewed(): int
    {
        return DB::table(SecurityLog::table())->where('action', 'access.audit.viewed')->count();
    }

    public function test_without_a_purpose_nothing_is_shown(): void
    {
        $this->signIn();
        foreach (['', '?bereich=plattform'] as $query) {
            $this->get(self::PATH.$query)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('purpose', null)->where('entries', []));
        }
        $this->assertSame(0, $this->viewed());
    }

    public function test_purpose_opens_the_log_and_is_recorded(): void
    {
        $user = $this->signIn();
        $this->post(self::PATH, ['purpose' => 'incident', 'case' => ' ISV-2027-0042 '])->assertRedirect(self::PATH);
        $this->get(self::PATH)->assertInertia(fn (AssertableInertia $page) => $page->where('purpose', ['purpose' => 'incident', 'case' => 'ISV-2027-0042']));
        $entry = DB::table(SecurityLog::table())->where('action', 'access.audit.viewed')->sole();
        $this->assertSame($user->id, $entry->actor_id);
        $this->assertSame($user->organization_id, $entry->organization_id);
        $this->assertEquals(['purpose' => 'incident', 'case' => 'ISV-2027-0042', 'area' => 'organization', 'page' => 1], json_decode((string) $entry->details, true));
        $this->get(self::PATH)->assertInertia(fn (AssertableInertia $page) => $page->where('entries.0.action', 'access.audit.viewed')->where('entries.0.actor', $user->name));
    }

    public function test_purpose_ends_after_an_hour_and_with_the_account(): void
    {
        $this->signIn();
        $this->post(self::PATH, ['purpose' => 'supervision', 'case' => 'A-1']);
        $this->signIn();   // andere Person in derselben Sitzung
        $this->get(self::PATH)->assertInertia(fn (AssertableInertia $page) => $page->where('purpose', null));
        $this->post(self::PATH, ['purpose' => 'supervision', 'case' => 'A-1']);
        foreach ([20, 20, 19] as $minutes) {   // in Schritten, damit die Sitzung offen bleibt
            $this->travel($minutes)->minutes();
            $this->get(self::PATH)->assertInertia(fn (AssertableInertia $page) => $page->where('purpose.case', 'A-1'));
        }
        $this->travel(1)->minutes();
        $this->get(self::PATH)->assertInertia(fn (AssertableInertia $page) => $page->where('purpose', null));
    }

    public function test_invalid_input_is_refused_and_not_kept(): void
    {
        $this->signIn();
        foreach ([['leistung', 'ISV-1', 'purpose'], ['incident', 'Muster Petra', 'case'], ['incident', '', 'case']] as [$purpose, $case, $field]) {
            $this->post(self::PATH, ['purpose' => $purpose, 'case' => $case])->assertRedirect(self::PATH)->assertSessionHasErrors($field);
            $this->assertStringNotContainsString('Petra', (string) json_encode(session()->all()));
        }
        $this->get(self::PATH)->assertInertia(fn (AssertableInertia $page) => $page->where('purpose', null));
        $this->signIn('editor');
        $this->postJson(self::PATH, ['purpose' => 'incident', 'case' => 'ISV-1'])->assertForbidden();
    }
}
