<?php
// ============================================================
//  core.php  —  bootstraps every request
//  DB · CORS · tiny response DSL
// ============================================================

// ── Headers ──────────────────────────────────────────────────
foreach ([
    'Content-Type: application/json',
    'Access-Control-Allow-Origin: *',
    'Access-Control-Allow-Methods: GET, POST, OPTIONS',
    'Access-Control-Allow-Headers: Content-Type',
] as $h) header($h);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── DB (lazy singleton) ───────────────────────────────────────
function db(): PDO {
    static $conn;
    if (!$conn) {
        try {
            $conn = new PDO(
                'mysql:host=localhost;dbname=campus_db;charset=utf8mb4',
                'root', '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            out(false, 'DB error: ' . $e->getMessage(), 503);
        }
    }
    return $conn;
}

// ── Tiny DSL ──────────────────────────────────────────────────
function out(bool $ok, string $msg = '', int $status = 200, array $extra = []): never {
    http_response_code($status);
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

function p(string $k): string { return trim($_POST[$k] ?? ''); }
function g(string $k): string { return trim($_GET[$k]  ?? ''); }

function need(string ...$keys): void {
    foreach ($keys as $k) if (p($k) === '') out(false, "Missing: $k", 422);
}

function mustPost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'POST required', 405);
}
