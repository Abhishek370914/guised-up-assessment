# Guised Up — Technical Solution Document
## Real Connections Feed

### Assumptions
- Scale: ~10K users, ~5K posts/day, ~50K interactions/day (brief didn't specify, so assuming early-stage startup scale)
- Auth via Laravel Sanctum (token-based)

---

## 1. System Architecture
**Why this split:** Laravel owns auth, business logic, and ranking orchestration. Python owns embedding generation and vector math (sentence-transformers/numpy live there naturally). They communicate over a simple internal HTTP call — no message queue needed at this scale.
┌─────────────────┐
│  React Native    │
│  (Feed Screen)    │
└────────┬──────────┘
         │ HTTPS (Bearer token)
         ▼
┌─────────────────────────┐
│   Laravel API (main)     │
│  - /api/posts             │
│  - /api/feed               │
│  - /api/interactions        │
│  - Sanctum auth              │
└────────┬─────────────────┘
         │ internal HTTP call
         ▼
┌─────────────────────────┐
│  Python service (FastAPI) │
│  - generate embedding      │
│  - semantic search query    │
└────────┬─────────────────┘
         │
         ▼
┌─────────────────────────┐
│  PostgreSQL + pgvector    │
│  - users, posts, interactions │
│  - post_embeddings (vector)  │
└─────────────────────────┘

---

## 2. Database Schema
users
- id (PK)
- name
- email (unique)
- password
- created_at

posts
- id (PK)
- user_id (FK -> users.id)
- text_content
- image_url (nullable)
- filter_used (boolean)      -- authenticity signal
- created_at

post_embeddings
- post_id (PK, FK -> posts.id)
- embedding (vector(384))     -- pgvector column
- created_at

interactions
- id (PK)
- user_id (FK -> users.id)
- post_id (FK -> posts.id)
- type (enum: view, reply, reaction)
- created_at

follows
- follower_id (FK -> users.id)
- followed_id (FK -> users.id)
- PRIMARY KEY (follower_id, followed_id)

---

## 3. Vector DB Choice: pgvector

Same Postgres instance as the rest of the app — no extra service to run, monitor, or pay for. Good enough performance at 10K-user scale. A "boring, defensible" infra decision appropriate for a founding engineer at this stage, rather than premature-optimizing with Pinecone/Weaviate before traffic justifies it.

**Trade-off (stated honestly):** pgvector's ANN search is slower than a dedicated vector DB once you're at millions of rows. This is a "revisit at ~1M+ posts" decision, not a permanent one.

---

## 4. API Design

**Auth:** Laravel Sanctum, token-based. Every endpoint below requires `Authorization: Bearer {token}` except registration/login.

### POST /api/posts
Create a post and generate its embedding.

Request:
```json
{
  "text_content": "string, required",
  "image_url": "string, optional",
  "filter_used": "boolean, optional, default false"
}
```

Response (201):
```json
{
  "id": 1,
  "user_id": 12,
  "text_content": "...",
  "image_url": null,
  "filter_used": false,
  "created_at": "2026-07-14T10:00:00Z"
}
```

Flow: Laravel saves the post → calls Python service internally with `text_content` → Python returns a 384-dim embedding → Laravel stores it in `post_embeddings`.

### GET /api/feed?page={n}
Personalized ranked feed, paginated.

Response (200):
```json
{
  "data": [
    {
      "id": 1,
      "user": { "id": 12, "name": "..." },
      "text_content": "...",
      "image_url": null,
      "created_at": "...",
      "score": 0.83
    }
  ],
  "current_page": 1,
  "per_page": 20,
  "total": 134
}
```

### GET /api/search?q={query}
Natural language semantic search, top 10 results.

Response (200): same shape as feed `data` array, no pagination wrapper, max 10 items.

Flow: Laravel forwards `q` to Python → Python embeds the query → cosine similarity search against `post_embeddings` via pgvector → returns ranked post IDs → Laravel hydrates full post objects.

### POST /api/interactions
Log an interaction.

Request:
```json
{
  "post_id": 1,
  "type": "view | reply | reaction"
}
```

Response (201): `{ "id": 1, "logged": true }`
