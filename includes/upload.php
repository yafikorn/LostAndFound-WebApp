<?php
const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;
const IMAGE_MAX_SIDE = 5000;
const IMAGE_MAX_PIXELS = 16000000;
const IMAGE_OUTPUT_MAX_WIDTH = 1600;
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => IMAGETYPE_JPEG,
    'image/png' => IMAGETYPE_PNG,
];

function isValidImageName($imageName)
{
    return is_string($imageName) && preg_match('/^[a-f0-9]{32}\.jpg$/', $imageName) === 1;
}

function processImageUpload($uploadedFile)
{
    if (!is_array($uploadedFile) || !isset($uploadedFile['error']) || $uploadedFile['error'] === UPLOAD_ERR_NO_FILE) {
        return ['name' => null, 'error' => null];
    }

    if (!extension_loaded('gd') || !class_exists('finfo')) {
        error_log('Photo upload needs the gd and fileinfo PHP extensions (php.ini: extension=gd, extension=fileinfo).');
        return ['name' => null, 'error' => 'Upload foto belum bisa dipakai karena ekstensi GD PHP di server belum aktif. Posting tanpa foto tetap bisa.'];
    }

    if (!is_int($uploadedFile['error']) || !is_string($uploadedFile['tmp_name'] ?? null)) {
        return ['name' => null, 'error' => 'Format upload tidak valid.'];
    }

    if ($uploadedFile['error'] === UPLOAD_ERR_INI_SIZE || $uploadedFile['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['name' => null, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    if ($uploadedFile['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($uploadedFile['tmp_name'])) {
        return ['name' => null, 'error' => 'Foto gagal di-upload. Coba lagi.'];
    }

    $tmpPath = $uploadedFile['tmp_name'];
    $fileSize = filesize($tmpPath);

    if ($fileSize === false || $fileSize === 0 || $fileSize > UPLOAD_MAX_BYTES) {
        return ['name' => null, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);

    if (!is_string($mimeType) || !array_key_exists($mimeType, ALLOWED_IMAGE_TYPES)) {
        writeActivityLog('security.upload_rejected', 'mime=' . $mimeType);
        return ['name' => null, 'error' => 'Foto harus berformat JPG atau PNG.'];
    }

    $imageInfo = @getimagesize($tmpPath);

    if ($imageInfo === false || $imageInfo[2] !== ALLOWED_IMAGE_TYPES[$mimeType]) {
        writeActivityLog('security.upload_rejected', 'getimagesize failed');
        return ['name' => null, 'error' => 'File bukan gambar yang valid.'];
    }

    $width = $imageInfo[0];
    $height = $imageInfo[1];

    if ($width < 1 || $height < 1 || $width > IMAGE_MAX_SIDE || $height > IMAGE_MAX_SIDE || $width * $height > IMAGE_MAX_PIXELS) {
        writeActivityLog('security.upload_rejected', 'size=' . $width . 'x' . $height);
        return ['name' => null, 'error' => 'Resolusi foto terlalu besar (maksimal 5000 piksel per sisi).'];
    }

    $sourceImage = $mimeType === 'image/jpeg' ? @imagecreatefromjpeg($tmpPath) : @imagecreatefrompng($tmpPath);

    if ($sourceImage === false) {
        writeActivityLog('security.upload_rejected', 'decode failed');
        return ['name' => null, 'error' => 'File gambar rusak atau tidak bisa dibaca.'];
    }

    if ($mimeType === 'image/jpeg') {
        $sourceImage = fixImageOrientation($sourceImage, $tmpPath);
    }

    $sourceWidth = imagesx($sourceImage);
    $sourceHeight = imagesy($sourceImage);
    $targetWidth = min($sourceWidth, IMAGE_OUTPUT_MAX_WIDTH);
    $targetHeight = max(1, (int) round($sourceHeight * $targetWidth / $sourceWidth));

    $outputImage = imagecreatetruecolor($targetWidth, $targetHeight);
    imagefill($outputImage, 0, 0, imagecolorallocate($outputImage, 255, 255, 255));
    imagecopyresampled($outputImage, $sourceImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);

    $storedName = bin2hex(random_bytes(16)) . '.jpg';
    $saved = imagejpeg($outputImage, PROJECT_ROOT . '/storage/uploads/' . $storedName, 85);

    if (!$saved) {
        error_log('Could not save uploaded image to storage/uploads');
        return ['name' => null, 'error' => 'Foto gagal disimpan. Coba lagi.'];
    }

    return ['name' => $storedName, 'error' => null];
}

function fixImageOrientation($image, $path)
{
    if (!function_exists('exif_read_data')) {
        return $image;
    }

    $exif = @exif_read_data($path);
    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    $rotationAngles = [3 => 180, 6 => -90, 8 => 90];

    if (!isset($rotationAngles[$orientation])) {
        return $image;
    }

    $rotatedImage = imagerotate($image, $rotationAngles[$orientation], 0);

    if ($rotatedImage === false) {
        return $image;
    }

    return $rotatedImage;
}

function deleteStoredImage($imageName)
{
    if (isValidImageName($imageName) && is_file(PROJECT_ROOT . '/storage/uploads/' . $imageName)) {
        unlink(PROJECT_ROOT . '/storage/uploads/' . $imageName);
    }
}
