<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\ByteMatrix;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Encoder\QrCode;

class QrCodeService
{
    /**
     * Build an SVG QR code without requiring an image extension.
     */
    public function svg(string $payload, int $size = 240, int $margin = 4): string
    {
        $matrix = $this->matrix($payload);
        $modules = $matrix->getWidth();
        $totalModules = $modules + ($margin * 2);
        $moduleSize = $size / $totalModules;
        $rectangles = [];

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if (! $matrix->get($x, $y)) {
                    continue;
                }

                $rectangles[] = sprintf(
                    '<rect x="%.3F" y="%.3F" width="%.3F" height="%.3F"/>',
                    ($x + $margin) * $moduleSize,
                    ($y + $margin) * $moduleSize,
                    $moduleSize,
                    $moduleSize,
                );
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d" role="img" aria-label="QR tiket"><rect width="100%%" height="100%%" fill="#ffffff"/><g fill="#000000">%2$s</g></svg>',
            $size,
            implode('', $rectangles),
        );
    }

    /**
     * Build a JPEG QR code for embedding in a generated PDF.
     */
    public function jpeg(string $payload, int $size = 320, int $margin = 4): string
    {
        if ($size < 1) {
            throw new \InvalidArgumentException('QR image size must be greater than zero.');
        }

        $matrix = $this->matrix($payload);
        $modules = $matrix->getWidth();
        $totalModules = $modules + ($margin * 2);
        $moduleSize = $size / $totalModules;

        $image = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        if ($white === false || $black === false) {
            imagedestroy($image);

            throw new \RuntimeException('Unable to allocate QR image colors.');
        }

        imagefilledrectangle($image, 0, 0, $size, $size, $white);

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if (! $matrix->get($x, $y)) {
                    continue;
                }

                $left = (int) round(($x + $margin) * $moduleSize);
                $top = (int) round(($y + $margin) * $moduleSize);
                $right = (int) round(($x + $margin + 1) * $moduleSize) - 1;
                $bottom = (int) round(($y + $margin + 1) * $moduleSize) - 1;

                imagefilledrectangle($image, $left, $top, $right, $bottom, $black);
            }
        }

        ob_start();
        imagejpeg($image, null, 92);
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        return $contents;
    }

    private function matrix(string $payload): ByteMatrix
    {
        /** @var QrCode $qrCode */
        $qrCode = Encoder::encode($payload, ErrorCorrectionLevel::M(), 'UTF-8');

        return $qrCode->getMatrix();
    }
}
