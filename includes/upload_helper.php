<?php
/**
 * Upload Helper Functions
 * Ensures upload directories exist and are accessible
 */

/**
 * Get upload directory path (works for both localhost and hosted)
 */
function getUploadDirectory($subdirectory = '') {
    // Try to get document root first (for hosted environments)
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? __DIR__ . '/..';
    
    // Remove trailing slashes
    $docRoot = rtrim($docRoot, '/\\');
    
    // Build upload path
    $uploadPath = $docRoot . '/uploads';
    if ($subdirectory) {
        $uploadPath .= '/' . trim($subdirectory, '/\\');
    }
    
    return $uploadPath . '/';
}

/**
 * Ensure upload directory exists and is writable
 * @param string $subdirectory Subdirectory within uploads (e.g., 'settlement_receipts')
 * @return array ['success' => bool, 'path' => string, 'message' => string]
 */
function ensureUploadDirectory($subdirectory = '') {
    $uploadDir = getUploadDirectory($subdirectory);
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            return [
                'success' => false,
                'path' => $uploadDir,
                'message' => 'Failed to create upload directory: ' . $uploadDir
            ];
        }
    }
    
    // Check if directory is writable
    if (!is_writable($uploadDir)) {
        // Try to make it writable
        if (!chmod($uploadDir, 0755)) {
            return [
                'success' => false,
                'path' => $uploadDir,
                'message' => 'Upload directory is not writable: ' . $uploadDir
            ];
        }
    }
    
    return [
        'success' => true,
        'path' => $uploadDir,
        'message' => 'Upload directory is ready'
    ];
}

/**
 * Get relative path from document root for database storage
 * @param string $fullPath Full file path
 * @return string Relative path (e.g., 'uploads/settlement_receipts/file.jpg')
 */
function getRelativeUploadPath($fullPath) {
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? __DIR__ . '/..';
    $docRoot = rtrim($docRoot, '/\\');
    $fullPath = str_replace('\\', '/', $fullPath);
    $docRoot = str_replace('\\', '/', $docRoot);
    
    if (strpos($fullPath, $docRoot) === 0) {
        return ltrim(substr($fullPath, strlen($docRoot)), '/');
    }
    
    // Fallback: extract path after 'uploads'
    if (preg_match('/uploads\/.*$/', $fullPath, $matches)) {
        return $matches[0];
    }
    
    return $fullPath;
}

