<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$page  = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 3;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$author = isset($_GET['author']) ? clean_input($_GET['author']) : '';

try {
    $query = "
        SELECT p.*, u.username AS author, c.name AS category
        FROM posts p
        JOIN users u ON p.author_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.status = 'published'
    ";

    $params = [];

    if ($search) {
        $query .= " AND (p.title LIKE ? OR p.content LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($author) {
        $query .= " AND u.username = ?";
        $params[] = $author;
    }

    $query .= " ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();

    foreach ($posts as &$post) {
        $post['created_at'] = date('M d, Y', strtotime($post['created_at']));
    }

    echo json_encode([
        'success' => true,
        'posts'   => $posts,
        'hasMore' => count($posts) === $limit
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Load more failed'
    ]);
}
