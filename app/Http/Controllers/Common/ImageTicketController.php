<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Ticket\Ticket_attachments;
use App\Services\ImageTicket;

class ImageTicketController extends Controller
{
    /** L'adresse signée n'est donnée que dans la page du ticket ; la connexion est exigée par la route. */
    public function show($id, $signature)
    {
        abort_unless(hash_equals(ImageTicket::signature($id), (string) $signature), 404);
        $piece = Ticket_attachments::find($id);
        $octets = $piece ? base64_decode((string) $piece->file) : '';
        $type = ImageTicket::type($octets);
        abort_unless($type, 404);

        return response($octets, 200, [
            'Content-Type'            => $type,
            'Content-Length'          => strlen($octets),
            'Cache-Control'           => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options'  => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }
}
