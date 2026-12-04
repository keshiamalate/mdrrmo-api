<?php
declare(strict_types=1);

/**
 * GET /api/incidents/photo.php?id=123
 * Returns the stored photo of one incident as an image.
 */

header('Access-Control-Allow-Origin: *');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit;
}

try {
    require_once __DIR__ . '/../../../src/db_connection.php';

    $pdo = getDatabaseConnection();

    $stmt = $pdo->prepare('
        SELECT photo_base64, photo_mime
        FROM public.emergency_incidents
        WHERE incident_id = :id
    ');
    $stmt->execute([':id' => $id]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || empty($row['photo_base64'])) {
        http_response_code(404);
        exit;
    }

    $allowedMimes = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif'
    ];

    $mime = (string) $row['photo_mime'];

    if (!in_array($mime, $allowedMimes, true)) {
        http_response_code(415);
        exit;
    }

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');

    echo base64_decode((string) $row['photo_base64']);

} catch (Throwable $e) {
    error_log('MDRRMO photo API error: ' . $e->getMessage());
    http_response_code(500);
}
