<?php

use App\Http\Controllers\BackupController;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($admin);
    Storage::fake('local');
    config(['backup.backup.name' => 'test-'.Str::uuid()]);
    $this->app->instance(BackupController::class, new class extends BackupController
    {
        protected function getSettingsPath()
        {
            return Storage::disk('local')->path('settings.json');
        }

        protected function fallbackDbBackup()
        {
            return true;
        }
    });
});

test('an administrator can preview and process each built-in template', function () {
    $types = [
        'companies', 'departments', 'locations', 'positions', 'brands', 'categories', 'vendors', 'products',
        'users', 'assets', 'consumables', 'components', 'licenses',
    ];
    $page = $this->get(route('import.index', ['type' => 'brands']))->assertOk()
        ->assertViewHas('selected', 'brands')->assertViewHas('selectedGroup', 'Master Data');
    foreach ($types as $type) {
        $page->assertSee(route('import.template', $type));
        $csv = $this->get(route('import.template', $type))->assertOk()->getContent();
        $preview = $this->post(route('import.preview'), [
            'type' => $type, 'file' => UploadedFile::fake()->createWithContent($type.'.CSV', $csv),
        ])->assertOk()->assertViewHas('canImport', true);
        $this->post(route('import.process'), ['preview_id' => $preview->viewData('previewId')])
            ->assertSessionHas('success')->assertSessionMissing('warning')->assertRedirect(route('import.index', ['type' => $type]));
        $this->assertDatabaseHas($type, []);
    }

    $this->assertDatabaseHas('positions', ['code' => 'SR-DEV']);
    $this->assertDatabaseHas('products', ['name' => 'MacBook Pro 16 M3 Max', 'product_type' => 'Hardware']);
    $this->assertDatabaseHas('assets', ['asset_tag' => 'AST-IT-2026-002', 'license_windows' => 'WIN-11-PRO-KEY']);
    $this->assertDatabaseHas('licenses', ['product_key' => 'MS365-KEY-2026-XYZ', 'seats' => 100]);
    $this->assertDatabaseHas('users', ['email' => 'budi.pratama@diastika.co.id', 'phone' => '081234567890']);
});

test('CSV preview preserves quoted line breaks, hides passwords and distinguishes the sample from the full import', function () {
    $csv = "\xEF\xBB\xBF\"Full Name\";Password;Email Address\n\"First\nPerson\";private-sample;one@example.test\n".
        str_repeat("Test user;private-sample;other@example.test\n", 99)."Last row;private-sample\n";
    $this->post(route('import.preview'), [
        'type' => 'users', 'file' => UploadedFile::fake()->createWithContent('input.txt', $csv),
    ])->assertOk()->assertSee("First\nPerson")->assertDontSee('private-sample')
        ->assertDontSee('Last row')->assertSee('Import 101 Rows')->assertSee('different column count')
        ->assertViewHas('fields', ['name', 'password', 'email'])->assertViewHas('unevenRows', 1);
});

test('empty previews and duplicate field names cannot be confirmed', function () {
    foreach (["Name,Email\n", "Full Name,Name\nOne,Two\n"] as $csv) {
        $this->post(route('import.preview'), [
            'type' => 'users', 'file' => UploadedFile::fake()->createWithContent('input.csv', $csv),
        ])->assertOk()->assertDontSee('Import 1 Row')->assertDontSee('Import 0 Rows');
    }
    $this->post(route('import.preview'), ['type' => 'users', 'file' => UploadedFile::fake()->createWithContent('file.xlsx', 'A,B')])
        ->assertSessionHasErrors('file');
});

test('confirming a stale preview cannot import a different file', function () {
    $previews = [];
    foreach (['One', 'Two'] as $name) {
        $previews[] = $this->post(route('import.preview'), [
            'type' => 'brands', 'file' => UploadedFile::fake()->createWithContent('input.csv', "Brand Name,Notes\n$name,Example\n"),
        ])->assertOk()->viewData('previewId');
    }
    $this->post(route('import.process'), ['preview_id' => $previews[0]])->assertSessionHas('error');
    $this->assertDatabaseMissing('brands', ['name' => 'Two']);
    $this->post(route('import.process'), ['preview_id' => $previews[1]])->assertSessionHas('success');
    $this->assertDatabaseHas('brands', ['name' => 'Two']);
    $this->post(route('import.process'), ['preview_id' => $previews[1]])->assertSessionHas('error');
});

test('preview flags unsupported columns without shifting the remaining fields', function () {
    $response = $this->post(route('import.preview'), [
        'type' => 'brands',
        'file' => UploadedFile::fake()->createWithContent('brands.csv', "Brand Name,Unmapped,Website\nSample,ignored,https://example.com\n"),
    ])->assertOk()->assertSee('These columns will be skipped')->assertSee('Unmapped');
    $this->post(route('import.process'), ['preview_id' => $response->viewData('previewId')])->assertSessionHas('success');
    $this->assertDatabaseHas('brands', ['name' => 'Sample', 'website' => 'https://example.com']);
});

test('unresolved company references do not silently assign imported users to a different company', function () {
    Company::create(['code' => 'ABC', 'name' => 'Another Company']);
    $response = $this->post(route('import.preview'), [
        'type' => 'users',
        'file' => UploadedFile::fake()->createWithContent('users.csv', "Name,Email,Company\nUser,sample@example.test,Missing\n"),
    ])->assertOk();
    $this->post(route('import.process'), ['preview_id' => $response->viewData('previewId')])
        ->assertSessionHas('warning')->assertSessionMissing('success');
    $this->assertDatabaseMissing('users', ['email' => 'sample@example.test']);
});

test('backup history searches, paginates and lists only zip archives', function () {
    $disk = Storage::disk('local');
    $folder = config('backup.backup.name');
    $this->get(route('backups.index'))->assertOk()->assertSee('No backups yet');
    $disk->put("$folder/private.sql", 'test');
    foreach (range(1, 12) as $index) {
        $path = "$folder/archive-$index.zip";
        $disk->put($path, 'test');
        touch($disk->path($path), now()->subMinutes($index)->timestamp);
    }
    $this->get(route('backups.index'))->assertOk()->assertSee('archive-1.zip')->assertDontSee('archive-11.zip')->assertDontSee('private.sql');
    $this->get(route('backups.index', ['page' => 2]))->assertSee('archive-11.zip')->assertDontSee('archive-1.zip');
    $this->get(route('backups.index', ['per_page' => 25]))->assertSee('archive-11.zip')->assertSee('archive-1.zip');
    $this->get(route('backups.index', ['search' => 'ARCHIVE-12']))->assertSee('archive-12.zip')->assertDontSee('archive-1.zip');
    $this->get(route('backups.index', ['search' => 'missing']))->assertSee('No matching results');
});

test('database and full backup preferences are rendered independently after saving', function () {
    $this->post(route('backups.settings'), [
        'db_backup_frequency' => 'weekly', 'db_backup_time' => '03:25',
        'full_backup_enabled' => '1', 'full_backup_frequency' => 'monthly', 'full_backup_time' => '04:30',
    ])->assertSessionHas('success');

    $this->get(route('backups.index'))->assertOk()
        ->assertSeeInOrder(['name="db_backup_frequency"', 'value="weekly" selected', '03:25',
            'name="full_backup_frequency"', 'value="monthly" selected', '04:30'], false)
        ->assertViewHas('settings', fn ($settings) => ! $settings['db_backup_enabled'] && $settings['full_backup_enabled']);
});

test('a database fallback never reports full backup success', function () {
    Artisan::shouldReceive('call')->once()->with('backup:run', ['--disable-notifications' => true])->andReturn(1);
    Artisan::shouldReceive('output')->once()->andReturn('Simulated failure');
    $this->post(route('backups.create'), ['type' => 'full'])
        ->assertSessionHas('warning', fn ($message) => str_contains($message, 'Only the database'))
        ->assertSessionMissing('success');
});
