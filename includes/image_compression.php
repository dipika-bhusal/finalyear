<?php
/**
 * Image compression functions for news portal
 */

// Check if GD library is available
if (!extension_loaded('gd')) {
    die('GD library is not installed. Please enable GD library in php.ini');
}

/**
 * Compress and resize image
 * @param string $source_path Path to source image
 * @param string $target_path Path to save compressed image
 * @param int $max_width Maximum width of compressed image
 * @param int $max_height Maximum height of compressed image
 * @param int $quality JPEG quality (0-100)
 * @return bool True if compression successful, false otherwise
 */
function compressImage($source_path, $target_path, $max_width = 1200, $max_height = 800, $quality = 85) {
    // Check if source file exists
    if (!file_exists($source_path)) {
        error_log("Source file does not exist: " . $source_path);
        return false;
    }

    // Get image info
    $image_info = getimagesize($source_path);
    if ($image_info === false) {
        error_log("Invalid image file: " . $source_path);
        return false;
    }

    // Get image type
    $mime_type = $image_info['mime'];
    
    // Create image from file
    try {
        switch ($mime_type) {
            case 'image/jpeg':
                $source_image = imagecreatefromjpeg($source_path);
                break;
            case 'image/png':
                $source_image = imagecreatefrompng($source_path);
                break;
            case 'image/gif':
                $source_image = imagecreatefromgif($source_path);
                break;
            default:
                error_log("Unsupported image type: " . $mime_type);
                return false;
        }

        if (!$source_image) {
            error_log("Failed to create image from file: " . $source_path);
            return false;
        }

        // Get original dimensions
        $width = imagesx($source_image);
        $height = imagesy($source_image);

        // Calculate new dimensions
        $ratio = min($max_width / $width, $max_height / $height);
        $new_width = round($width * $ratio);
        $new_height = round($height * $ratio);

        // Create new image
        $new_image = imagecreatetruecolor($new_width, $new_height);
        if (!$new_image) {
            error_log("Failed to create new image");
            imagedestroy($source_image);
            return false;
        }

        // Preserve transparency for PNG
        if ($mime_type === 'image/png') {
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
            $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
            imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
        }

        // Resize image
        if (!imagecopyresampled(
            $new_image, $source_image,
            0, 0, 0, 0,
            $new_width, $new_height,
            $width, $height
        )) {
            error_log("Failed to resize image");
            imagedestroy($source_image);
            imagedestroy($new_image);
            return false;
        }

        // Save compressed image
        $success = false;
        switch ($mime_type) {
            case 'image/jpeg':
                $success = imagejpeg($new_image, $target_path, $quality);
                break;
            case 'image/png':
                $success = imagepng($new_image, $target_path, round(8 * $quality / 100));
                break;
            case 'image/gif':
                $success = imagegif($new_image, $target_path);
                break;
        }

        // Free memory
        imagedestroy($source_image);
        imagedestroy($new_image);

        if (!$success) {
            error_log("Failed to save compressed image to: " . $target_path);
            return false;
        }

        return true;
    } catch (Exception $e) {
        error_log("Error processing image: " . $e->getMessage());
        if (isset($source_image)) {
            imagedestroy($source_image);
        }
        if (isset($new_image)) {
            imagedestroy($new_image);
        }
        return false;
    }
}

/**
 * Get optimal image dimensions while maintaining aspect ratio
 * @param int $width Original width
 * @param int $height Original height
 * @param int $max_width Maximum allowed width
 * @param int $max_height Maximum allowed height
 * @return array Array containing new width and height
 */
function getOptimalDimensions($width, $height, $max_width, $max_height) {
    $ratio = min($max_width / $width, $max_height / $height);
    return [
        'width' => round($width * $ratio),
        'height' => round($height * $ratio)
    ];
} 