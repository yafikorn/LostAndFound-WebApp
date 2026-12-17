<?php
function validatePostForm($input)
{
    $postType = $input['post-type'] ?? '';
    $postTitle = cleanText($input['post-title'] ?? '');
    $postCategory = $input['post-category'] ?? '';
    $postLocation = cleanText($input['post-location'] ?? '');
    $postDate = $input['post-date'] ?? '';
    $postDescription = cleanText($input['post-description'] ?? '');
    $secretDetail = cleanText($input['secret-detail'] ?? '');

    $postData = [
        'type' => is_string($postType) ? $postType : '',
        'title' => is_string($postTitle) ? $postTitle : '',
        'category' => is_string($postCategory) ? $postCategory : '',
        'location' => is_string($postLocation) ? $postLocation : '',
        'event_date' => is_string($postDate) ? $postDate : '',
        'description' => is_string($postDescription) ? $postDescription : '',
        'secret_detail' => is_string($secretDetail) ? $secretDetail : '',
    ];

    $errorMessage = null;

    if (!array_key_exists($postData['type'], POST_TYPES)) {
        $errorMessage = 'Pilih jenis postingan: hilang atau ditemukan.';
    } elseif (!isValidText($postData['title'], 5, 100)) {
        $errorMessage = 'Judul harus 5 sampai 100 karakter.';
    } elseif (!array_key_exists($postData['category'], POST_CATEGORIES)) {
        $errorMessage = 'Pilih kategori barang.';
    } elseif (!isValidText($postData['location'], 3, 100)) {
        $errorMessage = 'Lokasi harus 3 sampai 100 karakter.';
    } elseif (!isValidText($postData['description'], 10, 2000, true)) {
        $errorMessage = 'Deskripsi harus 10 sampai 2000 karakter.';
    } elseif (!isValidText($postData['secret_detail'], 0, 300, true)) {
        $errorMessage = 'Ciri rahasia maksimal 300 karakter.';
    }

    if ($errorMessage === null) {
        $eventDate = DateTimeImmutable::createFromFormat('!Y-m-d', $postData['event_date']);
        $today = new DateTimeImmutable('today');

        if ($eventDate === false || $eventDate->format('Y-m-d') !== $postData['event_date']) {
            $errorMessage = 'Tanggal kejadian tidak valid.';
        } elseif ($eventDate > $today) {
            $errorMessage = 'Tanggal kejadian tidak boleh di masa depan.';
        } elseif ($eventDate < $today->modify('-2 years')) {
            $errorMessage = 'Tanggal kejadian maksimal 2 tahun yang lalu.';
        }
    }

    return ['data' => $postData, 'error' => $errorMessage];
}

function findActivePost($postId)
{
    global $pdo;

    $statement = $pdo->prepare(
        'SELECT posts.*, users.username, users.display_name, users.is_active AS owner_active
           FROM posts
           JOIN users ON users.id = posts.user_id
          WHERE posts.id = :id AND posts.deleted_at IS NULL
          LIMIT 1'
    );
    $statement->execute(['id' => $postId]);

    return $statement->fetch() ?: null;
}
