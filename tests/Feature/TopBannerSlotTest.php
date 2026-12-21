<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TopBannerSlotTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_adds_top_slot_once_without_touching_existing_slots(): void
    {
        $existing = [['id' => 'pave', 'name' => 'Pavé perso', 'w' => 300, 'h' => 250, 'format' => '300 × 250']];
        DB::table('admin_data')->updateOrInsert(['key' => 'slots'], ['value' => json_encode($existing)]);
        $migration = require database_path('migrations/2026_12_21_000001_add_top_banner_ad_slot.php');

        $migration->up();
        $migration->up();

        $slots = json_decode(DB::table('admin_data')->where('key', 'slots')->value('value'), true);
        $this->assertSame('Pavé perso', $slots[0]['name']);
        $this->assertSame(['pave', 'top'], array_column($slots, 'id'));
    }

    public function test_active_top_campaign_is_shared_and_tracked(): void
    {
        $ad = ['id' => 'top1', 'slot' => 'top', 'advertiser' => 'Annonceur', 'url' => 'https://exemple.com',
            'start' => now()->subDay()->toDateString(), 'end' => now()->addDay()->toDateString(), 'paused' => false];
        DB::table('admin_data')->updateOrInsert(['key' => 'ads'], ['value' => json_encode([$ad])]);

        $this->get('/contact')->assertOk()->assertInertia(fn ($page) => $page->where('ads.0.slot', 'top'));
        $this->postJson('/ad-event', ['ad' => 'top1', 'slot' => 'top', 'type' => 'imp'])->assertNoContent();
    }
}
