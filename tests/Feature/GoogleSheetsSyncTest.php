<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\SheetSyncLog;
use App\Models\SheetSyncSetting;
use App\Services\GoogleSheets\GoogleSheetsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleSheetsSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (MembershipPlan::count() === 0) {
            $this->seed();
        }
    }

    public function test_pull_from_sheet_imports_members_and_skips_blank_rows(): void
    {
        $futureDate = now()->addDays(15)->format('n/j/Y');
        $expiringDate = now()->addDays(3)->format('n/j/Y');
        $expiredDate = now()->subDays(10)->format('n/j/Y');

        $csv = implode("\n", [
            ',,,,,,,',
            ',,,,,,,',
            'NAMA,NO MEMBER,TANGGAL AKTIF,KETERANGAN,MASA AKTIF,NO TELEPHONE ,,NOTE',
            "PAK GATOT,0,{$expiredDate},Expired,-10,,,",
            "IMAM,002,{$expiringDate},Aktif,3,082117574913,,",
            "TONI,008,{$futureDate},Aktif,15,   ,,",
            ',1341,,Expired,-46361,,,',
        ]);

        Http::fake([
            'docs.google.com/*' => Http::response($csv, 200),
        ]);

        $result = app(GoogleSheetsSyncService::class)->pullFromSheet();

        $this->assertSame(3, $result['processed']);
        $this->assertSame(3, $result['created']);
        $this->assertSame(1, $result['skipped']);

        $gatot = Member::where('sheet_member_no', '0')->first();
        $this->assertNotNull($gatot);
        $this->assertSame('PAK GATOT', $gatot->full_name);
        $this->assertSame('0', $gatot->member_code);
        $this->assertSame('expired', $gatot->status);
        $this->assertSame('unpaid', $gatot->payment_status);
        $this->assertSame(4, $gatot->sheet_row);

        $imam = Member::where('sheet_member_no', '002')->first();
        $this->assertNotNull($imam);
        $this->assertSame('expiring', $imam->status);
        $this->assertSame('082117574913', $imam->phone);
        $this->assertSame(5, $imam->sheet_row);

        $toni = Member::where('sheet_member_no', '008')->first();
        $this->assertNotNull($toni);
        $this->assertSame('active', $toni->status);
        $this->assertSame('paid', $toni->payment_status);
        $this->assertSame('', $toni->phone);
        $this->assertSame(6, $toni->sheet_row);

        $this->assertDatabaseMissing('members', ['sheet_member_no' => '1341']);
    }

    public function test_creating_updating_and_deleting_member_pushes_to_sheet_when_configured(): void
    {
        SheetSyncSetting::setValue('driver', 'apps_script');
        SheetSyncSetting::setValue('webhook_url', 'https://script.google.com/macros/s/test/exec');
        SheetSyncSetting::setValue('webhook_secret', 'test-secret');
        SheetSyncSetting::setValue('auto_push', '1');

        Http::fake([
            'script.google.com/*' => Http::sequence()
                ->push(['ok' => true, 'sheet_row' => 1345, 'sheet_member_no' => '1341'], 200)
                ->push(['ok' => true, 'sheet_row' => 1345, 'sheet_member_no' => '1341'], 200)
                ->push(['ok' => true, 'sheet_row' => 1345], 200),
        ]);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code'    => 'PRM-2026-9999',
            'full_name'      => 'Budi Santoso',
            'phone'          => '081234567890',
            'password'       => Hash::make('prime123'),
            'category'       => 'general',
            'plan_id'        => $plan->id,
            'end_date'       => now()->addMonth()->toDateString(),
            'status'         => 'active',
            'payment_status' => 'paid',
        ]);

        $member->refresh();
        $this->assertSame(1345, $member->sheet_row);
        $this->assertSame('1341', $member->sheet_member_no);
        $this->assertNotNull($member->sheet_synced_at);

        $member->update(['full_name' => 'Budi Santoso Updated']);
        $member->delete();

        Http::assertSentCount(3);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://script.google.com/macros/s/test/exec'
                && ($request['action'] ?? null) === 'delete'
                && ($request['sheet_member_no'] ?? null) === '1341';
        });
    }

    public function test_webhook_updates_member_from_sheet_without_push_loop(): void
    {
        SheetSyncSetting::setValue('driver', 'apps_script');
        SheetSyncSetting::setValue('webhook_url', 'https://script.google.com/macros/s/test/exec');
        SheetSyncSetting::setValue('webhook_secret', 'my-secret');
        SheetSyncSetting::setValue('auto_push', '1');

        Http::fake();

        $unauthorized = $this->postJson('/webhooks/google-sheets', [
            'secret' => 'wrong',
            'action' => 'upsert',
        ]);
        $unauthorized->assertStatus(403);

        $endDate = now()->addDays(20)->format('n/j/Y');
        $response = $this->postJson('/webhooks/google-sheets', [
            'secret' => 'my-secret',
            'action' => 'upsert',
            'row' => [
                'row_number'    => 12,
                'full_name'     => 'Siti Aminah',
                'no_member'     => '009',
                'tanggal_aktif' => $endDate,
                'phone'         => '081299990000',
            ],
        ]);

        $response->assertOk()->assertJson(['ok' => true, 'created' => 1]);
        $this->assertDatabaseHas('members', [
            'sheet_member_no' => '009',
            'full_name'       => 'Siti Aminah',
            'sheet_row'       => 12,
            'status'          => 'active',
        ]);

        // Ensure incoming webhook does not echo back to Apps Script
        Http::assertNothingSent();

        // Now test webhook delete
        $deleteResp = $this->postJson('/webhooks/google-sheets', [
            'secret' => 'my-secret',
            'action' => 'delete',
            'row' => [
                'row_number' => 12,
                'no_member'  => '009',
            ],
        ]);

        $deleteResp->assertOk()->assertJson(['ok' => true, 'deleted' => 1]);
        $this->assertDatabaseMissing('members', ['sheet_member_no' => '009']);
        Http::assertNothingSent();
    }

    public function test_two_way_sync_merges_sheet_and_pushes_unsynced_local_members(): void
    {
        SheetSyncSetting::setValue('driver', 'apps_script');
        SheetSyncSetting::setValue('webhook_url', 'https://script.google.com/macros/s/test/exec');
        SheetSyncSetting::setValue('webhook_secret', 'sec');
        SheetSyncSetting::setValue('auto_push', '0');

        $plan = MembershipPlan::first();
        $localOnly = Member::create([
            'member_code'    => 'PF-LOCAL-1',
            'full_name'      => 'Local Member',
            'phone'          => '08111111111',
            'password'       => Hash::make('prime123'),
            'category'       => 'general',
            'plan_id'        => $plan->id,
            'end_date'       => now()->addDays(25)->toDateString(),
            'status'         => 'active',
            'payment_status' => 'paid',
        ]);

        $future = now()->addDays(10)->format('n/j/Y');
        $csv = implode("\n", [
            ',,,,,,,',
            ',,,,,,,',
            'NAMA,NO MEMBER,TANGGAL AKTIF,KETERANGAN,MASA AKTIF,NO TELEPHONE ,,',
            "SHEET MEMBER,500,{$future},Aktif,10,081200001111,,",
        ]);

        Http::fake([
            'docs.google.com/*' => Http::response($csv, 200),
            'script.google.com/*' => Http::response([
                'ok' => true,
                'results' => [
                    [
                        'member_id'       => $localOnly->id,
                        'sheet_row'       => 5,
                        'sheet_member_no' => '501',
                    ],
                ],
            ], 200),
        ]);

        $result = app(GoogleSheetsSyncService::class)->syncTwoWay();

        $this->assertSame(1, $result['pull']['created']);
        $this->assertSame(1, $result['push']['processed']);

        $localOnly->refresh();
        $this->assertSame(5, $localOnly->sheet_row);
        $this->assertSame('501', $localOnly->sheet_member_no);
        $this->assertDatabaseHas('members', ['sheet_member_no' => '500', 'full_name' => 'SHEET MEMBER']);
        $this->assertTrue(SheetSyncLog::where('direction', 'two_way')->where('status', 'success')->exists());
    }

    public function test_admin_can_view_and_trigger_sheets_sync_page(): void
    {
        $admin = Admin::firstOrCreate(
            ['email' => 'admin@primefitness.id'],
            ['name' => 'Admin', 'password' => Hash::make('admin123')]
        );

        $this->actingAs($admin, 'admin')
            ->get(route('admin.sheets.index'))
            ->assertOk()
            ->assertSee('Sinkronisasi Dua Arah Google Sheets');
    }
}
