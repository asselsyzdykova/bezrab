<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CampusHub extends Model
{
    protected $fillable = ['city', 'tagline', 'points', 'image', 'is_active'];
    protected $casts = ['points' => 'array'];
    protected $appends = ['image_url'];

    public function getImageUrlAttribute()
    {
        return $this->image ? Storage::url($this->image) : null;
    }
}
