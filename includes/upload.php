<?php
// upload.php - safe image upload. We never trust the file name or the type sent by the browser.

// A readable text for PHP's upload error codes.
function upload_error_text(int $code): string
{
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return 'The file is bigger than the server allows. See the upload limits in docs/SETUP_MANUAL.md.';
    }
    return 'The file could not be uploaded. Please try again.';
}

// Save one uploaded video (MP4 or WEBM) into $folder. The real type is read from the first bytes of the file.
// Returns ['ok' => true, 'filename' => '...'] or ['ok' => false, 'error' => '...'].
function save_uploaded_video(array $file, string $folder): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_text((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE))];
    }
    if ($file['size'] > MAX_VIDEO_BYTES) {
        return ['ok' => false, 'error' => 'Each video must be smaller than ' . (MAX_VIDEO_BYTES / 1048576) . ' MB.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid upload.'];
    }
    $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 12);
    if (substr($head, 4, 4) === 'ftyp') {
        $extension = 'mp4';                              // MP4 files have 'ftyp' at byte 4
    } elseif (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
        $extension = 'webm';                             // WEBM files start with the EBML marker
    } else {
        return ['ok' => false, 'error' => 'Only MP4 or WEBM videos are allowed.'];
    }
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $filename)) {
        return ['ok' => false, 'error' => 'The video could not be saved.'];
    }
    return ['ok' => true, 'filename' => $filename];
}

// Save one uploaded image into $folder.
// Returns ['ok' => true, 'filename' => '...', 'hash' => '...'] or ['ok' => false, 'error' => '...'].
function save_uploaded_image(array $file, string $folder): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_text((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE))];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Each image must be smaller than 2 MB.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid upload.'];
    }

    // getimagesize() reads the real file, so a renamed PHP script is rejected here.
    $info = @getimagesize($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($info === false || !isset($allowed[$info['mime']])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG or WEBP images are allowed.'];
    }

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    // A random name that we choose ourselves, with the extension that matches the real type.
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $filename)) {
        return ['ok' => false, 'error' => 'The image could not be saved.'];
    }
    return ['ok' => true, 'filename' => $filename, 'hash' => hash_file('sha256', $folder . '/' . $filename)];
}

// PHP gives multiple files as one array of arrays. This turns it into a simple list of files.
function uploaded_files(string $field): array
{
    $files = [];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return $files;
    }
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;                                   // the user left this slot empty
        }
        $files[] = [
            'name'     => $name,
            'tmp_name' => $_FILES[$field]['tmp_name'][$i],
            'error'    => $_FILES[$field]['error'][$i],
            'size'     => $_FILES[$field]['size'][$i],
        ];
    }
    return $files;
}
