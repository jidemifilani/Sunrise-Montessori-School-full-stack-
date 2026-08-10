<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Downscales an uploaded image to fit within $maxDim (preserving aspect ratio) and
// re-encodes it at $quality, writing the result to $destPath. Small images are just
// re-encoded, not upscaled. Returns false on failure (caller should fall back to
// storing the original upload).
function resize_and_save_image($srcPath, $mime, $destPath, $maxDim = 1600, $quality = 82) {
    switch ($mime) {
        case 'image/jpeg': $src = @imagecreatefromjpeg($srcPath); break;
        case 'image/png':  $src = @imagecreatefrompng($srcPath); break;
        case 'image/webp': $src = @imagecreatefromwebp($srcPath); break;
        default: return false;
    }
    if (!$src) return false;

    $w = imagesx($src);
    $h = imagesy($src);

    if ($w > $maxDim || $h > $maxDim) {
        $ratio = min($maxDim / $w, $maxDim / $h);
        $newW = max(1, (int)round($w * $ratio));
        $newH = max(1, (int)round($h * $ratio));
        $resized = imagecreatetruecolor($newW, $newH);
        if ($mime === 'image/png') {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }
        imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($src);
        $src = $resized;
    }

    $ok = false;
    switch ($mime) {
        case 'image/jpeg': $ok = imagejpeg($src, $destPath, $quality); break;
        case 'image/png':  $ok = imagepng($src, $destPath, 6); break;
        case 'image/webp': $ok = imagewebp($src, $destPath, $quality); break;
    }
    imagedestroy($src);
    return $ok;
}