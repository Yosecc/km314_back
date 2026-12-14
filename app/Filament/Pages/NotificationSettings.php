<?php

namespace App\Filament\Pages;

use App\Models\AccessNotificationPreference;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class NotificationSettings extends Page implements HasForms
{
    use HasPageShield {
        canAccess as protected canAccessPage;
    }
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Notificaciones';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?string $title = 'Notificaciones de accesos';

    protected static ?string $slug = 'configuracion/notificaciones';

    protected static ?int $navigationSort = 20;

    protected static string $view = 'filament.pages.notification-settings';

    public ?array $data = [];

    public array $registeredDevices = [];

    public static function canAccess(): bool
    {
        return static::canAccessPage() && (bool) auth()->user()?->owner_id;
    }

    public function mount(): void
    {
        $user = auth()->user();
        $preferences = $user
            ->accessNotificationPreferences()
            ->pluck('push_enabled', 'access_type');

        $this->registeredDevices = $user->fcmDevices()
            ->latest('last_seen_at')
            ->get()
            ->map(fn ($device): array => [
                'id' => $device->id,
                'platform' => match ($device->platform) {
                    'ios' => 'iPhone / iOS',
                    'android' => 'Android',
                    'web' => 'Navegador web',
                    default => ucfirst($device->platform),
                },
                'name' => $device->device_name ?: 'Dispositivo sin nombre',
                'last_seen' => $device->last_seen_at?->format('d/m/Y H:i') ?? 'Sin actividad registrada',
            ])
            ->all();

        $this->form->fill([
            'types' => collect(AccessNotificationPreference::OPTIONS)
                ->mapWithKeys(fn (string $type, string $key): array => [$key => (bool) $preferences->get($type, true)])
                ->all(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Avisos push de entradas y salidas')
                    ->description('Elegí qué movimientos querés recibir en tus celulares y navegadores registrados. La campana del sistema no se modifica.')
                    ->schema([
                        Forms\Components\Grid::make(['default' => 1, 'md' => 2])
                            ->schema(collect(AccessNotificationPreference::OPTIONS)
                                ->map(fn (string $type, string $key) => Forms\Components\Toggle::make('types.'.$key)
                                    ->label($type)
                                    ->default(true)
                                    ->inline(false))
                                ->all()),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $user = auth()->user();

        foreach (AccessNotificationPreference::OPTIONS as $key => $type) {
            $user->accessNotificationPreferences()->updateOrCreate(
                ['access_type' => $type],
                ['push_enabled' => (bool) data_get($state, 'types.'.$key, true)],
            );
        }

        Notification::make()
            ->title('Preferencias de notificaciones guardadas')
            ->success()
            ->send();
    }
}
