<?php

namespace Tests\Feature;

use App\Models\ImageRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function makeRequest(array $extra = []): ImageRequest
    {
        return ImageRequest::create(array_merge([
            'customer_id' => 'C-1', 'ticket_number' => 'T-1', 'status' => 'pending',
            'expires_at' => now()->addDays(7), 'created_by' => User::factory()->create()->id,
        ], $extra));
    }

    public function test_a_new_link_starts_unopened(): void
    {
        $req = $this->makeRequest();

        $this->assertFalse($req->wasOpened());
        $this->assertNull($req->first_opened_at);
        $this->assertSame(0, (int) $req->fresh()->open_count);
    }

    public function test_the_customer_opening_the_page_marks_it_opened(): void
    {
        $req = $this->makeRequest();

        $this->withHeader('User-Agent', self::PHONE)->get($req->publicUrl())->assertOk();

        $req->refresh();
        $this->assertTrue($req->wasOpened());
        $this->assertNotNull($req->first_opened_at);
        $this->assertSame(1, $req->open_count);
    }

    public function test_link_previews_crawlers_and_head_requests_do_not_count(): void
    {
        $req = $this->makeRequest();

        foreach ([
            'WhatsApp/2.23.20.0 A',
            'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Slackbot-LinkExpanding 1.0',
            'curl/8.4.0',
            'Mozilla/5.0 (Macintosh) Applebot/0.1',
            '',
        ] as $agent) {
            $this->withHeader('User-Agent', $agent)->get($req->publicUrl())->assertOk();
        }
        $this->withHeader('User-Agent', self::PHONE)->head($req->publicUrl());

        $this->assertFalse($req->fresh()->wasOpened());
    }

    public function test_an_agent_testing_the_link_while_signed_in_does_not_count(): void
    {
        $req = $this->makeRequest();

        $this->actingAs(User::factory()->create())->withHeader('User-Agent', self::PHONE)->get($req->publicUrl())->assertOk();

        $this->assertFalse($req->fresh()->wasOpened());
    }

    public function test_the_redirect_after_uploading_does_not_count_as_a_new_visit(): void
    {
        $req = $this->makeRequest();
        $this->withHeader('User-Agent', self::PHONE)->get($req->publicUrl());

        $this->travel(2)->hours();
        $this->withHeader('User-Agent', self::PHONE)->get($req->publicUrl().'?sent=1');

        $this->assertSame(1, $req->fresh()->open_count);
    }

    public function test_reloads_within_half_an_hour_are_one_visit_and_later_ones_a_new_visit(): void
    {
        $req = $this->makeRequest();
        $first = now()->startOfSecond();

        $this->travelTo($first);
        $this->withHeader('User-Agent', self::PHONE)->get($req->publicUrl());
        $this->travelTo($first->copy()->addMinutes(10));
        $this->withHeader('User-Agent', self::PHONE)->get($req->publicUrl().'?lang=es');

        $req->refresh();
        $this->assertSame(1, $req->open_count);
        $this->assertTrue($req->first_opened_at->equalTo($first));
        $this->assertTrue($req->last_opened_at->equalTo($first->copy()->addMinutes(10)));

        $this->travelTo($first->copy()->addHours(5));
        $this->withHeader('User-Agent', self::PHONE)->get($req->publicUrl());

        $req->refresh();
        $this->assertSame(2, $req->open_count);
        $this->assertTrue($req->first_opened_at->equalTo($first)); // the first time is never overwritten
    }

    public function test_the_agent_sees_whether_the_link_was_opened(): void
    {
        $agent = User::factory()->create();
        $unopened = $this->makeRequest(['ticket_number' => 'T-100']);
        $opened = $this->makeRequest(['ticket_number' => 'T-200']);
        $this->withHeader('User-Agent', self::PHONE)->get($opened->publicUrl());

        $this->actingAs($agent)->get(route('admin.requests.show', $unopened))->assertSee('aún no ha abierto el enlace');
        $this->actingAs($agent)->get(route('admin.requests.show', $opened))->assertSee('El cliente ya abrió el enlace');

        $list = $this->actingAs($agent)->get(route('admin.requests.index'))->assertOk();
        $list->assertSee('Abierto')->assertSee('Sin abrir');
    }

    public function test_the_unopened_filter_lists_only_active_links_nobody_opened(): void
    {
        $agent = User::factory()->create();
        $this->makeRequest(['ticket_number' => 'SIN-ABRIR']);
        $this->makeRequest(['ticket_number' => 'ABIERTO'])->forceFill(['first_opened_at' => now()])->save();
        $this->makeRequest(['ticket_number' => 'VENCIDO', 'expires_at' => now()->subDay()]);

        $this->actingAs($agent)->get(route('admin.requests.index', ['status' => 'unopened']))
            ->assertSee('SIN-ABRIR')->assertDontSee('ABIERTO')->assertDontSee('VENCIDO');
    }

    public function test_requests_that_already_received_files_count_as_opened(): void
    {
        $req = $this->makeRequest(['status' => 'received', 'received_at' => now()->subDay()]);

        $this->assertTrue($req->wasOpened()); // covers links created before tracking existed
    }
}
