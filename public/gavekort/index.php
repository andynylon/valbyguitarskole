<?php
declare(strict_types=1);

require dirname(__DIR__) . '/api/gift-lib.php';
require dirname(__DIR__) . '/api/gift-page.php';

header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

$code = strtoupper(trim((string) ($_GET['kode'] ?? '')));
$card = null;
if ($code !== '' && enquiries_config() !== null) {
    try {
        $card = gift_by_code($code);
    } catch (Throwable $error) {
        error_log('Gift card lookup failed: ' . $error->getMessage());
    }
}

if (isset($_GET['pdf']) && is_array($card)) {
    $pdf = gift_pdf($card);
    $filename = gift_pdf_filename($card);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    echo $pdf;
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
echo gift_card_document(is_array($card) ? $card : null);
