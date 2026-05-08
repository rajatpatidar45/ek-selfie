<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Background extends Model
{
    use HasFactory, LogsActivity;

    public $fillable = [
        'name',
        'message',
        'fr_name',
        'nl_name',
        'de_name',
        'fr_message',
        'nl_message',
        'de_message',
        'file_path',
        'background_image_url',
        'is_active',
        'camera_type',
        'background_image_public_id',
        'render_in_app',
        'render_in_kiosk',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('background')
            ->logOnly($this->fillable)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => $eventName);
    }
}
