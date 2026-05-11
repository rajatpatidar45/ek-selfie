<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Printer extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'printer_name',
        'booth_name',
        'user_id',
        'total_pages',
        'remaining_pages',
        'status',
        'pc_status',
        'heartbeat_updated_at',
        'print_module_active',
        'automation_enabled',
        'reset_flag',
        'alert_emails',
        'alert_4',
        'alert_3',
        'alert_2',
        'alert_1',
    ];

    protected $casts = [
        'heartbeat_updated_at' => 'datetime',
        'print_module_active' => 'boolean',
        'automation_enabled' => 'boolean',
        'reset_flag' => 'boolean',
        'alert_4' => 'datetime',
        'alert_3' => 'datetime',
        'alert_2' => 'datetime',
        'alert_1' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('printer')
            ->logOnly([
                'printer_name',
                'booth_name',
                'user_id',
                'total_pages',
                'remaining_pages',
                'status',
                'pc_status',
                'print_module_active',
                'automation_enabled',
                'reset_flag',
                'alert_emails',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => $eventName);
    }
}
