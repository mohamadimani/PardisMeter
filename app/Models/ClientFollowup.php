<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One contact with a client (call, message, meeting). */
class ClientFollowup extends Model
{
    public const CHANNELS = ['call' => 'تماس تلفنی', 'message' => 'پیام', 'meeting' => 'جلسه', 'other' => 'سایر'];
    public const WAITING_ON = ['us' => 'منتظر پاسخ/اقدام ما', 'client' => 'منتظر پاسخ مشتری'];

    protected $fillable = ['client_id', 'contacted_at', 'channel', 'note', 'next_followup_at', 'waiting_on', 'created_by'];
    protected $casts = ['contacted_at' => 'datetime', 'next_followup_at' => 'date'];

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }

    /** The client's current state follows its latest follow-up. */
    protected static function booted(): void
    {
        $sync = fn (self $followup) => Client::syncFollowupState((int) $followup->client_id);
        static::saved($sync);
        static::deleted($sync);
    }
}
