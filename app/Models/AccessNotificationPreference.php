<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessNotificationPreference extends Model
{
    use HasFactory;

    public const OWNER = 'Propietario';

    public const TENANT = 'Inquilino';

    public const WORKER = 'Trabajador';

    public const EXTENDED_VISIT = 'Visita (+24hs)';

    public const TEMPORARY_VISIT = 'Visita Temporal (12hs)';

    public const RECURRENT_VISIT = 'Visita Recurrente';

    public const PROVIDER = 'Proveedor';

    public const TENANT_VISITOR = 'Visitante de Inquilino';

    public const TYPES = [
        self::OWNER,
        self::TENANT,
        self::WORKER,
        self::EXTENDED_VISIT,
        self::TEMPORARY_VISIT,
        self::RECURRENT_VISIT,
        self::PROVIDER,
        self::TENANT_VISITOR,
    ];

    public const OPTIONS = [
        'owner' => self::OWNER,
        'tenant' => self::TENANT,
        'worker' => self::WORKER,
        'extended_visit' => self::EXTENDED_VISIT,
        'temporary_visit' => self::TEMPORARY_VISIT,
        'recurrent_visit' => self::RECURRENT_VISIT,
        'provider' => self::PROVIDER,
        'tenant_visitor' => self::TENANT_VISITOR,
    ];

    protected $fillable = ['user_id', 'access_type', 'push_enabled'];

    protected $casts = [
        'push_enabled' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
