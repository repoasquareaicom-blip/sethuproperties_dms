<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatTopic extends Model
{
    protected $fillable = ['project_id', 'title', 'status', 'created_by', 'closed_at'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'topic', 'title');
    }
}
