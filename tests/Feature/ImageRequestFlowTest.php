<?php

namespace Tests\Feature;

use App\Models\ImageRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function makeRequest(array $overrides = []): ImageRequest
    {
        return ImageRequest::create(array_merge([
            'customer_id' => 'C-1001',
            'ticket_number' => 'T-5555',
            'status' => ImageRequest::STATUS_PENDING,
            'expires_at' => now()->addDays(7),
            'created_by' => User::factory()->create()->id,
        ], $overrides));
    }

    private function photo(string $name = 'error.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 400, 300);
    }

    // ---- Agent panel ----

    public function test_panel_requires_login(): void
    {
        $this->get('/admin/solicitudes')->assertRedirect('/login');
        $this->get('/admin/solicitudes/crear')->assertRedirect('/login');
        $this->post('/admin/solicitudes', [])->assertRedirect('/login');
    }

    public function test_agent_can_create_a_request_and_gets_a_unique_link(): void
    {
        $agent = User::factory()->create();

        $response = $this->actingAs($agent)->post('/admin/solicitudes', [
            'customer_id' => 'C-77',
            'ticket_number' => '9001',
            'note' => 'Please send the error screen',
            'expires_in_days' => 3,
        ]);

        $req = ImageRequest::firstOrFail();
        $response->assertRedirect(route('admin.requests.show', $req));

        $this->assertSame('C-77', $req->customer_id);
        $this->assertSame('9001', $req->ticket_number);
        $this->assertSame($agent->id, $req->created_by);
        $this->assertSame('pending', $req->status);
        $this->assertTrue($req->expires_at->between(now()->addDays(3)->subMinute(), now()->addDays(3)->addMinute()));
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $req->uuid);

        $this->actingAs($agent)->get(route('admin.requests.show', $req))
            ->assertOk()
            ->assertSee($req->publicUrl());
    }

    public function test_create_requires_customer_id_and_ticket_number(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/solicitudes', ['expires_in_days' => 7])
            ->assertSessionHasErrors(['customer_id', 'ticket_number']);
    }

    public function test_index_can_search_and_filter_by_status(): void
    {
        $this->makeRequest(['ticket_number' => 'AAA-1', 'customer_id' => 'X1']);
        $this->makeRequest(['ticket_number' => 'BBB-2', 'customer_id' => 'X2', 'status' => 'received']);
        $this->makeRequest(['ticket_number' => 'CCC-3', 'customer_id' => 'X3', 'expires_at' => now()->subDay()]);

        $agent = User::factory()->create();

        $this->actingAs($agent)->get('/admin/solicitudes?q=BBB')->assertSee('#BBB-2')->assertDontSee('#AAA-1');
        $this->actingAs($agent)->get('/admin/solicitudes?status=pending')->assertSee('#AAA-1')->assertDontSee('#CCC-3')->assertDontSee('#BBB-2');
        $this->actingAs($agent)->get('/admin/solicitudes?status=expired')->assertSee('#CCC-3')->assertDontSee('#AAA-1');
        $this->actingAs($agent)->get('/admin/solicitudes?status=received')->assertSee('#BBB-2')->assertDontSee('#AAA-1');
    }

    // ---- Customer upload ----

    public function test_customer_page_opens_without_login_in_english_by_default(): void
    {
        $req = $this->makeRequest(['note' => 'Please send a photo']);

        $this->get($req->publicUrl())
            ->assertOk()
            ->assertSee('Upload photos of the issue for documentation')
            ->assertSee('T-5555')
            ->assertSee('Please send a photo');
    }

    public function test_customer_picks_the_language_on_the_page_or_gets_their_browser_language(): void
    {
        $req = $this->makeRequest();

        // Explicit choice through the language switcher.
        $this->get($req->publicUrl().'?lang=hi')->assertOk()->assertSee('दस्तावेज़ीकरण के लिए समस्या की फ़ोटो अपलोड करें');
        $this->get($req->publicUrl().'?lang=es')->assertOk()->assertSee('Sube fotos del problema para la documentación');

        // The explicit choice wins over the browser language.
        $this->withHeader('Accept-Language', 'hi-IN,hi;q=0.9')->get($req->publicUrl().'?lang=es')->assertSee('Sube fotos del problema para la documentación');

        // Without a choice, use the browser language when supported...
        $this->withHeader('Accept-Language', 'hi-IN,hi;q=0.9,en;q=0.8')->get($req->publicUrl())->assertSee('दस्तावेज़ीकरण के लिए समस्या की फ़ोटो अपलोड करें');
        // ...and English otherwise (also for an invalid ?lang).
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->get($req->publicUrl())->assertSee('Upload photos of the issue for documentation');
        $this->get($req->publicUrl().'?lang=xx')->assertOk()->assertSee('Upload photos of the issue for documentation');
    }

    public function test_create_form_only_asks_for_customer_id_ticket_expiry_and_note(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/admin/solicitudes/crear')->assertOk()->getContent();

        foreach (['customer_id', 'ticket_number', 'expires_in_days', 'note'] as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $html);
        }
        foreach (['customer_name', 'customer_phone', 'locale'] as $name) {
            $this->assertStringNotContainsString('name="'.$name.'"', $html);
        }
    }

    public function test_unknown_link_returns_404(): void
    {
        $this->get('/e/'.fake()->uuid())->assertNotFound();
        $this->postJson('/e/'.fake()->uuid(), ['files' => [$this->photo()]])->assertNotFound();
    }

    public function test_customer_can_upload_photos_and_request_becomes_received(): void
    {
        $req = $this->makeRequest();

        $this->postJson($req->publicUrl(), ['files' => [$this->photo('a.jpg')], 'note' => 'Screen shows E-42'])
            ->assertOk()
            ->assertJson(['uploaded' => 1, 'total' => 1]);

        $req->refresh();
        $this->assertSame('received', $req->status);
        $this->assertNotNull($req->received_at);
        $this->assertSame('Screen shows E-42', $req->customer_note);
        $this->assertSame(1, $req->uploads()->count());

        $upload = $req->uploads()->first();
        $this->assertSame('a.jpg', $upload->original_name);
        $this->assertSame('image/jpeg', $upload->mime_type);
        Storage::disk('local')->assertExists($upload->path);

        // A second upload through the same link adds to the first one.
        $this->postJson($req->publicUrl(), ['files' => [$this->photo('b.jpg')]])->assertOk()->assertJson(['total' => 2]);
    }

    public function test_non_image_files_are_rejected_even_with_an_image_extension(): void
    {
        $req = $this->makeRequest();

        // A real temp file (UploadedFile::fake() guesses the type from the name, which would hide
        // the very thing we want to test: that the content is what gets inspected).
        $path = tempnam(sys_get_temp_dir(), 'evil');
        file_put_contents($path, '<?php echo "pwned";');
        $evil = new UploadedFile($path, 'evil.jpg', 'image/jpeg', null, true);
        $this->postJson($req->publicUrl(), ['files' => [$evil]])->assertStatus(422);
        @unlink($path);

        $pdf = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');
        $this->postJson($req->publicUrl(), ['files' => [$pdf]])->assertStatus(422);

        $this->assertSame(0, $req->uploads()->count());
        $this->assertSame('pending', $req->fresh()->status);
    }

    public function test_upload_requires_at_least_one_file(): void
    {
        $this->postJson($this->makeRequest()->publicUrl(), [])->assertStatus(422);
    }

    public function test_upload_limit_is_enforced(): void
    {
        $req = $this->makeRequest();

        for ($i = 0; $i < ImageRequest::MAX_FILES; $i++) {
            $this->postJson($req->publicUrl(), ['files' => [$this->photo("p{$i}.jpg")]])->assertOk();
        }

        $this->postJson($req->publicUrl(), ['files' => [$this->photo('extra.jpg')]])->assertStatus(422);
        $this->assertSame(ImageRequest::MAX_FILES, $req->uploads()->count());
    }

    public function test_expired_link_cannot_be_used(): void
    {
        $req = $this->makeRequest(['expires_at' => now()->subMinute()]);

        $this->get($req->publicUrl())->assertStatus(410);
        $this->postJson($req->publicUrl(), ['files' => [$this->photo()]])->assertStatus(410);
        $this->assertSame(0, $req->uploads()->count());
    }

    public function test_cancelled_link_cannot_be_used_and_can_be_reopened(): void
    {
        $agent = User::factory()->create();
        $req = $this->makeRequest();

        $this->actingAs($agent)->post(route('admin.requests.cancel', $req))->assertRedirect();
        $this->assertSame('cancelled', $req->fresh()->status);

        auth()->logout();
        $this->get($req->publicUrl())->assertStatus(410);
        $this->postJson($req->publicUrl(), ['files' => [$this->photo()]])->assertStatus(410);

        $this->actingAs($agent)->post(route('admin.requests.reopen', $req))->assertRedirect();
        $this->assertSame('pending', $req->fresh()->status);
        auth()->logout();
        $this->get($req->publicUrl())->assertOk();
    }

    // ---- Agent viewing the files ----

    public function test_images_are_private_and_only_visible_to_logged_in_agents(): void
    {
        $req = $this->makeRequest();
        $this->postJson($req->publicUrl(), ['files' => [$this->photo()]])->assertOk();
        $upload = $req->uploads()->first();

        $url = route('admin.uploads.show', [$req, $upload]);

        $this->get($url)->assertRedirect('/login');
        $this->get(route('admin.uploads.zip', $req))->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get($url)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_an_upload_cannot_be_read_through_a_different_request(): void
    {
        $a = $this->makeRequest();
        $b = $this->makeRequest(['ticket_number' => 'OTHER']);
        $this->postJson($a->publicUrl(), ['files' => [$this->photo()]])->assertOk();
        $upload = $a->uploads()->first();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.uploads.show', [$b, $upload]))
            ->assertNotFound();
    }

    public function test_the_share_message_fits_in_a_single_sms(): void
    {
        // Worst case: the production link on the Hostinger subdomain (47 characters + the 36-character uuid).
        config(['app.url' => 'https://jolly-gold-crow-16.hostingersite.com']);
        url()->forceRootUrl('https://jolly-gold-crow-16.hostingersite.com');

        $req = $this->makeRequest();
        $message = $req->shareMessage();

        $this->assertLessThanOrEqual(160, mb_strlen($message), "Message is too long for one SMS: {$message}");
        $this->assertStringEndsWith($req->publicUrl(), $message);
        $this->assertTrue(mb_check_encoding($message, 'ASCII'), 'Non-ASCII characters push an SMS to 70 characters per part.');
    }

    public function test_agent_can_download_zip_and_delete_an_image(): void
    {
        $agent = User::factory()->create();
        $req = $this->makeRequest();
        $this->postJson($req->publicUrl(), ['files' => [$this->photo('one.jpg')]])->assertOk();
        $this->postJson($req->publicUrl(), ['files' => [$this->photo('two.jpg')]])->assertOk();

        $this->actingAs($agent)->get(route('admin.uploads.zip', $req))->assertOk()->assertDownload();

        $upload = $req->uploads()->first();
        $path = $upload->path;
        $this->actingAs($agent)->delete(route('admin.uploads.destroy', [$req, $upload]))->assertRedirect();

        Storage::disk('local')->assertMissing($path);
        $this->assertSame(1, $req->uploads()->count());
    }
}
