<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdVisualTest extends TestCase
{
    use RefreshDatabase;

    /** GIF 1×1 de deux images. */
    private static function animatedGif(): string
    {
        $frame = "\x21\xF9\x04\x00\x0A\x00\x00\x00\x2C\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02\x44\x01\x00";

        return "GIF89a\x01\x00\x01\x00\x80\x00\x00\xFF\x00\x00\x00\x00\xFF"
            ."\x21\xFF\x0BNETSCAPE2.0\x03\x01\x00\x00\x00".$frame.$frame."\x3B";
    }

    private function saveAd(string $visual)
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'actif']);
        $state = $this->actingAs($user)->getJson('/admin/api/state')->assertOk()->json();
        $ad = ['id' => 'gif1', 'slot' => 'pave', 'advertiser' => 'Annonceur', 'url' => 'https://exemple.com', 'visual' => $visual,
            'start' => now()->subDay()->toDateString(), 'end' => now()->addDay()->toDateString(), 'paused' => false];

        return $this->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => ['ads' => $state['revisions']['ads'] ?? null], 'ads' => [$ad]]);
    }

    public function test_animated_gif_is_stored_untouched_and_served_by_url(): void
    {
        $gif = self::animatedGif();
        $file = 'medias/pubs/'.substr(hash('sha256', $gif), 0, 32).'.gif';
        try {
            $url = $this->saveAd('data:image/gif;base64,'.base64_encode($gif))->assertOk()->json('resources.ads.0.visual');
            $this->assertSame(asset('storage/'.$file), $url);
            $this->assertSame($gif, file_get_contents(storage_path('app/public/'.$file)));
            $this->get('/contact')->assertOk()->assertInertia(fn ($page) => $page->where('ads.0.visual', $url));
        } finally {
            @unlink(storage_path('app/public/'.$file));
        }
    }

    public function test_non_image_visual_is_refused(): void
    {
        $this->saveAd('data:image/gif;base64,'.base64_encode('<script>'))->assertStatus(422);
        $this->assertStringNotContainsString('gif1', (string) DB::table('admin_data')->where('key', 'ads')->value('value'));
    }
}
