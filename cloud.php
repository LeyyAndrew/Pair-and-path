<?php
// Cloudinary helpers shared by every page that shows, uploads or deletes media.
// Credentials come from Render environment variables:
//   CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET

function cloud_env($k) {
    $v = getenv($k);
    if ($v === false || $v === '') $v = $_SERVER[$k] ?? ($_ENV[$k] ?? '');
    return trim((string)$v);
}

// Link for a stored file_name: full Cloudinary links pass through,
// old local file names keep pointing at the uploads/ folder.
function media_url($f) {
    $f = (string)$f;
    return preg_match('#^https?://#i', $f) ? $f : 'uploads/' . $f;
}

function cloud_ready() {
    return cloud_env('CLOUDINARY_CLOUD_NAME') !== '' && cloud_env('CLOUDINARY_API_KEY') !== '' && cloud_env('CLOUDINARY_API_SECRET') !== '';
}

// Uploads a temp file. Returns [true, secure_url] or [false, error message].
function cloud_upload($tmpPath, $origName) {
    if (!cloud_ready())               return [false, 'Cloudinary is not set up on the server (missing environment variables).'];
    if (!function_exists('curl_init')) return [false, 'The server is missing the cURL extension.'];

    $cloud  = cloud_env('CLOUDINARY_CLOUD_NAME');
    $key    = cloud_env('CLOUDINARY_API_KEY');
    $secret = cloud_env('CLOUDINARY_API_SECRET');
    $ts     = time();
    $folder = 'pair-and-path';
    $sig    = sha1("folder=$folder&timestamp=$ts" . $secret);   // params sorted A-Z, file excluded

    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $m = $fi ? finfo_file($fi, $tmpPath) : '';
        if ($fi) finfo_close($fi);
        if ($m) $mime = $m;
    }

    $ch = curl_init("https://api.cloudinary.com/v1_1/$cloud/auto/upload");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT        => 300,
        CURLOPT_POSTFIELDS     => [
            'file'      => new CURLFile($tmpPath, $mime, basename($origName)),
            'api_key'   => $key,
            'timestamp' => $ts,
            'folder'    => $folder,
            'signature' => $sig,
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res === false) return [false, 'Could not reach Cloudinary: ' . $err];
    $j = json_decode($res, true);
    if ($code !== 200 || empty($j['secure_url'])) {
        return [false, $j['error']['message'] ?? 'Cloudinary upload failed.'];
    }
    return [true, $j['secure_url']];
}

// Deletes a file from Cloudinary by its stored link. Returns true if removed.
function cloud_delete($url) {
    if (!cloud_ready() || !function_exists('curl_init')) return false;
    if (!preg_match('#^https?://res\.cloudinary\.com/[^/]+/(image|video|raw)/upload/(?:v\d+/)?(.+?)(?:\.[A-Za-z0-9]+)?$#', (string)$url, $m)) return false;
    $type = $m[1];
    $pid  = urldecode($m[2]);

    $cloud  = cloud_env('CLOUDINARY_CLOUD_NAME');
    $key    = cloud_env('CLOUDINARY_API_KEY');
    $secret = cloud_env('CLOUDINARY_API_SECRET');
    $ts  = time();
    $sig = sha1("invalidate=true&public_id=$pid&timestamp=$ts" . $secret);

    $ch = curl_init("https://api.cloudinary.com/v1_1/$cloud/$type/destroy");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_POSTFIELDS     => ['public_id' => $pid, 'timestamp' => $ts, 'api_key' => $key, 'signature' => $sig, 'invalidate' => 'true'],
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    $j = $res ? json_decode($res, true) : null;
    return is_array($j) && (($j['result'] ?? '') === 'ok');
}

// Makes sure uploads.file_name can hold a full link (needs ~150 characters).
function ensure_file_name_len($conn) {
    $r = $conn->query("SHOW COLUMNS FROM uploads LIKE 'file_name'");
    if ($r && ($c = $r->fetch_assoc()) && preg_match('/varchar\((\d+)\)/i', $c['Type'], $m) && (int)$m[1] < 400) {
        $conn->query("ALTER TABLE uploads MODIFY file_name VARCHAR(500) NOT NULL");
    }
}