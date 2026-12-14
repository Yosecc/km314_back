<?php

namespace Tests\Feature;

use App\Models\FcmDevice;
use App\Models\User;
use App\Services\FirebaseCloudMessaging;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PushDeviceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_user_can_register_and_remove_a_push_device(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $token = str_repeat('a', 120);

        $this->postJson('/api/push/devices', [
            'token' => $token,
            'platform' => 'android',
            'device_name' => 'Pixel de prueba',
        ])->assertOk();

        $this->assertDatabaseHas('fcm_devices', [
            'user_id' => $user->id,
            'token' => $token,
            'platform' => 'android',
        ]);

        $this->deleteJson('/api/push/devices', ['token' => $token])
            ->assertOk();

        $this->assertDatabaseMissing('fcm_devices', ['token' => $token]);
    }

    public function test_all_distinct_devices_are_kept_and_receive_the_push(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach ([
            ['token' => str_repeat('a', 120), 'platform' => 'android', 'device_name' => 'Android'],
            ['token' => str_repeat('i', 120), 'platform' => 'ios', 'device_name' => 'iPhone'],
        ] as $index => $device) {
            $this->postJson('/api/push/devices', $device)
                ->assertOk()
                ->assertJsonPath('registered_devices', $index + 1);
        }

        $this->assertSame(2, $user->fcmDevices()->count());

        $messaging = new class extends FirebaseCloudMessaging
        {
            public array $sentDeviceIds = [];

            public function sendToDevice(FcmDevice $device, string $title, string $body, array $data = []): bool
            {
                $this->sentDeviceIds[] = $device->id;

                return true;
            }
        };

        $this->assertSame(2, $messaging->sendToUser($user, 'Prueba', 'Mensaje'));
        $this->assertEqualsCanonicalizing(
            $user->fcmDevices()->pluck('id')->all(),
            $messaging->sentDeviceIds,
        );
    }

    public function test_ios_push_uses_an_alert_apns_payload(): void
    {
        Http::fake(['*' => Http::response(['name' => 'accepted'], 200)]);
        $user = User::factory()->create();
        $device = $user->fcmDevices()->create([
            'token' => str_repeat('i', 120),
            'platform' => 'ios',
            'device_name' => 'iPhone',
        ]);

        $messaging = new class extends FirebaseCloudMessaging
        {
            protected function client(): PendingRequest
            {
                return Http::acceptJson()->withToken('test-token');
            }
        };

        $this->assertTrue($messaging->sendToDevice($device, 'Entrada', 'Alguien ingresó'));

        Http::assertSent(fn ($request): bool => data_get($request->data(), 'message.apns.headers.apns-push-type') === 'alert'
            && data_get($request->data(), 'message.apns.headers.apns-priority') === '10'
            && data_get($request->data(), 'message.apns.payload.aps.sound') === 'default'
        );
    }

    public function test_a_generic_bad_request_does_not_remove_a_registered_device(): void
    {
        Http::fake(['*' => Http::response(['error' => ['status' => 'INVALID_ARGUMENT']], 400)]);
        $user = User::factory()->create();
        $device = $user->fcmDevices()->create([
            'token' => str_repeat('i', 120),
            'platform' => 'ios',
        ]);

        $messaging = new class extends FirebaseCloudMessaging
        {
            protected function client(): PendingRequest
            {
                return Http::acceptJson()->withToken('test-token');
            }
        };

        $this->assertFalse($messaging->sendToDevice($device, 'Prueba', 'Mensaje'));
        $this->assertDatabaseHas('fcm_devices', ['id' => $device->id]);
    }
}
