<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    protected $fillable = [
        'branch_id',
        'room_category_id',
        'number',
        'floor',
        'physical_status',
        'priority',
        'cleaning_notes',
        'has_maintenance_alert',
        'maintenance_incident',
        'last_cleaned_at',
        'last_cleaned_by',
        'estado_operativo',
        'estado_limpieza',
        'prioridad_limpieza',
    ];

    protected $casts = [
        'last_cleaned_at' => 'datetime',
        'has_maintenance_alert' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Room $room): void {
            if ($room->isDirty('estado_limpieza') && ! $room->isDirty('physical_status')) {
                $room->physical_status = $room->estado_limpieza;
            } elseif ($room->isDirty('physical_status') && ! $room->isDirty('estado_limpieza')) {
                $room->estado_limpieza = $room->physical_status;
            }

            if ($room->isDirty('prioridad_limpieza') && ! $room->isDirty('priority')) {
                $room->priority = $room->prioridad_limpieza;
            } elseif ($room->isDirty('priority') && ! $room->isDirty('prioridad_limpieza')) {
                $room->prioridad_limpieza = $room->priority;
            }

            if ($room->isDirty('physical_status')) {
                if ($room->physical_status === 'mantenimiento') {
                    $room->estado_operativo = 'mantenimiento';
                } elseif ($room->estado_operativo === 'mantenimiento' && $room->physical_status !== 'mantenimiento') {
                    $room->estado_operativo = 'disponible';
                }
            }
        });
    }

    public function scopeAptas(Builder $query): Builder
    {
        return $query->where('estado_operativo', 'disponible')
            ->where('estado_limpieza', 'limpia');
    }

    public function scopeDisponiblesParaCheckIn(Builder $query): Builder
    {
        return $query->where('estado_operativo', 'disponible')
            ->where('estado_limpieza', 'limpia');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id');
    }

    public function cleaner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_cleaned_by');
    }

    public function reservationStays(): HasMany
    {
        return $this->hasMany(ReservationRoomStay::class);
    }

    public function currentStay(): HasOne
    {
        return $this->hasOne(ReservationRoomStay::class)->whereNull('ended_at');
    }

    public function housekeepingReports(): HasMany
    {
        return $this->hasMany(HousekeepingReport::class);
    }
}
