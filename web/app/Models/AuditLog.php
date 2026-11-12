<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'event', 'ip_address', 'user_agent', 'context'];

    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'context' => 'array',
        ];
    }
}
