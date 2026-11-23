<?php

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Tulis log langsung untuk pelaku tertentu pada waktu tertentu.
 */
function activityFor(string $type, int $id, string $description, string $at): ActivityLog
{
    $log = new ActivityLog([
        'actor_type' => $type,
        'actor_id' => $id,
        'actor_name' => 'Pelaku',
        'action' => 'update',
        'module' => 'vehicle',
        'description' => $description,
    ]);
    $log->created_at = Carbon::parse($at);
    $log->save();

    return $log;
}

test('a user activity log lists only that user, newest first', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $driver = Driver::factory()->create();

    activityFor('user', $user->id, 'lama', '2026-11-20 08:00:00');
    activityFor('user', $user->id, 'baru', '2026-11-21 08:00:00');
    activityFor('user', $other->id, 'user lain', '2026-11-21 09:00:00');
    // Id driver sama dengan id user tidak ikut: pelaku dibedakan dengan actor_type
    activityFor('driver', $user->id, 'driver dengan id sama', '2026-11-21 10:00:00');
    activityFor('driver', $driver->id, 'driver', '2026-11-21 10:00:00');

    $this->actingAs(superAdmin())
        ->getJson("/users/{$user->id}/activity-logs")
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.description', 'baru')
        ->assertJsonPath('data.0.action', 'update')
        ->assertJsonPath('data.0.module', 'vehicle')
        ->assertJsonPath('data.0.created_at', fn (string $value) => str_starts_with($value, '2026-11-21T08:00:00'))
        ->assertJsonPath('data.1.description', 'lama');
});

test('a driver activity log lists only that driver', function () {
    $driver = Driver::factory()->create();
    activityFor('driver', $driver->id, 'upload foto', '2026-11-21 08:00:00');
    activityFor('user', $driver->id, 'user dengan id sama', '2026-11-21 09:00:00');

    $this->actingAs(superAdmin())
        ->getJson("/drivers/{$driver->id}/activity-logs")
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.description', 'upload foto');
});

test('activity logs are paginated 20 per page', function () {
    $driver = Driver::factory()->create();

    foreach (range(1, 25) as $minute) {
        activityFor('driver', $driver->id, "log {$minute}", '2026-11-21 08:'.str_pad((string) $minute, 2, '0', STR_PAD_LEFT).':00');
    }

    $this->actingAs(superAdmin());

    $this->getJson("/drivers/{$driver->id}/activity-logs")
        ->assertOk()
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 2)
        ->assertJsonPath('total', 25)
        ->assertJsonPath('data.0.description', 'log 25');

    $this->getJson("/drivers/{$driver->id}/activity-logs?page=2")
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('from', 21)
        ->assertJsonPath('to', 25)
        ->assertJsonPath('data.4.description', 'log 1');
});

test('an actor without activity returns an empty list', function () {
    $user = User::factory()->create();

    $this->actingAs(superAdmin())
        ->getJson("/users/{$user->id}/activity-logs")
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('total', 0);
});

test('a guest gets a json 401 instead of a redirect', function () {
    $user = User::factory()->create();

    $this->getJson("/users/{$user->id}/activity-logs")->assertUnauthorized();
});
