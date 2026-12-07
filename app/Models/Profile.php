<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = ['user_id', 'phone', 'address', 'bio', 'first_name', 'last_name', 'summary', 'image'];

    // Profile dimiliki oleh satu User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}