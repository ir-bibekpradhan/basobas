<?php
// upload.php - safe image upload. We never trust the file name or the type sent by the browser.

// Save one uploaded image into $folder.
// Returns ['ok' => true, 'filename' => '...', 'hash' => '...'] or ['ok' => false, 'error' => '...'].
function save_uploaded_image(array $file, string $folder): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'The image could not be uploaded. Please try again.'];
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
