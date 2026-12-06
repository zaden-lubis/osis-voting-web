<?php
/**
 * API HASIL VOTING
 * Mengembalikan ringkasan suara dalam format JSON untuk dibaca JavaScript fetch().
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

$results = $pdo->query(
    'SELECT c.id, c.number, c.name, COUNT(v.id) AS votes
     FROM candidates c
     LEFT JOIN votes v ON v.candidate_id = c.id
     GROUP BY c.id
     ORDER BY votes DESC, c.number ASC'
)->fetchAll();

$totalVotes = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();

foreach ($results as &$result) {
    $result['id'] = (int) $result['id'];
    $result['number'] = (int) $result['number'];
    $result['votes'] = (int) $result['votes'];
    $result['percent'] = $totalVotes
        ? round($result['votes'] / $totalVotes * 100, 1)
        : 0;
}
unset($result);

$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$votedStudents = (int) $pdo->query(
    "SELECT COUNT(*) FROM students WHERE voting_status = 'Sudah Memilih'"
)->fetchColumn();

echo json_encode([
    'ok'         => true,
    'total'      => $totalVotes,
    'students'   => $totalStudents,
    'voted'      => $votedStudents,
    'results'    => $results,
    'updated_at' => date('c'),
], JSON_UNESCAPED_UNICODE);
