<?php

namespace App\Service;

class PhotoMetadataExtractor
{
    public function extract(string $path): array
    {
        $metadata = [
            'filesize' => is_file($path) ? filesize($path) : null,
            'mime' => is_file($path) ? mime_content_type($path) : null,
            'sha256' => is_file($path) ? hash_file('sha256', $path) : null,
        ];

        if (function_exists('exif_read_data') && is_file($path)) {
            try {
                $exif = @exif_read_data($path, null, true, false);
                if (is_array($exif)) {
                    $metadata['exif'] = $exif;
                }
            } catch (\Throwable) {
            }
        }

        return $metadata;
    }
}
