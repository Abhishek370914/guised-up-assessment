<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostEmbedding extends Model
{
    protected $table = 'post_embeddings';
    protected $primaryKey = 'post_id';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['post_id', 'embedding'];

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }
}