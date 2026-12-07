<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Yuan\AdminCore\Permissions\Level;

use function Pest\Laravel\actingAs;

// The tabs of one browser follow each other (useSessionSync): signing out in
// one sends the others to the login page, signing in sends login tabs home.

uses(RefreshDatabase::class)->group('browser');

it('reloads a signed-in tab when another tab of the browser signs out', function (): void {
    $this->withVite();
    $user = User::factory()->create();
    $user->assignLevel(Level::superAdmin());
    actingAs($user);

    $page = visit('/admin/dashboard')->assertNoJavaScriptErrors();
    $page->script('window.stillThisPage = true');

    // What the login page of another tab sends.
    $page->script("new BroadcastChannel('admin-session').postMessage('signed-out')");

    $page->wait(1)->assertScript('window.stillThisPage === undefined', true);
});

it('leaves a signed-in tab alone without that message', function (): void {
    $this->withVite();
    $user = User::factory()->create();
    $user->assignLevel(Level::superAdmin());
    actingAs($user);

    $page = visit('/admin/dashboard')->assertNoJavaScriptErrors();
    $page->script('window.stillThisPage = true');

    $page->wait(1)->assertScript('window.stillThisPage === true', true);
});

it('sends a login tab home when another tab of the browser signs in', function (): void {
    $this->withVite();
    $user = User::factory()->create();
    $user->assignLevel(Level::superAdmin());

    $page = visit('/login')->assertNoJavaScriptErrors();
    $page->script('window.stillThisPage = true');

    // Another tab signs in (same cookie), then its first page says so.
    actingAs($user);
    $page->script("new BroadcastChannel('admin-session').postMessage('signed-in')");

    $page->wait(1)->assertScript('window.stillThisPage === undefined', true);
});
