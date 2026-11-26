<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    use HasFactory;

    protected $table = 'system_settings';

    protected $primaryKey = 'setting_id';

    protected $guarded = [];

    public static function current(): self
    {
        $setting = static::first();

        if (! $setting) {
            $payload = ['system_name' => 'Bread & Pastry Production LMS'];
            $setting = static::create($payload);
        }

        return $setting;
    }

    public function getLogoUrlAttribute(): ?string
    {
        $path = $this->logo_path ?? $this->system_logo ?? null;

        return $path ? asset('storage/' . $path) : null;
    }
}