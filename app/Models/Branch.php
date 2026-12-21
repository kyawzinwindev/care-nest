<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $fillable = ['name', 'address', 'phone', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * The name with its address, for patients.
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => collect([$this->name, $this->address])->filter()->implode(', '));
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
