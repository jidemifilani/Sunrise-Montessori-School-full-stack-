<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Visitors never see a raw PHP stack trace, even on an unexpected DB/API failure.
// Set APP_DEBUG=1 in .env during local development to see the real error instead.
function render_error_page(?Throwable $e = null) {
    if (!headers_sent()) http_response_code(500);
    $debug = env('APP_DEBUG', '0') === '1';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Something went wrong</title>'
       . '<style>body{font-family:sans-serif;background:#f7f6f2;color:#2b2b2b;display:flex;'
       . 'align-items:center;justify-content:center;min-height:100vh;margin:0;text-align:center;padding:20px}'
       . '.box{max-width:560px}h1{font-size:1.6rem;margin-bottom:.8rem}a{color:#1F3D2B}'
       . 'pre{text-align:left;background:#fff;border:1px solid #ddd;border-radius:6px;padding:1rem;'
       . 'overflow:auto;font-size:.8rem;margin-top:1.5rem}</style></head><body><div class="box">'
       . '<h1>Something went wrong</h1>'
       . '<p>We hit an unexpected error. Please try again, or contact the school if this keeps happening.</p>'
       . '<p><a href="/">Return to homepage</a></p>';
    if ($debug && $e) {
        echo '<pre>' . htmlspecialchars(get_class($e) . ': ' . $e->getMessage()
            . "\n" . $e->getFile() . ':' . $e->getLine()
            . "\n\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '</div></body></html>';
}

set_exception_handler(function (Throwable $e) {
    error_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    render_error_page($e);
    exit;
});

// Ordinary PHP warnings/notices are logged, not escalated to a crash — display_errors
// being off below already stops them leaking into page output.
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    error_log("PHP warning: $message in $file:$line");
    return true;
});

// Catches true fatals (out of memory, parse-time errors) that bypass both handlers above.
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('Fatal error: ' . $err['message'] . ' in ' . $err['file'] . ':' . $err['line']);
        if (!headers_sent()) render_error_page();
    }
});

ini_set('display_errors', '0');
error_reporting(E_ALL);