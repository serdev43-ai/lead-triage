<?php

namespace App\Models;

use App\Enums\MessagePurpose;
use App\Enums\MessageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundMessage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['purpose' => MessagePurpose::class, 'status' => MessageStatus::class];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
