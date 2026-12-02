<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderComment extends Model
{
    protected $fillable = ['order_id', 'user_id', 'name', 'comment'];

    // Komentar milik satu order
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // Komentar ditulis oleh satu user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}