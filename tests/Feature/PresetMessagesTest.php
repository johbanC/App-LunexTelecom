<?php

namespace Tests\Feature;

use App\Models\ImageRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresetMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function create(array $extra = []): ImageRequest
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.requests.store'), array_merge([
                'customer_id' => 'C-1', 'ticket_number' => 'T-5', 'expires_in_days' => 7,
            ], $extra))
            ->assertRedirect();

        return ImageRequest::latest('id')->firstOrFail();
    }

    public function test_the_form_lists_every_preset_in_spanish(): void
    {
        $page = $this->actingAs(User::factory()->create())->get(route('admin.requests.create'))->assertOk();

        foreach (ImageRequest::PRESETS as $key => $preset) {
            $page->assertSee('value="'.$key.'"', false)->assertSee($preset['label']);
        }
    }

    public function test_presets_are_saved_and_shown_to_the_customer_in_their_language(): void
    {
        $req = $this->create(['presets' => ['error_screen', 'video_problem']]);

        $this->assertSame(['error_screen', 'video_problem'], $req->note_presets);

        $this->get($req->publicUrl().'?lang=en')->assertSee('Please send a photo of the error message on the screen.')
            ->assertSee('Please record a short video showing the problem as it happens.');
        $this->get($req->publicUrl().'?lang=es')->assertSee('Envíanos una foto del mensaje de error que aparece en la pantalla.')
            ->assertDontSee('Please send a photo of the error message');
        $this->get($req->publicUrl().'?lang=hi')->assertSee('कृपया स्क्रीन पर दिख रहे एरर संदेश की फ़ोटो भेजें।')
            ->assertSee('कृपया एक छोटा वीडियो रिकॉर्ड करें जिसमें समस्या होते हुए दिखे।');
    }

    public function test_every_preset_has_a_spanish_and_a_hindi_translation(): void
    {
        foreach (['es', 'hi'] as $locale) {
            $strings = json_decode(file_get_contents(lang_path("{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);

            foreach (ImageRequest::PRESETS as $key => $preset) {
                $this->assertArrayHasKey($preset['text'], $strings, "Missing {$locale} translation for preset {$key}");
                $this->assertNotSame($preset['text'], $strings[$preset['text']]);
            }
        }
    }

    public function test_free_text_is_shown_as_typed_alongside_the_presets(): void
    {
        $req = $this->create(['presets' => ['cables'], 'note' => 'Also try with the machine turned on.']);

        $this->get($req->publicUrl().'?lang=es')
            ->assertSee('Envíanos una foto de los cables y las conexiones del equipo.')
            ->assertSee('Also try with the machine turned on.'); // free text is not translated
    }

    public function test_free_text_alone_still_works_and_no_presets_means_no_box_when_empty(): void
    {
        $req = $this->create(['note' => 'Send the screen please']);
        $this->get($req->publicUrl())->assertSee('Send the screen please')->assertSee('Message from our team');

        $empty = $this->create();
        $this->get($empty->publicUrl())->assertOk()->assertDontSee('Message from our team');
    }

    public function test_unknown_preset_keys_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.requests.store'), [
                'customer_id' => 'C-1', 'ticket_number' => 'T-5', 'expires_in_days' => 7, 'presets' => ['<script>'],
            ])
            ->assertSessionHasErrors('presets.0');

        $this->assertSame(0, ImageRequest::count());
    }

    public function test_the_agent_sees_the_ticked_presets_in_the_detail(): void
    {
        $req = $this->create(['presets' => ['receipt']]);

        $this->get(route('admin.requests.show', $req))->assertOk()->assertSee('Foto del recibo o comprobante de la transacción');
    }
}
