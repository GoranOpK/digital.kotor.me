<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CulturalFeaturedQueueEntry extends Model
{
    protected $table = 'cultural_featured_queue_entries';

    protected $fillable = [
        'event_entry_id',
        'queued_at',
        'queued_by',
    ];

    protected $casts = [
        'event_entry_id' => 'integer',
        'queued_by' => 'integer',
        'queued_at' => 'datetime',
    ];

    public function eventEntry(): BelongsTo
    {
        return $this->belongsTo(CulturalEventEntry::class, 'event_entry_id');
    }

    public function queuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'queued_by');
    }
}
