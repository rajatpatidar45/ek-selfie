<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Media extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = ['name', 'asset_type', 'camera_type','asset_path', 'capture_second', 'hand_type', 'team_id','asset_mime','asset_ios','overlay_image', 'is_active', 'default_name'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected static $recordEvents = ['deleted'];

    public function players()
    {
        return $this->belongsToMany(Artist::class, 'model_meta', 'model_id', 'value')->withPivot('position')->where(['key' => 'players', 'model_type' => get_class($this)]);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function media_assets(){
        return $this->hasMany(MediaAsset::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('media')
            ->logOnly($this->fillable)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => $eventName);
    }
}
