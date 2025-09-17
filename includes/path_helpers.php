<?php
// Lightweight helpers for building safe, portable web paths

/**
 * Build a relative IMG src for an event image stored in DB.
 * The DB may contain values like "../uploads/events/123.jpg".
 * We normalize to a relative URL that works from the current script location.
 */
function event_image_src_from_db($storedPath) {
    if (empty($storedPath)) return null;

    $fileName = basename($storedPath);
    if ($fileName === '' || $fileName === '.' || $fileName === '..') return null;
    
    // Resolve filesystem roots
    $projectRoot = dirname(__DIR__);
    $uploadsFs   = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'events' . DIRECTORY_SEPARATOR . $fileName;
    $adminFs     = $projectRoot . DIRECTORY_SEPARATOR . 'admin'   . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'events' . DIRECTORY_SEPARATOR . $fileName;

    // Compute root-relative base path like "/EFMS"
    $docRootFs = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $projFs    = str_replace('\\', '/', $projectRoot);
    $base      = substr($projFs, strlen($docRootFs));
    if ($base === false) { $base = ''; }
    $base = '/' . ltrim($base, '/'); // ensure leading slash or "/"
    if ($base === '//') { $base = '/'; }

    if (file_exists($uploadsFs)) {
        return rtrim($base, '/') . '/uploads/events/' . $fileName;
    }
    if (file_exists($adminFs)) {
        return rtrim($base, '/') . '/admin/uploads/events/' . $fileName;
    }
    // Default to uploads path
    return rtrim($base, '/') . '/uploads/events/' . $fileName;
}

/**
 * Resolve a filesystem path for existence checks from a normalized web src returned above.
 */
function event_image_filesystem_path($webSrc) {
    if (empty($webSrc)) return null;
    $projectRoot = dirname(__DIR__);
    $relative = str_replace(['\\'], ['/' ], $webSrc);

    // Determine base like "/EFMS"
    $docRootFs = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $projFs    = str_replace('\\', '/', $projectRoot);
    $base      = substr($projFs, strlen($docRootFs));
    if ($base === false) { $base = ''; }
    $base = '/' . ltrim($base, '/');
    if ($base === '//') { $base = '/'; }

    // Strip project base from web path if present
    if (strpos($relative, $base) === 0) {
        $relative = substr($relative, strlen($base));
    }
    $relative = ltrim($relative, '/');

    $candidates = [
        $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative),
        $projectRoot . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'events' . DIRECTORY_SEPARATOR . basename($relative),
        $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'events' . DIRECTORY_SEPARATOR . basename($relative),
    ];
    foreach ($candidates as $abs) { if (file_exists($abs)) return $abs; }
    return $candidates[0];
}


