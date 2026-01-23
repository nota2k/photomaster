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

                    // Extraire les métadonnées importantes
                    $metadata['camera'] = $this->extractCameraInfo($exif);
                    $metadata['settings'] = $this->extractSettings($exif);
                    $metadata['datetime'] = $this->extractDateTime($exif);
                    $metadata['dimensions'] = $this->extractDimensions($exif);
                }
            } catch (\Throwable) {
            }
        }

        return $metadata;
    }

    private function extractCameraInfo(array $exif): array
    {
        return [
            'make' => $exif['IFD0']['Make'] ?? $exif['Make'] ?? null,
            'model' => $exif['IFD0']['Model'] ?? $exif['Model'] ?? null,
            'lens' => $exif['EXIF']['LensModel'] ?? $exif['UndefinedTag:0xA434'] ?? null,
        ];
    }

    private function extractSettings(array $exif): array
    {
        $iso = $exif['EXIF']['ISOSpeedRatings'] ?? $exif['ISOSpeedRatings'] ?? null;
        $aperture = $exif['EXIF']['FNumber'] ?? $exif['COMPUTED']['ApertureFNumber'] ?? null;
        $shutter = $exif['EXIF']['ExposureTime'] ?? $exif['ExposureTime'] ?? null;
        $focal = $exif['EXIF']['FocalLength'] ?? $exif['FocalLength'] ?? null;

        // Formater les valeurs pour un affichage lisible
        $formattedAperture = $this->formatAperture($aperture);
        $formattedShutter = $this->formatShutterSpeed($shutter);
        $formattedFocal = $this->formatFocalLength($focal);

        return [
            'iso' => $iso ? 'ISO ' . $iso : null,
            'aperture' => $formattedAperture,
            'shutter_speed' => $formattedShutter,
            'focal_length' => $formattedFocal,
            'exposure_mode' => $exif['EXIF']['ExposureMode'] ?? null,
            'white_balance' => $exif['EXIF']['WhiteBalance'] ?? null,
            'flash' => $exif['EXIF']['Flash'] ?? null,
        ];
    }

    private function formatAperture($aperture): ?string
    {
        if (!$aperture) {
            return null;
        }

        // Si c'est déjà formaté (ex: "f/2.8")
        if (is_string($aperture) && str_starts_with($aperture, 'f/')) {
            return $aperture;
        }

        // Si c'est une fraction (ex: "28/10")
        if (is_string($aperture) && str_contains($aperture, '/')) {
            $parts = explode('/', $aperture);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1]) && $parts[1] != 0) {
                $value = round($parts[0] / $parts[1], 1);
                return 'f/' . $value;
            }
        }

        // Si c'est un nombre
        if (is_numeric($aperture)) {
            return 'f/' . round($aperture, 1);
        }

        return $aperture;
    }

    private function formatShutterSpeed($shutter): ?string
    {
        if (!$shutter) {
            return null;
        }

        // Si c'est une fraction (ex: "1/250")
        if (is_string($shutter) && str_contains($shutter, '/')) {
            $parts = explode('/', $shutter);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                // Si c'est déjà une fraction simple (1/X)
                if ($parts[0] == 1) {
                    return $shutter . 's';
                }
                // Calculer la valeur décimale
                $value = $parts[0] / $parts[1];
                if ($value < 1) {
                    return '1/' . round(1 / $value) . 's';
                }
                return round($value, 1) . 's';
            }
        }

        // Si c'est un nombre décimal
        if (is_numeric($shutter)) {
            $value = (float) $shutter;
            if ($value < 1) {
                return '1/' . round(1 / $value) . 's';
            }
            return round($value, 1) . 's';
        }

        return $shutter;
    }

    private function formatFocalLength($focal): ?string
    {
        if (!$focal) {
            return null;
        }

        // Si c'est une fraction (ex: "50/1")
        if (is_string($focal) && str_contains($focal, '/')) {
            $parts = explode('/', $focal);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1]) && $parts[1] != 0) {
                $value = round($parts[0] / $parts[1]);
                return $value . 'mm';
            }
        }

        // Si c'est un nombre
        if (is_numeric($focal)) {
            return round($focal) . 'mm';
        }

        // Si c'est déjà formaté
        if (is_string($focal) && str_ends_with($focal, 'mm')) {
            return $focal;
        }

        return $focal . 'mm';
    }

    private function extractDateTime(array $exif): ?string
    {
        return $exif['EXIF']['DateTimeOriginal']
            ?? $exif['IFD0']['DateTime']
            ?? $exif['DateTime']
            ?? null;
    }

    private function extractDimensions(array $exif): array
    {
        return [
            'width' => $exif['EXIF']['ExifImageWidth'] ?? $exif['COMPUTED']['Width'] ?? null,
            'height' => $exif['EXIF']['ExifImageLength'] ?? $exif['COMPUTED']['Height'] ?? null,
        ];
    }
}
