<?php

namespace Paparee\Rakaca\Models;

use Bale\Core\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RakacaService extends Model
{
    use HasUuids, LogsActivity;

    protected $table = 'rakaca_services';

    protected $fillable = [
        'id',
        'name',
        'slug',
        'icon',
        'color',
        'description',
        'sla_days',
        'rakaca_service_group_id',
        'actived',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'sla_days' => 'integer',
        'actived' => 'boolean',
        'created_at' => 'datetime:d M Y',
        'updated_at' => 'datetime:d M Y',
    ];

    /**
     * Indikator "sudah punya form" di tabel Service butuh jumlah form tanpa
     * N+1; satu subquery per baris ditangani Eloquent.
     */
    protected $withCount = ['forms'];

    protected $with = ['group'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(RakacaServiceGroup::class, 'rakaca_service_group_id', 'id');
    }

    public function persons()
    {
        return $this->hasMany(PersonHasService::class, 'rakaca_service_id', 'id');
    }

    public function forms()
    {
        return $this->hasMany(Form::class, 'rakaca_service_id', 'id');
    }
}
