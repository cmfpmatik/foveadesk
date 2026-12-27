<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

class FixUtf8Titles
{
    public function handle($request, Closure $next)
    {
        // Détection des titres MIME
        $rows = DB::table('ticket_thread')
            ->where('title', 'REGEXP', '^=\\?')
            ->select('id', 'title')
            ->get();

        foreach ($rows as $row) {
            $decoded = $this->decodeMimeHeader($row->title);

            // Si décodage OK → mise à jour
            if ($decoded !== false && $decoded !== $row->title) {
                DB::table('ticket_thread')
                    ->where('id', $row->id)
                    ->update(['title' => $decoded]);
            }
        }

        return $next($request);
    }

    private function decodeMimeHeader($str)
    {
        if (!preg_match('/^=\?.*\?=/', $str)) {
            return $str; // pas MIME
        }

        $elements = imap_mime_header_decode($str);
        if (!$elements) {
            return $str;
        }

        $out = '';
        foreach ($elements as $el) {
            $charset = strtoupper($el->charset);

            if ($charset === 'DEFAULT') {
                $out .= $el->text;
            } else {
                $out .= @iconv($charset, 'UTF-8//IGNORE', $el->text);
            }
        }

        return trim($out);
    }
}
