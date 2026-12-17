<?php
const POST_TYPES = [
    'lost' => 'Hilang',
    'found' => 'Ditemukan',
];

const POST_STATUSES = [
    'open' => 'Aktif',
    'resolved' => 'Selesai',
];

const POST_CATEGORIES = [
    'elektronik' => 'Elektronik',
    'dokumen' => 'Dokumen & Kartu',
    'dompet_tas' => 'Dompet & Tas',
    'kunci' => 'Kunci',
    'buku' => 'Buku & Alat Tulis',
    'pakaian' => 'Pakaian & Aksesoris',
    'botol' => 'Botol & Wadah Makan',
    'lainnya' => 'Lainnya',
];

const CLAIM_STATUSES = [
    'none' => '',
    'pending' => 'Menunggu keputusan',
    'accepted' => 'Klaim diterima',
    'rejected' => 'Klaim ditolak',
];

const MONTH_NAMES = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function eMultiline($value)
{
    return nl2br(e($value), false);
}

function isHttpsRequest()
{
    return !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
}

function getClientIp()
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function isValidText($value, $minLength, $maxLength, $allowNewLines = false)
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return false;
    }

    $length = mb_strlen($value);

    if ($length < $minLength || $length > $maxLength) {
        return false;
    }

    $controlCharPattern = $allowNewLines ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';

    return preg_match($controlCharPattern, $value) !== 1;
}

function cleanText($value)
{
    return is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : $value;
}

function toPositiveInt($value)
{
    if (!is_string($value) && !is_int($value)) {
        return false;
    }

    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

function escapeLike($value)
{
    return addcslashes($value, '\\%_');
}

function formatDate($value)
{
    $time = strtotime((string) $value);

    if ($time === false) {
        return '-';
    }

    return date('j', $time) . ' ' . MONTH_NAMES[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
}

function formatDateTime($value)
{
    $time = strtotime((string) $value);

    return $time === false ? '-' : formatDate($value) . ', ' . date('H:i', $time);
}

function shortText($text, $maxLength)
{
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));

    return mb_strlen($text) > $maxLength ? mb_substr($text, 0, $maxLength - 1) . '…' : $text;
}

function postTypeBadge($type)
{
    $badgeClass = $type === 'lost' ? 'text-bg-danger' : 'text-bg-success';

    return '<span class="badge ' . $badgeClass . '">' . e(POST_TYPES[$type] ?? $type) . '</span>';
}

function postStatusBadge($status)
{
    $badgeClass = $status === 'open' ? 'text-bg-light border' : 'text-bg-secondary';

    return '<span class="badge ' . $badgeClass . '">' . e(POST_STATUSES[$status] ?? $status) . '</span>';
}

function paginationLinks($currentPage, $totalPages, $pagePath, $queryParams)
{
    if ($totalPages <= 1) {
        return '';
    }

    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination justify-content-center">';

    for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
        $queryParams['page'] = $pageNumber;
        $activeClass = $pageNumber === $currentPage ? ' active' : '';
        $href = BASE_URL . '/' . $pagePath . '?' . http_build_query($queryParams);
        $html .= '<li class="page-item' . $activeClass . '"><a class="page-link" href="' . e($href) . '">' . $pageNumber . '</a></li>';
    }

    return $html . '</ul></nav>';
}

function showErrorPage($statusCode, $errorText)
{
    $errorTitles = [
        400 => 'Permintaan tidak valid',
        403 => 'Akses ditolak',
        404 => 'Tidak ditemukan',
        405 => 'Metode tidak diizinkan',
        413 => 'Data terlalu besar',
        429 => 'Terlalu banyak permintaan',
    ];

    http_response_code($statusCode);
    $errorTitle = $errorTitles[$statusCode] ?? 'Terjadi kesalahan';
    require PROJECT_ROOT . '/includes/error_page.php';
    exit();
}
