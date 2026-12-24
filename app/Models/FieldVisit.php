<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ফিল্ড অফিসারের একটি দোকান ভিজিটের রিপোর্ট (GPS, ছবি, চেকলিস্ট, লিমিট সুপারিশ) */
class FieldVisit extends Model
{
    public const RESULTS = ['recommend', 'not_recommend', 'revisit'];

    protected $fillable = [
        'field_verification_id', 'officer_id', 'visited_at', 'lat', 'lng', 'gps_accuracy', 'shop_exists', 'owner_present',
        'nid_matched', 'trade_license_seen', 'business_type', 'shop_ownership', 'years_in_business', 'employees',
        'monthly_sales', 'stock_value', 'neighbor_reference', 'rating', 'recommended_limit', 'result', 'notes', 'photos',
    ];

    protected $casts = [
        'visited_at' => 'datetime',
        'shop_exists' => 'boolean',
        'owner_present' => 'boolean',
        'nid_matched' => 'boolean',
        'trade_license_seen' => 'boolean',
        'monthly_sales' => 'decimal:2',
        'stock_value' => 'decimal:2',
        'recommended_limit' => 'decimal:2',
        'photos' => 'array',
    ];

    public function verification()
    {
        return $this->belongsTo(FieldVerification::class, 'field_verification_id');
    }

    public function officer()
    {
        return $this->belongsTo(User::class, 'officer_id')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function mapUrl(): ?string
    {
        return $this->lat && $this->lng ? 'https://www.google.com/maps?q=' . $this->lat . ',' . $this->lng : null;
    }
}
