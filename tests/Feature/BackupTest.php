<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Membership;
use App\Models\User;
use App\Services\DatabaseBackup;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-backup-token-0123456789abcdefghijklmnop';

    protected function setUp(): void
    {
        parent::setUp();

        config(['backup.token' => self::TOKEN]);
        $this->seed(StudioSeeder::class);
        User::factory()->create(['email' => 'kaltrina@example.com']);
        Booking::factory()->count(3)->create();
        Membership::factory()->create();
    }

    public function test_the_backup_downloads_all_studio_data_with_the_right_token(): void
    {
        $response = $this->getJson(route('backup'), ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertOk()
            ->assertJsonPath('format', DatabaseBackup::FORMAT);

        $tables = $response->json('tables');
        $this->assertCount(3, $tables['bookings']);
        $this->assertCount(1, $tables['memberships']);
        $this->assertSame(Client::count(), count($tables['clients']));
        $this->assertSame('kaltrina@example.com', $tables['users'][0]['email']);
        $this->assertNotEmpty($tables['time_slots']);
        $this->assertArrayNotHasKey('sessions', $tables);
        $this->assertArrayNotHasKey('migrations', $tables);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_the_backup_file_is_plain_ascii_so_any_terminal_can_pipe_it(): void
    {
        Client::factory()->create(['first_name' => 'Ëndrita', 'last_name' => 'Çeku']);

        $body = $this->get(route('backup'), ['Authorization' => 'Bearer '.self::TOKEN])->getContent();

        $this->assertTrue(mb_check_encoding($body, 'ASCII'));
        $this->assertStringContainsString('Ëndrita', json_encode(json_decode($body), JSON_UNESCAPED_UNICODE));
    }

    public function test_the_backup_is_hidden_without_the_right_token(): void
    {
        $this->getJson(route('backup'))->assertNotFound();
        $this->getJson(route('backup'), ['Authorization' => 'Bearer wrong'])->assertNotFound();
        $this->getJson(route('backup').'?token='.self::TOKEN)->assertNotFound();
    }

    public function test_the_backup_is_off_when_no_token_is_configured(): void
    {
        config(['backup.token' => '']);
        $this->getJson(route('backup'), ['Authorization' => 'Bearer '])->assertNotFound();

        config(['backup.token' => 'short']);
        $this->getJson(route('backup'), ['Authorization' => 'Bearer short'])->assertNotFound();
    }

    public function test_a_backup_file_can_be_restored_after_data_is_lost(): void
    {
        $file = storage_path('app/test-backup.json');
        $before = app(DatabaseBackup::class)->export();
        file_put_contents($file, json_encode($before));

        // Disaster: data deleted, and something new written afterwards.
        DB::table('bookings')->delete();
        DB::table('memberships')->delete();
        User::factory()->create(['email' => 'intruder@example.com']);

        $this->artisan('backup:restore', ['file' => $file, '--force' => true])
            ->expectsOutputToContain('Backup restored.')
            ->assertSuccessful();

        $this->assertSame(3, Booking::count());
        $this->assertSame(1, Membership::count());
        $this->assertNull(User::firstWhere('email', 'intruder@example.com'));
        $this->assertEquals($before['tables'], app(DatabaseBackup::class)->export()['tables']);

        unlink($file);
    }

    public function test_restore_asks_first_and_does_nothing_when_refused(): void
    {
        $file = storage_path('app/test-backup.json');
        file_put_contents($file, json_encode(app(DatabaseBackup::class)->export()));
        DB::table('bookings')->delete();

        $this->artisan('backup:restore', ['file' => $file])
            ->expectsConfirmation('This REPLACES all current data with the backup. Continue?', 'no')
            ->assertFailed();

        $this->assertSame(0, Booking::count());
        unlink($file);
    }

    public function test_restore_refuses_files_that_are_not_a_backup(): void
    {
        $file = storage_path('app/test-backup.json');
        file_put_contents($file, json_encode(['tables' => ['bookings' => []]]));

        $this->artisan('backup:restore', ['file' => $file, '--force' => true])
            ->expectsOutputToContain('not a Core Pilates backup')
            ->assertFailed();

        $this->assertSame(3, Booking::count());
        unlink($file);
    }
}
