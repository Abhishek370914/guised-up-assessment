<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostEmbedding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'text_content' => 'required|string',
            'image_url' => 'nullable|string',
            'filter_used' => 'boolean',
        ]);

        $post = Post::create([
            'user_id' => $request->user()->id,
            'text_content' => $validated['text_content'],
            'image_url' => $validated['image_url'] ?? null,
            'filter_used' => $validated['filter_used'] ?? false,
        ]);

        $response = Http::post('http://127.0.0.1:8001/embed', [
            'text' => $validated['text_content'],
        ]);

        $embedding = $response->json('embedding');
        $vectorString = '[' . implode(',', $embedding) . ']';

        DB::statement(
            'INSERT INTO post_embeddings (post_id, embedding) VALUES (?, ?::vector)',
            [$post->id, $vectorString]
        );

        return response()->json($post->load('user'), 201);
    }
}