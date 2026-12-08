<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WorkflowLog extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'loggable_type',
        'loggable_id',
        'from_status',
        'to_status',
        'actor_id',
        'actor_name',
        'comment',
        'metadata',
        'duration_seconds',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'duration_seconds' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function loggable(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
