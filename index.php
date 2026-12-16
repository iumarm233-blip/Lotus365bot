<?php
header('Content-Type: application/json');

// Agar koi POST request (jaise Telegram webhook) root par aaye toh bot.php handle karega
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/bot.php';
    exit;
}

// GET / health check ke liye clean response
echo json_encode([
    'ok' => true,
    'status' => 'running',
    'service' => 'fairplay-bot',
]);
