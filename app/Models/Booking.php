<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Booking extends Model
{
    //
    protected $fillable = [
        'status',
        'event_id',
        'user_id',
        'qr_code',
        'checked_in_at',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($booking) {
            if (empty($booking->qr_code)) {
                $booking->qr_code = (string) Str::uuid();
            }
        });
    }

     public function event()
    {
        return $this->belongsTo(Event::class);
    }
     public function user()
    {
        return $this->belongsTo(User::class);
    }
}

 
