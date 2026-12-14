<?php

namespace Tests\Feature;

use App\Filament\Pages\NotificationSettings;
use App\Models\AccessNotificationPreference;
use App\Models\Activities;
use App\Models\Lote;
use App\Models\Owner;
use App\Models\User;
use App\Services\ActivityOwnerNotificationService;
use App\Services\ApplicationNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ActivityOwnerNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_entry_uses_the_welcome_message_and_respects_the_push_preference(): void
    {
        [$owner, $lot, $user] = $this->context();
        $user->accessNotificationPreferences()->create([
            'access_type' => AccessNotificationPreference::OWNER,
            'push_enabled' => false,
        ]);
        $activity = Activities::create([
            'lote_ids' => $lot->getNombre(),
            'tipo_entrada' => 1,
            'type' => 'Entry',
        ]);
        $activity->peoples()->create(['model' => 'Owner', 'model_id' => $owner->id]);

        $notifications = Mockery::mock(ApplicationNotificationService::class);
        $notifications->shouldReceive('send')->once()->withArgs(function (
            User $recipient,
            string $title,
            string $body,
            array $data,
            ?string $url,
            string $icon,
            bool $push,
        ) use ($user): bool {
            return $recipient->is($user)
                && str_contains($title, '¡Bienvenido, Ana Propietaria!')
                && str_contains($body, 'tu entrada')
                && $data['access_type'] === AccessNotificationPreference::OWNER
                && $url === null
                && $icon === 'heroicon-o-home-modern'
                && $push === false;
        });

        (new ActivityOwnerNotificationService($notifications))->send($activity);
    }

    public function test_access_push_is_enabled_by_default_when_no_preference_was_saved(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->wantsAccessPush(AccessNotificationPreference::TENANT));
    }

    public function test_an_authorized_owner_can_open_the_notification_settings_page(): void
    {
        [, , $user] = $this->context();
        $user->givePermissionTo(Permission::findOrCreate('page_NotificationSettings', 'web'));

        $this->actingAs($user)
            ->get(NotificationSettings::getUrl())
            ->assertOk()
            ->assertSee('Avisos push de entradas y salidas')
            ->assertSee(AccessNotificationPreference::TENANT)
            ->assertSee(AccessNotificationPreference::PROVIDER);
    }

    private function context(): array
    {
        $suffix = uniqid();
        $owner = Owner::create([
            'first_name' => 'Ana',
            'last_name' => 'Propietaria',
            'email' => "owner{$suffix}@test.local",
            'user_id' => '0',
        ]);
        $user = User::factory()->create(['owner_id' => $owner->id, 'name' => 'Ana Propietaria']);
        $owner->update(['user_id' => (string) $user->id]);
        $sector = DB::table('sectors')->insertGetId(['name' => 'A', 'created_at' => now(), 'updated_at' => now()]);
        $type = DB::table('lote_types')->insertGetId(['name' => 'Casa', 'created_at' => now(), 'updated_at' => now()]);
        $status = DB::table('lote_statuses')->insertGetId(['name' => 'Activo', 'color' => 'green', 'created_at' => now(), 'updated_at' => now()]);
        $lot = Lote::create([
            'width' => '10',
            'height' => '20',
            'm2' => '200',
            'sector_id' => $sector,
            'lote_id' => random_int(1000, 9999),
            'lote_type_id' => $type,
            'lote_status_id' => $status,
            'owner_id' => $owner->id,
        ]);

        return [$owner->fresh(), $lot, $user];
    }
}
