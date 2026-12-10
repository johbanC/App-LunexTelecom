<?php

namespace Tests\Feature;

use App\Models\ImageRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function makeRequest(): ImageRequest
    {
        return ImageRequest::create([
            'customer_id' => 'C-1', 'ticket_number' => 'T-9', 'status' => 'pending',
            'expires_at' => now()->addDays(7), 'created_by' => User::factory()->create()->id,
        ]);
    }

    private function video(string $name = 'clip.mp4', int $kb = 2000, string $mime = 'video/mp4'): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, $mime);
    }

    public function test_customer_can_upload_mp4_and_iphone_mov_videos(): void
    {
        $req = $this->makeRequest();

        $this->postJson($req->publicUrl(), ['files' => [$this->video('clip.mp4')]])->assertOk()->assertJson(['uploaded' => 1, 'total' => 1]);
        $this->postJson($req->publicUrl(), ['files' => [$this->video('IMG_0042.MOV', 3000, 'video/quicktime')]])->assertOk();

        $this->assertSame(['video/mp4', 'video/quicktime'], $req->uploads()->orderBy('id')->pluck('mime_type')->all());
        $this->assertSame('received', $req->fresh()->status);
    }

    public function test_photos_and_videos_can_be_mixed(): void
    {
        $req = $this->makeRequest();

        $this->postJson($req->publicUrl(), ['files' => [UploadedFile::fake()->image('a.jpg'), $this->video()]])
            ->assertOk()->assertJson(['uploaded' => 2]);
    }

    public function test_a_video_over_100_mb_is_rejected(): void
    {
        $req = $this->makeRequest();

        $this->postJson($req->publicUrl(), ['files' => [$this->video('big.mp4', 102401)]])
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, '100 MB'));
        $this->assertSame(0, $req->uploads()->count());

        $this->postJson($req->publicUrl(), ['files' => [$this->video('ok.mp4', 102400)]])->assertOk(); // exactly at the limit
    }

    public function test_a_photo_over_15_mb_is_still_rejected_even_though_videos_may_be_larger(): void
    {
        $req = $this->makeRequest();

        $this->postJson($req->publicUrl(), ['files' => [UploadedFile::fake()->create('huge.jpg', 16000, 'image/jpeg')]])->assertStatus(422);
        $this->assertSame(0, $req->uploads()->count());
    }

    public function test_at_most_three_videos_per_request(): void
    {
        $req = $this->makeRequest();

        foreach (range(1, 3) as $i) {
            $this->postJson($req->publicUrl(), ['files' => [$this->video("v{$i}.mp4")]])->assertOk();
        }

        $this->postJson($req->publicUrl(), ['files' => [$this->video('v4.mp4')]])
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, '3'));
        $this->assertSame(3, $req->uploads()->count());

        // Photos are still welcome after the videos quota is used.
        $this->postJson($req->publicUrl(), ['files' => [UploadedFile::fake()->image('p.jpg')]])->assertOk();
    }

    public function test_a_fake_video_is_rejected_by_content_not_by_extension(): void
    {
        $req = $this->makeRequest();

        $path = tempnam(sys_get_temp_dir(), 'fakevid');
        file_put_contents($path, '<?php echo "pwned";');
        $evil = new UploadedFile($path, 'clip.mp4', 'video/mp4', null, true);

        $this->postJson($req->publicUrl(), ['files' => [$evil]])->assertStatus(422);
        @unlink($path);

        $this->assertSame(0, $req->uploads()->count());
    }

    public function test_other_media_types_are_rejected(): void
    {
        $req = $this->makeRequest();

        $this->postJson($req->publicUrl(), ['files' => [UploadedFile::fake()->create('song.mp3', 100, 'audio/mpeg')]])->assertStatus(422);
        $this->postJson($req->publicUrl(), ['files' => [UploadedFile::fake()->create('app.exe', 100, 'application/x-msdownload')]])->assertStatus(422);
    }

    public function test_upload_page_offers_video_until_the_quota_is_used(): void
    {
        $req = $this->makeRequest();

        $this->get($req->publicUrl())->assertOk()->assertSee('id="input-video"', false)->assertSee('Record a video');
        $this->get($req->publicUrl().'?lang=hi')->assertSee('वीडियो रिकॉर्ड करें');
        $this->get($req->publicUrl().'?lang=es')->assertSee('Grabar un video');

        foreach (range(1, 3) as $i) {
            $this->postJson($req->publicUrl(), ['files' => [$this->video("v{$i}.mp4")]])->assertOk();
        }

        $this->get($req->publicUrl())->assertOk()->assertDontSee('id="input-video"', false);
    }

    public function test_agent_can_play_a_video_with_range_requests_and_it_stays_private(): void
    {
        $req = $this->makeRequest();
        // A minimal but genuine MP4 header (ftyp box) padded to 5000 bytes, written to a real temp file
        // so the server detects the type from the content, exactly as it does in production.
        $path = tempnam(sys_get_temp_dir(), 'mp4');
        file_put_contents($path, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat('x', 4976));
        $file = new UploadedFile($path, 'clip.mp4', 'video/mp4', null, true);

        $this->postJson($req->publicUrl(), ['files' => [$file]])->assertOk();
        @unlink($path);
        $upload = $req->uploads()->first();
        $url = route('admin.uploads.show', [$req, $upload]);

        $this->get($url)->assertRedirect('/login'); // not public

        $this->actingAs(User::factory()->create())
            ->get($url, ['Range' => 'bytes=0-99'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 0-99/5000')
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('admin.requests.show', $req))->assertOk()->assertSee('<video', false)->assertSee('Video ·');
    }
}
