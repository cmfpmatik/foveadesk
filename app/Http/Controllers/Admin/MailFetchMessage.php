<?php

namespace App\Http\Controllers\Admin;

use Fetch\Attachment;
use Fetch\Message;

/**
 * Mail lu sans etre marque "lu", et dont aucun encodage ne bloque la releve.
 */
class MailFetchMessage extends Message
{
    /**
     * Sujet decode, quel que soit son encodage.
     */
    public function getSubject()
    {
        $subject = (string) parent::getSubject();
        $text = '';
        foreach (imap_mime_header_decode($subject) ?: [] as $part) {
            $text .= self::toUtf8($part->text, $part->charset === 'default' ? '' : $part->charset);
        }

        return $text !== '' ? $text : $subject;
    }

    protected function processStructure($structure, $partIdentifier = null)
    {
        $parameters = self::getParametersFromStructure($structure);
        $subtype = strtolower($structure->subtype ?? '');

        if (isset($parameters['name']) || isset($parameters['filename']) || $subtype == 'rfc822') {
            $this->attachments[] = new Attachment($this, $structure, $partIdentifier);
        } elseif ($structure->type == 0 || $structure->type == 1) {
            $body = isset($partIdentifier)
                ? imap_fetchbody($this->imapStream, $this->uid, $partIdentifier, FT_UID | FT_PEEK)
                : imap_body($this->imapStream, $this->uid, FT_UID | FT_PEEK);
            if ($body === false) {
                throw new \RuntimeException('Lecture du mail impossible: '.imap_last_error());
            }
            $body = self::toUtf8(self::decode($body, $structure->encoding), $parameters['charset'] ?? '');

            if ($subtype === 'plain' || ($structure->type == 1 && $subtype !== 'alternative')) {
                $this->plaintextMessage = isset($this->plaintextMessage) ? $this->plaintextMessage.PHP_EOL.PHP_EOL : '';
                $this->plaintextMessage .= trim($body);
            } elseif ($subtype === 'html') {
                $this->htmlMessage = isset($this->htmlMessage) ? $this->htmlMessage.'<br><br>' : '';
                $this->htmlMessage .= $body;
            }
        }

        foreach ($structure->parts ?? [] as $index => $part) {
            $id = $index + 1;
            $this->processStructure($part, isset($partIdentifier) ? $partIdentifier.'.'.$id : $id);
        }
    }

    /**
     * Convertit en UTF-8 valide : mbstring, puis iconv, puis windows-1252 en dernier recours.
     */
    public static function toUtf8($text, $charset)
    {
        $charset = trim((string) $charset);
        if ($charset !== '' && strtolower($charset) !== 'utf-8') {
            try {
                return mb_scrub(mb_convert_encoding($text, 'UTF-8', $charset), 'UTF-8');
            } catch (\Throwable $e) {
                // encodage inconnu de mbstring
            }

            try {
                $converted = iconv($charset, 'UTF-8//TRANSLIT', $text);
                if ($converted !== false) {
                    return mb_scrub($converted, 'UTF-8');
                }
            } catch (\Throwable $e) {
                // encodage inconnu d'iconv aussi
            }
        }

        return mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
}
