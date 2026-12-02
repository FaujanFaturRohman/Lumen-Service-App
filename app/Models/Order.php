<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'customer_name',
        'product_name',
        'quantity',
        'total_price',
        'order_date',
        'status',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Satu Order punya banyak Comment
    public function comments()
    {
        return $this->hasMany(OrderComment::class);
    }
}