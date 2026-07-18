<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = ['user_id', 'text_content', 'image_url', 'filter_used'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function embedding()
    {
        return $this->hasOne(PostEmbedding::class, 'post_id');
    }

    public function interactions()
    {
        return $this->hasMany(Interaction::class);
    }
}