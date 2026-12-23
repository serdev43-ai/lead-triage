<?php

namespace App\Models;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\Urgency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'received', 'is_automated' => false, 'classification_attempts' => 0];

    protected function casts(): array
    {
        return [
            'source' => LeadSource::class,
            'status' => LeadStatus::class,
            'type' => LeadType::class,
            'urgency' => Urgency::class,
            'contacts' => 'array',
            'is_automated' => 'boolean',
            'received_at' => 'datetime',
            'classified_at' => 'datetime',
            'taken_at' => 'datetime',
            'snoozed_until' => 'datetime',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(LeadEvent::class)->orderBy('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OutboundMessage::class)->orderBy('id');
    }

    public function record(string $name, string $actor = 'system', array $details = []): void
    {
        $this->events()->create(['name' => $name, 'actor' => $actor, 'details' => $details ?: null]);
    }
}
