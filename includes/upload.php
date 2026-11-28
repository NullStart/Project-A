<?php
/**
 * handles image uploads for game assets.
 * validates uploaded images and saves them to the appropriate asset directory.
 */

/**
 * uploads a PNG image and returns its resource name.
 *
 * @param array $file uploaded file information
 * @param string $folder asset directory name
 * @param string|null $current_name existing resource name
 * @return string|null saved resource name
 * @throws RuntimeException invalid image or upload failure
 * @param int $id game asset ID
 * @param string $asset_name game asset name
 */
function uploadAssetImage($file, $folder, $id, $asset_name, $current_name = null){
    $allowed_folders = [
        'items',
        'monsters',
        'skills',
        'zones'
    ];

    // validate asset directory
    if (!in_array($folder, $allowed_folders, true)){
        throw new RuntimeException('Invalid asset directory.');
    }

    // keep the existing image if no new file is uploaded
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE){
        return $current_name;
    }

    // check upload status
    if ($file['error'] !== UPLOAD_ERR_OK){
        throw new RuntimeException('Image upload failed.');
    }

    if (!is_uploaded_file($file['tmp_name'])){
        throw new RuntimeException('Invalid uploaded file.');
    }

    // validate file size
    $max_size = 2 * 1024 * 1024;

    if ($file['size'] <= 0 || $file['size'] > $max_size){
        throw new RuntimeException('Image size must not exceed 2 MB.');
    }

    // validate actual file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);

    finfo_close($finfo);

    if ($mime_type !== 'image/png'){
        throw new RuntimeException('Only PNG images are allowed.');
    }

    // validate image dimensions
    $image_info = getimagesize($file['tmp_name']);

    if ($image_info === false || $image_info[2] !== IMAGETYPE_PNG){
        throw new RuntimeException('Invalid PNG image.');
    }

    if ($image_info[0] > 2048 || $image_info[1] > 2048){
        throw new RuntimeException('Image dimensions must not exceed 2048 pixels.');
    }

    // prepare asset directory
    $directory = __DIR__ . '/../assets/' . $folder;

    if (!is_dir($directory)){
        if (!mkdir($directory, 0755, true)){
            throw new RuntimeException('Cannot create asset directory.');
        }
    }

    
    // generate a readable resource name
    if (filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false){
        throw new RuntimeException('Invalid asset ID.');
    }

    $safe_name = preg_replace('/[^a-zA-Z0-9]+/', '_', $asset_name);
    $safe_name = trim($safe_name, '_');
    $safe_name = substr($safe_name, 0, 70);

    if ($safe_name === ''){
        $safe_name = 'Asset';
    }

    $base_name = $id . '_' . $safe_name;
    $name = $base_name;
    $path = $directory . '/' . $name . '.png';

    // prevent overwriting existing images
    $version = 2;

    while (file_exists($path)){
        $name = $base_name . '_v' . $version;
        $path = $directory . '/' . $name . '.png';
        $version++;
    }

    // decode and save the image
    $image = @imagecreatefrompng($file['tmp_name']);

    if ($image === false){
        throw new RuntimeException('Cannot read PNG image.');
    }

    imagealphablending($image, false);
    imagesavealpha($image, true);

    try {
        if (!imagepng($image, $path)){
            throw new RuntimeException('Cannot save image.');
        }
    }
    finally {
        imagedestroy($image);
    }

    return $name;
}