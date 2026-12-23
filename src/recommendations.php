<?php
require_once __DIR__ . '/db.php';

function generate_recommendations(int $userId, int $limit = 12): array {
    $statusWeights = [
        'finished' => 1.0,
        'in_progress' => 0.85,
        'wishlist' => 0.65,
        'abandoned' => 0.15,
    ];

    $profileStmt = db()->prepare(
        "SELECT mg.genre_id, t.status, r.rating
         FROM user_tracking t
         JOIN media_genre mg ON mg.item_id = t.item_id
         LEFT JOIN review r ON r.user_id = t.user_id AND r.item_id = t.item_id
         WHERE t.user_id = :tracking_user
         UNION ALL
         SELECT mg.genre_id, NULL AS status, r.rating
         FROM review r
         JOIN media_genre mg ON mg.item_id = r.item_id
         LEFT JOIN user_tracking t ON t.user_id = r.user_id AND t.item_id = r.item_id
         WHERE r.user_id = :review_user AND t.item_id IS NULL"
    );
    $profileStmt->execute([
        'tracking_user' => $userId,
        'review_user' => $userId,
    ]);

    $genrePreferences = [];
    foreach ($profileStmt->fetchAll() as $row) {
        $statusWeight = $statusWeights[$row['status']] ?? 0.75;
        $ratingWeight = $row['rating'] === null ? 1.0 : 0.5 + (int)$row['rating'] / 10;
        $genreId = (int)$row['genre_id'];
        $existingPreference = $genrePreferences[$genreId] ?? 0;
        $genrePreferences[$genreId] = $existingPreference + $statusWeight * $ratingWeight;
    }
    $totalPreference = array_sum($genrePreferences);

    $candidateStmt = db()->prepare(
        'SELECT m.item_id, m.title, m.media_type, mg.genre_id,
                r.avg_rating, r.review_count
         FROM media_item m
         LEFT JOIN media_genre mg ON mg.item_id = m.item_id
         LEFT JOIN v_item_ratings r ON r.item_id = m.item_id
         WHERE m.is_public = 1
           AND NOT EXISTS (
               SELECT 1 FROM user_tracking t
               WHERE t.user_id = :tracking_user AND t.item_id = m.item_id
           )
           AND NOT EXISTS (
               SELECT 1 FROM review own_review
               WHERE own_review.user_id = :review_user AND own_review.item_id = m.item_id
           )'
    );
    $candidateStmt->execute([
        'tracking_user' => $userId,
        'review_user' => $userId,
    ]);

    $candidates = [];
    foreach ($candidateStmt->fetchAll() as $row) {
        $itemId = (int)$row['item_id'];
        if (!isset($candidates[$itemId])) {
            $candidates[$itemId] = [
                'item_id' => $itemId,
                'title' => $row['title'],
                'media_type' => $row['media_type'],
                'avg_rating' => $row['avg_rating'] === null ? null : (float)$row['avg_rating'],
                'review_count' => (int)($row['review_count'] ?? 0),
                'genres' => [],
            ];
        }
        if ($row['genre_id'] !== null) {
            $candidates[$itemId]['genres'][] = (int)$row['genre_id'];
        }
    }

    foreach ($candidates as &$candidate) {
        $quality = $candidate['avg_rating'] === null ? 0.5 : $candidate['avg_rating'] / 10;
        if ($totalPreference > 0) {
            $matchedPreference = 0;
            foreach ($candidate['genres'] as $genreId) {
                $matchedPreference += $genrePreferences[$genreId] ?? 0;
            }
            $affinity = min(1, $matchedPreference / $totalPreference);
            $candidate['score'] = round($affinity * 80 + $quality * 20, 2);
        } else {
            $reviewPopularity = min($candidate['review_count'], 20) / 20;
            $candidate['score'] = round(50 + $quality * 35 + $reviewPopularity * 15, 2);
        }
    }
    unset($candidate);

    usort($candidates, static function (array $left, array $right): int {
        if ($left['score'] !== $right['score']) {
            return $left['score'] < $right['score'] ? 1 : -1;
        }
        if ($left['review_count'] !== $right['review_count']) {
            return $right['review_count'] <=> $left['review_count'];
        }
        return strcasecmp($left['title'], $right['title']);
    });

    $recommendations = array_slice(array_values($candidates), 0, max(0, $limit));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM recommendation WHERE user_id = :u')->execute(['u' => $userId]);
        $save = $pdo->prepare(
            'INSERT INTO recommendation (user_id, item_id, score)
             VALUES (:u, :i, :s)'
        );
        foreach ($recommendations as $recommendation) {
            $save->execute([
                'u' => $userId,
                'i' => $recommendation['item_id'],
                's' => $recommendation['score'],
            ]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    return $recommendations;
}
