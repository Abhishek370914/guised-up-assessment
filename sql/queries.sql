-- D1: Top 10 most active users in the last 7 days, ranked by total interactions
SELECT
    u.id AS user_id,
    u.name,
    u.email,
    COUNT(i.id) AS total_interactions
FROM users u
JOIN interactions i ON i.user_id = u.id
WHERE i.created_at >= NOW() - INTERVAL '7 days'
GROUP BY u.id, u.name, u.email
ORDER BY total_interactions DESC
LIMIT 10;

-- D2: For a given user_id, return posts from users they interact with most,
-- ordered by interaction frequency descending, limited to last 30 days
SELECT
    p.id AS post_id,
    p.user_id AS author_id,
    p.text_content,
    p.created_at,
    interaction_counts.frequency
FROM posts p
JOIN (
    SELECT
        posts.user_id AS author_id,
        COUNT(interactions.id) AS frequency
    FROM interactions
    JOIN posts ON posts.id = interactions.post_id
    WHERE interactions.user_id = 1  -- bind the target user_id here
    GROUP BY posts.user_id
) interaction_counts ON interaction_counts.author_id = p.user_id
WHERE p.created_at >= NOW() - INTERVAL '30 days'
ORDER BY interaction_counts.frequency DESC, p.created_at DESC;

-- D3: Posts viewed more than 100 times but with zero reactions
SELECT
    p.id AS post_id,
    p.user_id AS author_id,
    view_counts.view_count,
    p.created_at
FROM posts p
JOIN (
    SELECT post_id, COUNT(*) AS view_count
    FROM interactions
    WHERE type = 'view'
    GROUP BY post_id
) view_counts ON view_counts.post_id = p.id
LEFT JOIN (
    SELECT post_id, COUNT(*) AS reaction_count
    FROM interactions
    WHERE type = 'reaction'
    GROUP BY post_id
) reaction_counts ON reaction_counts.post_id = p.id
WHERE view_counts.view_count > 100
  AND COALESCE(reaction_counts.reaction_count, 0) = 0;

-- D4: Detect potential spam — users who created more than 20 posts in the last 24 hours
SELECT
    u.id AS user_id,
    u.email,
    COUNT(p.id) AS post_count
FROM users u
JOIN posts p ON p.user_id = u.id
WHERE p.created_at >= NOW() - INTERVAL '24 hours'
GROUP BY u.id, u.email
HAVING COUNT(p.id) > 20
ORDER BY post_count DESC;