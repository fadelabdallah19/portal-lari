<?php

namespace App\Services;

class SimplePdfService
{
    /**
     * Render a single-page A4 PDF with optional JPEG QR code.
     *
     * @param  array<int, array{text: string, size?: int, bold?: bool}>  $lines
     */
    public function render(array $lines, ?string $qrJpeg = null): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';

        $resources = '<< /Font << /F1 4 0 R /F2 5 0 R >>';
        if ($qrJpeg !== null) {
            $resources .= ' /XObject << /Im1 7 0 R >>';
        }
        $resources .= ' >>';

        $objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources '.$resources.' /Contents 6 0 R >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $content = $this->contentStream($lines, $qrJpeg !== null);
        $objects[6] = '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";

        if ($qrJpeg !== null) {
            $size = getimagesizefromstring($qrJpeg);
            $width = $size[0] ?? 320;
            $height = $size[1] ?? 320;

            $objects[7] = '<< /Type /XObject /Subtype /Image /Width '.$width
                .' /Height '.$height
                .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '
                .strlen($qrJpeg)." >>\nstream\n".$qrJpeg."\nendstream";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n";
        $pdf .= '0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($number = 1; $number <= count($objects); $number++) {
            $pdf .= str_pad((string) ($offsets[$number] ?? 0), 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        $pdf .= 'trailer'."\n";
        $pdf .= '<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n";
        $pdf .= 'startxref'."\n";
        $pdf .= $xrefOffset."\n";
        $pdf .= '%%EOF';

        return $pdf;
    }

    /**
     * @param  array<int, array{text: string, size?: int, bold?: bool}>  $lines
     */
    private function contentStream(array $lines, bool $hasQr): string
    {
        $content = '';
        $y = 790;

        foreach ($lines as $line) {
            $size = $line['size'] ?? 11;
            $font = ($line['bold'] ?? false) ? 'F2' : 'F1';
            $text = $this->escape($line['text']);

            $content .= "BT\n/{$font} {$size} Tf\n50 {$y} Td\n({$text}) Tj\nET\n";
            $y -= (int) ceil($size * 1.55);
        }

        if ($hasQr) {
            $content .= "q\n220 0 0 220 50 120 cm\n/Im1 Do\nQ\n";
        }

        return $content;
    }

    private function escape(string $value): string
    {
        return str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\\(', '\\)', '', ' '],
            $value,
        );
    }
}
