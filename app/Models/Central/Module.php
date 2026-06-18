<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    protected $fillable = ['key', 'name', 'description', 'is_available', 'sort_order'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }

    public function tenantAssignments(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }
}
