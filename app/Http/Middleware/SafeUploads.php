<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Uploaded files end up in public/uploads, where the web server would run a .php file and a
 * browser would run the scripts in an .html or .svg file. So only known file types get in,
 * whichever form they come from.
 */
class SafeUploads
{
    const ALLOWED = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'ico', 'pdf', 'csv', 'txt', 'doc', 'docx', 'xls', 'xlsx', 'ods', 'odt', 'ppt', 'pptx', 'zip', 'mp3', 'mp4', 'wav', 'webm'];

    /** What the content must not be, whatever the name says. */
    const BAD_CONTENT = ['text/x-php', 'application/x-php', 'application/x-httpd-php', 'text/html', 'application/xhtml+xml', 'image/svg+xml', 'text/x-shellscript', 'application/x-dosexec'];

    public function handle(Request $request, Closure $next)
    {
        $files = $request->allFiles();
        $ok = true;
        array_walk_recursive($files, function ($file) use (&$ok) {
            if ($file instanceof UploadedFile && $file->isValid() && ! self::isSafe($file)) {
                $ok = false;
            }
        });
        if ($ok) {
            return $next($request);
        }

        $msg = __('lang_v1.file_type_not_allowed');
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => 0, 'msg' => $msg]);
        }

        return redirect()->back()->with('status', ['success' => 0, 'msg' => $msg]);
    }

    public static function isSafe(UploadedFile $file)
    {
        $parts = explode('.', strtolower(trim($file->getClientOriginalName(), " .\0")));
        $extension = count($parts) > 1 ? end($parts) : '';
        // photo.php.jpg: some web servers look at every part of the name
        foreach (array_slice($parts, 1) as $part) {
            if (preg_match('/^(php\d*|phtml|pht|phar|phps|cgi|pl|py|sh|asp|aspx|jsp|htaccess)$/', $part)) {
                return false;
            }
        }

        return in_array($extension, self::ALLOWED, true) && ! in_array($file->getMimeType(), self::BAD_CONTENT, true);
    }
}
