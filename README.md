# Guised-Up Assessment

This repository contains a full-stack assessment project with:

- a Laravel backend under [guised-up-backend](guised-up-backend)
- a React Native mobile app under [GuisedUpMobile](GuisedUpMobile)
- SQL examples under [sql](sql)
- project notes under [docs](docs)

## Project Overview

The application includes:

- user authentication and API routes
- post creation and feed retrieval
- follow and interaction support
- search functionality
- embedding-based content support

## Tech Stack

- Backend: Laravel, PHP, MySQL-compatible database
- Mobile: React Native / Expo-style app structure
- Additional services: embedding service integration

## Getting Started

### 1. Backend

```bash
cd guised-up-backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### 2. Embedding Service

Run the embedding service separately if needed.

### 3. Mobile App

```bash
cd GuisedUpMobile
npm install
npm start
```

## Notes

- The backend API is intended to be run on port 8000 by default.
- The embedding service may run on a separate port, such as 8001.
- Additional database and query examples are available in [sql/queries.sql](sql/queries.sql).
