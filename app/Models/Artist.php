<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Artist extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        "name",'thumbnail','background_thumbnail','is_active','tshirt_thumbnail','team_id'
    ];

    public function getNameAttribute($value)
    {
        if ($value === null) {
            return null;
        }

        return Str::title(str_replace('_', ' ', (string) $value));
    }

    public function setNameAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['name'] = null;
            return;
        }

        $normalized = trim((string) $value);
        $normalized = preg_replace('/\s+/', '_', $normalized);
        $normalized = preg_replace('/_+/', '_', $normalized);
        $this->attributes['name'] = strtolower($normalized ?? '');
    }

    public function assets()
    {
        return $this->hasMany(ArtistAsset::class,'artist_id');
    }

    public function videos()
    {
        return $this->hasMany(Video::class, 'artist_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function scopeActive($query){
        return $query->where('is_active', 1);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('artist')
            ->logOnly($this->fillable)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => $eventName);
    }
}
