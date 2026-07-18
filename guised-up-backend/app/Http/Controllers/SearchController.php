<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->query('q');

        if (!$query) {
            return response()->json(['data' => []]);
        }

        $response = Http::post('http://127.0.0.1:8001/embed', ['text' => $query]);
        $queryEmbedding = $response->json('embedding');
        $vectorString = '[' . implode(',', $queryEmbedding) . ']';

        $results = DB::select("
            SELECT p.id, 1 - (pe.embedding <=> CAST(? AS vector)) as similarity
            FROM posts p
            JOIN post_embeddings pe ON pe.post_id = p.id
            ORDER BY pe.embedding <=> CAST(? AS vector)
            LIMIT 10
        ", [$vectorString, $vectorString]);

        $postIds = collect($results)->pluck('id');
        $posts = Post::with('user')->whereIn('id', $postIds)->get()->keyBy('id');

        $data = collect($results)->map(function ($row) use ($posts) {
            $post = $posts->get($row->id);
            $post->similarity = round($row->similarity, 4);
            return $post;
        });

        return response()->json(['data' => $data]);
    }
}
