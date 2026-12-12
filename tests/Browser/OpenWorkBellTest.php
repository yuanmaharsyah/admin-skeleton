<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Yuan\AdminCore\Data\OpenWorkData;
use Yuan\AdminCore\Data\OpenWorkItemData;
use Yuan\AdminCore\Permissions\Level;

use function Pest\Laravel\actingAs;

// The header bell: drawn by the core, filled by the project's `open_work` shared prop.

uses(RefreshDatabase::class)->group('browser');

const BELL = 'header button[aria-label^="Perlu ditindak"]';

beforeEach(function (): void {
    $this->withVite();
    $user = User::factory()->create();
    $user->assignLevel(Level::superAdmin());
    actingAs($user);
});

/** Shares `open_work` the way a project does: from its HandleInertiaRequests. */
function shareOpenWork(OpenWorkItemData ...$items): void
{
    $middleware = new class extends HandleInertiaRequests
    {
        public static OpenWorkData $work;

        public function share(Request $request): array
        {
            return [...parent::share($request), 'open_work' => fn (): OpenWorkData => self::$work];
        }
    };
    $middleware::$work = new OpenWorkData(array_values($items));

    app()->instance(HandleInertiaRequests::class, $middleware);
}

it('shows no bell while the project shares no open work', function (): void {
    visit('/admin/customers')
        ->assertPresent('header a[aria-label^="Unduhan"]')
        ->assertMissing(BELL)
        ->assertNoJavaScriptErrors();
});

it('shows the sum of the counts and opens the list, whose rows are links', function (): void {
    shareOpenWork(
        new OpenWorkItemData('2 invoice menunggu persetujuan', 2, '/admin/invoices', 'tertua 3 jam'),
        new OpenWorkItemData('3 pelanggan belum lengkap', 3, '/admin/customers'),
    );

    visit('/admin/customers')
        ->assertSeeIn(BELL, '5')
        ->assertDontSee('2 invoice menunggu persetujuan')
        ->click(BELL)
        ->assertSee('2 invoice menunggu persetujuan')
        ->assertSee('tertua 3 jam')
        ->click('2 invoice menunggu persetujuan')
        ->assertPathIs('/admin/invoices')
        ->assertMissing('[role="dialog"][aria-label="Perlu ditindak"]')
        ->assertNoJavaScriptErrors();
});

it('opens with the keyboard, closes with Escape and follows a row with Enter', function (): void {
    shareOpenWork(new OpenWorkItemData('1 invoice menunggu persetujuan', 1, '/admin/invoices'));

    visit('/admin/customers')
        ->keys(BELL, 'Enter')
        ->assertVisible('[role="dialog"][aria-label="Perlu ditindak"]')
        ->keys('[role="dialog"] a', 'Escape')
        ->assertMissing('[role="dialog"][aria-label="Perlu ditindak"]')
        ->keys(BELL, 'Enter')
        ->keys('[role="dialog"] a', 'Enter')
        ->assertPathIs('/admin/invoices')
        ->assertNoJavaScriptErrors();
});

it('caps the number at 99+', function (int $count, string $shown): void {
    shareOpenWork(new OpenWorkItemData('Banyak invoice menunggu', $count, '/admin/invoices'));

    visit('/admin/customers')->assertScript("document.querySelector('".BELL."').textContent", $shown);
})->with([[99, '99'], [100, '99+']]);

it('shows the bell without a number and the empty text when nothing waits', function (): void {
    shareOpenWork();

    visit('/admin/customers')
        ->assertScript("document.querySelector('".BELL."').textContent", '')
        ->click(BELL)
        ->assertSee('Semua beres. Tidak ada yang menunggu Anda.')
        ->assertNoJavaScriptErrors();
});

it('fits a 375px screen in dark mode', function (): void {
    shareOpenWork(new OpenWorkItemData('12 invoice dari beberapa pelanggan menunggu persetujuan', 12, '/admin/invoices', 'tertua 3 jam'));

    visit('/admin/customers')
        ->inDarkMode()
        ->resize(375, 800)
        ->click(BELL)
        ->assertSee('12 invoice dari beberapa pelanggan menunggu persetujuan')
        ->assertScript("(() => { const box = document.querySelector('[role=\"dialog\"][aria-label=\"Perlu ditindak\"]').getBoundingClientRect(); return box.left >= 0 && box.right <= 375; })()", true)
        ->assertScript('document.documentElement.scrollWidth <= 375', true)
        ->assertNoJavaScriptErrors();
});
