<?php

namespace Paparee\Rakaca\Models;

use Bale\Core\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RakacaServiceGroup extends Model
{
    use HasUuids, LogsActivity;

    protected $table = 'rakaca_service_groups';

    protected $fillable = [
        'id',
        'name',
        'slug',
        'icon',
        'color',
        'description',
        'actived',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'actived' => 'boolean',
        'created_at' => 'datetime:d M Y',
        'updated_at' => 'datetime:d M Y',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(RakacaService::class, 'rakaca_service_group_id', 'id');
    }
}
