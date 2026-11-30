<?php
/**
 * Pull Pillars of Wellness media from live into ABSPATH/media/{id}/{file}
 * so staging URLs keep /media/... paths (domain swap only).
 *
 * Browser (local/staging):
 *   /wp-content/themes/matrix-starter/scripts/pull-pillars-media-webroot.php?key=pull-pillars-media
 * Dry run:
 *   ...?key=pull-pillars-media&dry=1
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'pull-pillars-media') {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Forbidden\n";
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

@set_time_limit(0);

$dry = isset($_GET['dry']);
$fixperms = isset($_GET['fixperms']);
$urls = [
    'https://www.stpatricks.ie/media/3926/01.png',
    'https://www.stpatricks.ie/media/4179/02.png',
    'https://www.stpatricks.ie/media/3991/care-plan-details-arrow-up.svg',
    'https://www.stpatricks.ie/media/3921/01.png',
    'https://www.stpatricks.ie/media/3987/02.png',
    'https://www.stpatricks.ie/media/3923/03.png',
    'https://www.stpatricks.ie/media/3924/04.jpg',
    'https://www.stpatricks.ie/media/3925/05.png',
    'https://www.stpatricks.ie/media/4185/06.svg',
    'https://www.stpatricks.ie/media/4186/07.svg',
    'https://www.stpatricks.ie/media/4187/08.svg',
    'https://www.stpatricks.ie/media/4189/09.png',
    'https://www.stpatricks.ie/media/3930/01.png',
    'https://www.stpatricks.ie/media/3931/02.png',
    'https://www.stpatricks.ie/media/3932/03.png',
    'https://www.stpatricks.ie/media/3933/04.png',
    'https://www.stpatricks.ie/media/3934/05.png',
    'https://www.stpatricks.ie/media/3977/01.png',
    'https://www.stpatricks.ie/media/4191/02.jpg',
    'https://www.stpatricks.ie/media/3937/01.png',
    'https://www.stpatricks.ie/media/3988/02.png',
    'https://www.stpatricks.ie/media/3939/03.png',
    'https://www.stpatricks.ie/media/3940/04.png',
    'https://www.stpatricks.ie/media/3941/05.png',
    'https://www.stpatricks.ie/media/4192/06.png',
    'https://www.stpatricks.ie/media/3942/01.jpg',
    'https://www.stpatricks.ie/media/3943/02.png',
    'https://www.stpatricks.ie/media/3944/03.png',
    'https://www.stpatricks.ie/media/3945/04.png',
    'https://www.stpatricks.ie/media/3946/05.jpeg',
    'https://www.stpatricks.ie/media/3947/06.jpeg',
    'https://www.stpatricks.ie/media/3948/07.png',
    'https://www.stpatricks.ie/media/3949/08.png',
    'https://www.stpatricks.ie/media/3950/09.png',
    'https://www.stpatricks.ie/media/3951/10.png',
    'https://www.stpatricks.ie/media/3952/11.png',
    'https://www.stpatricks.ie/media/3953/12.jpg',
    'https://www.stpatricks.ie/media/3954/13.png',
    'https://www.stpatricks.ie/media/3955/14.jpeg',
    'https://www.stpatricks.ie/media/3956/15.jpeg',
    'https://www.stpatricks.ie/media/3957/16.png',
    'https://www.stpatricks.ie/media/3958/17.png',
    'https://www.stpatricks.ie/media/3959/18.png',
    'https://www.stpatricks.ie/media/3960/19.png',
    'https://www.stpatricks.ie/media/3961/20.png',
    'https://www.stpatricks.ie/media/3962/21.png',
    'https://www.stpatricks.ie/media/3963/22.png',
    'https://www.stpatricks.ie/media/3964/23.png',
    'https://www.stpatricks.ie/media/3965/24.png',
    'https://www.stpatricks.ie/media/3966/25.jpg',
    'https://www.stpatricks.ie/media/3967/26.png',
    'https://www.stpatricks.ie/media/3980/01.gif',
    'https://www.stpatricks.ie/media/3969/02.jpg',
    'https://www.stpatricks.ie/media/4193/03.jpg',
    'https://www.stpatricks.ie/media/3970/01.png',
    'https://www.stpatricks.ie/media/3971/02.png',
    'https://www.stpatricks.ie/media/3972/03.png',
    'https://www.stpatricks.ie/media/3973/01.png',
    'https://www.stpatricks.ie/media/3974/02.png',
    'https://www.stpatricks.ie/media/3979/03.png',
    'https://www.stpatricks.ie/media/3976/04.png',
    'https://www.stpatricks.ie/media/4194/05.png',
    'https://www.stpatricks.ie/media/4195/06.png',
    // SMS data-protection leaflet (Frankie Website Requirements #3)
    'https://www.stpatricks.ie/media/1777/data-protection-information-leaflet-spmhs-prompt-assessment-of-needs-service.pdf',
];

$ok = $skip = $fail = $perms = 0;
$base = trailingslashit(ABSPATH) . 'media';

echo $dry ? "DRY RUN\n" : ($fixperms ? "FIXPERMS\n" : "PULL\n");
echo 'dest=' . $base . "\n";
if (is_dir($base)) {
    echo 'base_perms=' . substr(sprintf('%o', fileperms($base)), -4)
        . ' owner=' . (function_exists('posix_getpwuid') ? (posix_getpwuid(fileowner($base))['name'] ?? fileowner($base)) : fileowner($base))
        . "\n";
}

foreach ($urls as $url) {
    $path = (string) parse_url($url, PHP_URL_PATH);
    if (! preg_match('#^/media/(\d+)/([^/]+)$#', $path, $m)) {
        echo "FAIL bad path $url\n";
        $fail++;
        continue;
    }
    $dir = $base . '/' . $m[1];
    $dest = $dir . '/' . $m[2];

    if ($fixperms) {
        if (! is_file($dest)) {
            echo "missing {$m[1]}/{$m[2]}\n";
            $fail++;
            continue;
        }
        if (! is_dir($dir)) {
            echo "FAIL no dir {$m[1]}\n";
            $fail++;
            continue;
        }
        @chmod($base, 0755);
        @chmod($dir, 0755);
        @chmod($dest, 0644);
        echo 'perm ' . $m[1] . '/' . $m[2]
            . ' dir=' . substr(sprintf('%o', fileperms($dir)), -4)
            . ' file=' . substr(sprintf('%o', fileperms($dest)), -4)
            . "\n";
        $perms++;
        continue;
    }

    if (is_file($dest) && filesize($dest) > 0) {
        echo "skip {$m[1]}/{$m[2]}\n";
        $skip++;
        continue;
    }
    if ($dry) {
        echo "would {$m[1]}/{$m[2]}\n";
        $ok++;
        continue;
    }
    if (! is_dir($dir) && ! wp_mkdir_p($dir)) {
        echo "FAIL mkdir {$m[1]}\n";
        $fail++;
        continue;
    }
    @chmod($base, 0755);
    @chmod($dir, 0755);
    $response = wp_remote_get($url, [
        'timeout' => 60,
        'redirection' => 5,
        'user-agent' => 'Mozilla/5.0 SPMHS-media-pull',
    ]);
    if (is_wp_error($response)) {
        echo 'FAIL ' . $m[1] . '/' . $m[2] . ': ' . $response->get_error_message() . "\n";
        $fail++;
        continue;
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    $body = (string) wp_remote_retrieve_body($response);
    if ($code !== 200 || $body === '') {
        echo "FAIL {$m[1]}/{$m[2]}: HTTP $code\n";
        $fail++;
        continue;
    }
    if (file_put_contents($dest, $body) === false) {
        echo "FAIL write {$m[1]}/{$m[2]}\n";
        $fail++;
        continue;
    }
    @chmod($dest, 0644);
    echo 'ok ' . $m[1] . '/' . $m[2] . ' (' . strlen($body) . ")\n";
    $ok++;
}

echo "DONE ok=$ok skip=$skip fail=$fail perms=$perms\n";
