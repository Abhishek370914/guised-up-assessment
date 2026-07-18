<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        DB::statement('
            CREATE TABLE post_embeddings (
                post_id BIGINT PRIMARY KEY REFERENCES posts(id) ON DELETE CASCADE,
                embedding vector(384),
                created_at TIMESTAMP DEFAULT NOW()
            )
        ');

        DB::statement('
            CREATE INDEX ON post_embeddings USING ivfflat (embedding vector_cosine_ops)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('post_embeddings');
    }
};