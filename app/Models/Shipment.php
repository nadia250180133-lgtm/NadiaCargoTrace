<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    use HasFactory;

    /**
     * Kolom yang dapat diisi secara massal (Mass Assignment Protection).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_id',
        'destination_id',
        'cargo_type',
        'weight',
        'volume',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'current_status',
        'delay_status',
        'delay_duration_hours',
    ];

    /**
     * Tipe data casting.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'weight' => 'float',
        'volume' => 'float',
        'expected_departure' => 'datetime',
        'expected_arrival' => 'datetime',
        'estimated_arrival' => 'datetime',
        'delay_duration_hours' => 'integer',
    ];

    /**
     * Relasi ke Customer (User).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Relasi ke Carrier (Operator Logistik).
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    /**
     * Relasi ke Lokasi Asal (Origin).
     */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    /**
     * Relasi ke Lokasi Tujuan (Destination).
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    /**
     * Relasi ke Banyak Item Muatan (Shipment Items).
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class, 'shipment_id');
    }

    /**
     * Seluruh riwayat timeline perjalanan (Kronologis).
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'shipment_id')->orderBy('occurred_at', 'asc');
    }

    /**
     * Posisi event tracking paling mutakhir (Current Location).
     */
    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class, 'shipment_id')->latestOfMany('occurred_at');
    }

    /**
     * Seluruh riwayat kendala/gangguan (Exceptions) pada pengiriman ini.
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'shipment_id');
    }

    /**
     * Gangguan yang masih aktif / belum selesai (OPEN / INVESTIGATING).
     */
    public function openExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'shipment_id')->where('status', '!=', 'RESOLVED');
    }
}