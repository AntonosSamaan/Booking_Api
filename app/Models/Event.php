<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Event extends Model  implements HasMedia
{
        use InteractsWithMedia, HasFactory;

    //
    protected $fillable = [
        'title',
        'description',
        'location',
        'start_time',
        'end_time',
        'image',
        'available_seats',
        'price',
        'user_id',
        'category_id'
    ];
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
        public function bookings()
        {
            return $this->hasMany(Booking::class);
        }

        public function user()
        {
            return $this->belongsTo(User::class);
        }

        public function reviews()
        {
            return $this->hasMany(Review::class);
        }

}

