<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'from_user_id',
        'role_target',
        'user_id',
        'title',
        'message',
        'type',
        'is_read',
    ];

    /**
     * Who created the notification
     */
    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * Who received the notification
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
