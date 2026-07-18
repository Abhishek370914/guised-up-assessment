<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Interaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeedController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $userId = $user->id;

        // Relationship depth: interaction counts per author, normalized 0-1
        $interactionCounts = DB::table('interactions')
            ->join('posts', 'interactions.post_id', '=', 'posts.id')
            ->where('interactions.user_id', $userId)
            ->select('posts.user_id as author_id', DB::raw('count(*) as interaction_count'))
            ->groupBy('posts.user_id')
            ->pluck('interaction_count', 'author_id');

        $maxInteractions = $interactionCounts->max() ?: 1;

        // User interest vector: average embedding of posts user interacted with (last 30 days)
        $interestVectorRow = DB::selectOne("
            SELECT AVG(embedding) as avg_embedding
            FROM post_embeddings pe
            JOIN interactions i ON i.post_id = pe.post_id
            WHERE i.user_id = ? AND i.created_at >= NOW() - INTERVAL '30 days'
        ", [$userId]);

        $hasInterestVector = $interestVectorRow && $interestVectorRow->avg_embedding;

        $posts = Post::with(['user', 'embedding'])
            ->orderBy('created_at', 'desc')
            ->limit(200) // candidate pool before ranking
            ->get();

        $scored = $posts->map(function ($post) use ($interactionCounts, $maxInteractions, $hasInterestVector, $interestVectorRow) {
            // Authenticity: no filter + reasonable text length
            $textLen = strlen($post->text_content);
            $lengthScore = min($textLen / 200, 1.0); // saturates around 200 chars
            $authenticity = ($post->filter_used ? 0 : 0.6) + (0.4 * $lengthScore);
            $authenticity = min($authenticity, 1.0);

            // Relationship depth
            $rawCount = $interactionCounts->get($post->user_id, 0);
            $relationship = $rawCount / $maxInteractions;

            // Semantic similarity
            $semantic = 0.5; // neutral default if no interest vector yet
            if ($hasInterestVector && $post->embedding) {
                $sim = DB::selectOne("SELECT 1 - (?::vector <=> ?::vector) as similarity", [
                    $interestVectorRow->avg_embedding,
                    $post->embedding->embedding,
                ]);
                $semantic = max(0, min(1, $sim->similarity ?? 0.5));
            }

            // Time decay
            $ageHours = now()->diffInHours($post->created_at);
            $timeDecay = 1 / (1 + $ageHours / 24);

            $score = (0.25 * $authenticity) + (0.35 * $relationship) + (0.30 * $semantic) + (0.10 * $timeDecay);

            $post->score = round($score, 4);
            return $post;
        });

        $ranked = $scored->sortByDesc('score')->values();

        $page = max((int) $request->query('page', 1), 1);
        $perPage = 20;
        $paged = $ranked->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'data' => $paged,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $ranked->count(),
        ]);
    }
}