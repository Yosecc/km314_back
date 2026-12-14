<?php

namespace App\Services;

use App\Models\AccessNotificationPreference;
use App\Models\Activities;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ActivityOwnerNotificationService
{
    public function __construct(
        protected ApplicationNotificationService $notifications,
    ) {
    }

    public function send(Activities $activity): void
    {
        $lotNames = $this->lotNames($activity->lote_ids);

        if ($lotNames->isEmpty()) {
            return;
        }

        $lotsByUser = Lote::query()
            ->with(['sector', 'owner.user.accessNotificationPreferences'])
            ->whereNotNull('owner_id')
            ->get()
            ->filter(fn (Lote $lot): bool => $lotNames->contains($lot->getNombre()))
            ->filter(fn (Lote $lot): bool => $lot->owner?->user instanceof User)
            ->groupBy(fn (Lote $lot): int => $lot->owner->user->id);

        $personNames = $this->personNames($activity);
        $accessType = $this->accessType($activity);
        $movement = $activity->type === 'Exit' ? 'salida' : 'entrada';
        $preposition = $activity->type === 'Exit' ? 'del' : 'al';

        $lotsByUser->each(function (Collection $lots) use ($activity, $personNames, $accessType, $movement, $preposition): void {
            /** @var User $recipient */
            $recipient = $lots->first()->owner->user;
            $recipientLotNames = $lots->map(fn (Lote $lot): string => $lot->getNombre())->unique()->values();
            $lotLabel = $recipientLotNames->join(', ');
            $peopleLabel = $personNames->isNotEmpty()
                ? ' de '.$personNames->join(', ')
                : '';

            [$title, $body] = $accessType === AccessNotificationPreference::OWNER
                ? $this->ownerMessage($activity, $recipient, $personNames, $lotLabel)
                : [
                    ucfirst($movement).' de '.($accessType ?? 'persona').' en tu lote',
                    "Se registró la {$movement}{$peopleLabel} {$preposition} lote {$lotLabel}.",
                ];

            $this->notifications->send(
                $recipient,
                $title,
                $body,
                [
                    'type' => 'access_activity',
                    'activity_id' => $activity->id,
                    'movement' => $activity->type,
                    'lots' => $lotLabel,
                    'access_type' => $accessType,
                ],
                icon: 'heroicon-o-home-modern',
                push: $accessType === null || $recipient->wantsAccessPush($accessType),
            );
        });
    }

    protected function accessType(Activities $activity): ?string
    {
        if ($activity->proveedor_id) {
            return AccessNotificationPreference::PROVIDER;
        }

        if ((int) $activity->tipo_entrada === 1
            && $activity->peoples()->where('model', 'Owner')->exists()) {
            return AccessNotificationPreference::OWNER;
        }

        if ((int) $activity->tipo_entrada === 2
            || $activity->peoples()->where('type', 'Employee')->exists()) {
            return AccessNotificationPreference::WORKER;
        }

        $incomeTypes = collect($activity->formControl?->income_type)
            ->merge($activity->formControls()->get()->flatMap(fn ($form) => collect($form->income_type)))
            ->filter()
            ->values();

        $normalisedIncomeTypes = $incomeTypes
            ->map(fn ($type): string => Str::lower(Str::ascii(trim((string) $type))));

        if ($normalisedIncomeTypes->contains('visita temporal (24hs)')) {
            return AccessNotificationPreference::TEMPORARY_VISIT;
        }

        return collect(AccessNotificationPreference::TYPES)
            ->reject(fn (string $type): bool => $type === AccessNotificationPreference::OWNER)
            ->first(fn (string $type): bool => $normalisedIncomeTypes->contains(
                Str::lower(Str::ascii($type)),
            ));
    }

    /** @param Collection<int, string> $personNames */
    protected function ownerMessage(Activities $activity, User $recipient, Collection $personNames, string $lotLabel): array
    {
        $name = $personNames->first() ?: $recipient->name;

        if ($activity->type === 'Exit') {
            return [
                '¡Hasta pronto, '.$name.'!',
                'Se registró tu salida del lote '.$lotLabel.'. Volvé pronto.',
            ];
        }

        return [
            '¡Bienvenido, '.$name.'!',
            'Se registró tu entrada al lote '.$lotLabel.'.',
        ];
    }

    /** @return Collection<int, string> */
    protected function lotNames(mixed $value): Collection
    {
        $values = is_array($value) ? $value : [$value];

        return collect($values)
            ->flatMap(fn ($item): array => preg_split('/\s*(?:,|\s+-\s+)\s*/', trim((string) $item)) ?: [])
            ->filter()
            ->unique()
            ->values();
    }

    /** @return Collection<int, string> */
    protected function personNames(Activities $activity): Collection
    {
        return $activity->peoples()
            ->get()
            ->map(function ($movement): ?string {
                $person = $movement->getPeople();

                if (! $person) {
                    return null;
                }

                return trim((string) ($person->first_name ?? $person->nombre ?? '').' '.(string) ($person->last_name ?? $person->apellido ?? ''));
            })
            ->filter()
            ->unique()
            ->values();
    }
}
