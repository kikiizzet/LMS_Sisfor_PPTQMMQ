<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaNotificationLog extends Model
{
    protected $table = 'wa_notification_logs';

    protected $fillable = [
        'santri_id',
        'no_wa_tujuan',
        'jenis_pesan',
        'pesan',
        'status',
        'catatan_error',
        'dikirim_pada',
    ];

    protected $casts = [
        'dikirim_pada' => 'datetime',
    ];

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }
}

