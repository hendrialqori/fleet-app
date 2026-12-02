<?php

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Notifikasi lonceng langsung di database (tanpa class notifikasi), dengan isi seperti DriverLogCreated.
 */
function bellNotification(User $user, array $data = [], ?string $readAt = null, ?string $createdAt = null): DatabaseNotification
{
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\DriverLogCreated',
        'data' => $data + ['type' => 'driver_log_created', 'title' => 'Log driver baru', 'description' => 'ANGGA mengisi log hari ini.', 'url' => '/driver-logs'],
        'read_at' => $readAt,
        'created_at' => $createdAt ?? now(),
    ]);
}

test('the bell shows the user\'s latest notifications and unread count', function () {
    $user = superAdmin();
    $read = bellNotification($user, readAt: now()->toDateTimeString(), createdAt: now()->subHour()->toDateTimeString());
    $unread = bellNotification($user);
    bellNotification(User::factory()->create());

    $this->actingAs($user)->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unread_count', 1)
            ->has('notifications.items', 2)
            ->where('notifications.items.0', [
                'id' => $unread->id,
                'type' => 'driver_log_created',
                'title' => 'Log driver baru',
                'description' => 'ANGGA mengisi log hari ini.',
                'url' => '/driver-logs',
                'created_at' => $unread->created_at->toIso8601String(),
                'read' => false,
            ])
            ->where('notifications.items.1.id', $read->id)
            ->where('notifications.items.1.read', true));
});

test('the bell lists at most 20 notifications but counts every unread one', function () {
    $user = superAdmin();
    foreach (range(1, 25) as $i) {
        bellNotification($user);
    }

    $this->actingAs($user)->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('notifications.unread_count', 25)->has('notifications.items', 20));
});

test('opening a notification marks it read and goes to its page', function () {
    $user = User::factory()->create();
    $notification = bellNotification($user);

    $this->actingAs($user)->post("/notifications/{$notification->id}/read")->assertRedirect('/driver-logs');

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('a notification without a safe internal url goes back', function (?string $url) {
    $user = User::factory()->create();
    $notification = bellNotification($user, ['url' => $url]);

    $this->actingAs($user)->from('/dashboard')->post("/notifications/{$notification->id}/read")->assertRedirect('/dashboard');
})->with([
    'no url' => [null],
    'external url' => ['https://evil.test/x'],
    'protocol-relative url' => ['//evil.test/x'],
]);

test('a user cannot open someone else\'s notification', function () {
    $notification = bellNotification(User::factory()->create());

    $this->actingAs(User::factory()->create())->post("/notifications/{$notification->id}/read")->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

test('mark all read only touches the user\'s own notifications', function () {
    $user = User::factory()->create();
    bellNotification($user);
    bellNotification($user);
    $others = bellNotification(User::factory()->create());

    $this->actingAs($user)->from('/dashboard')->post('/notifications/read-all')->assertRedirect('/dashboard');

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($others->fresh()->read_at)->toBeNull();
});

test('guests cannot use the bell actions', function () {
    $this->post('/notifications/read-all')->assertRedirect('/sign-in');
});
