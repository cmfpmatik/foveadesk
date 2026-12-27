<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixUtf8Titles extends Command
{
    protected $signature = 'fix:utf8-titles';
    protected $description = 'Fix malformed MIME-encoded subject lines in ticket_thread.title';

    public function handle()
    {
        $this->info("Scanning for malformed MIME titles...");

        $rows = DB::table('ticket_thread')
            ->where('title', 'REGEXP', '^=\\?')
            ->select('id', 'title')
            ->get();

        $count = 0;

        foreach ($rows as $row) {
            $decoded = $this->decodeMime($row->title);

            if ($decoded && $decoded !== $row->title) {
                DB::table('ticket_thread')
                    ->where('id', $row->id)
                    ->update(['title' => $decoded]);

                $this->info("✔ Fixed ID {$row->id} → {$decoded}");
                $count++;
            }
        }

        $this->info("\nDone. Fixed {$count} titles.");
    }

    private function decodeMime($str)
    {
        $parts = imap_mime_header_decode($str);
        $clean = '';

        foreach ($parts as $p) {
            $clean .= iconv($p->charset, 'UTF-8//IGNORE', $p->text);
        }

        return trim($clean);
    }
}
