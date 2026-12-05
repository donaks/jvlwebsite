<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    public const STATUSES = ['new', 'contacted', 'scheduled', 'installed', 'closed'];

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'plan_id',
        'message',
        'status',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
