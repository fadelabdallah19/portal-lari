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
        return $this->buildPdf($this->contentStream($lines, $qrJpeg !== null), $qrJpeg);
    }

    /**
     * Render a single-page A4 e-ticket.
     *
     * @param  array{event: string, bib: string, participant: string, category: string, schedule: string, venue: string, rpc: string, status: string, status_label: string}  $ticket
     */
    public function renderTicket(array $ticket, string $qrJpeg): string
    {
        return $this->buildPdf($this->ticketContentStream($ticket), $qrJpeg);
    }

    private function buildPdf(string $content, ?string $qrJpeg): string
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

    /**
     * @param  array{event: string, bib: string, participant: string, category: string, schedule: string, venue: string, rpc: string, status: string, status_label: string}  $ticket
     */
    private function ticketContentStream(array $ticket): string
    {
        $navy = '0.11 0.16 0.30';
        $dark = '0.12 0.15 0.20';
        $muted = '0.42 0.46 0.54';
        $light = '0.95 0.96 0.98';
        $border = '0.85 0.87 0.90';
        $white = '1 1 1';

        $content = $this->strokeRect(30, 30, 535, 782, $border, 0.8);

        $content .= $this->fillRect(30, 700, 535, 112, $navy);
        $content .= $this->textAt(60, 772, 'E-TICKET', 24, true, $white);
        $content .= $this->textAt(60, 740, $this->fit($ticket['event'], 42), 16, true, $white);
        $content .= $this->textAt(60, 718, 'PORTAL LARI', 8, true, '0.72 0.78 0.90');

        $content .= $this->fillRect(50, 620, 495, 66, $light);
        $content .= $this->textAt(70, 666, 'NOMOR BIB', 9, true, $muted);
        $content .= $this->textAt(70, 632, $ticket['bib'], 24, true, $navy);
        $content .= $this->textAt(370, 666, 'KATEGORI', 9, true, $muted);
        $content .= $this->textAt(370, 632, $this->fit($ticket['category'], 22), 12, true, $dark);

        $rows = [
            ['PESERTA', $this->fit($ticket['participant'], 40), $dark],
            ['KATEGORI', $this->fit($ticket['category'], 40), $dark],
            ['TANGGAL', $ticket['schedule'], $dark],
            ['LOKASI', $this->fit($ticket['venue'], 44), $dark],
            ['RPC', $this->fit($ticket['rpc'], 44), $dark],
            ['STATUS', $ticket['status_label'], $this->statusColor($ticket['status'])],
        ];

        $y = 585;
        foreach ($rows as [$label, $value, $color]) {
            $content .= $this->textAt(70, $y, $label, 9, true, $muted);
            $content .= $this->textAt(180, $y, $value, 12, $label === 'STATUS', $color);
            $content .= $this->line(70, $y - 10, 545, $y - 10, $border, 0.5);
            $y -= 28;
        }

        $content .= $this->line(50, 420, 545, 420, $border, 0.8);

        $content .= $this->strokeRect(208, 200, 180, 180, $border, 0.8);
        $content .= "q\n164 0 0 164 216 208 cm\n/Im1 Do\nQ\n";
        $content .= $this->textAt(210, 170, 'Tunjukkan QR ini kepada petugas', 10, false, $muted);
        $content .= $this->textAt(210, 155, 'saat mengambil race pack.', 10, false, $muted);

        $content .= $this->line(50, 100, 545, 100, $border, 0.8);
        $content .= $this->textAt(50, 82, 'E-ticket resmi Portal Lari', 8, false, $muted);
        $content .= $this->textAt(430, 82, 'Simpan tiket ini dengan baik.', 8, false, $muted);

        return $content;
    }

    private function textAt(float $x, float $y, string $text, int $size, bool $bold, string $color): string
    {
        $font = $bold ? 'F2' : 'F1';

        return $color." rg\nBT\n/{$font} {$size} Tf\n1 0 0 1 "
            .$this->number($x).' '.$this->number($y)." Tm\n(".$this->escape($text).") Tj\nET\n";
    }

    private function fillRect(float $x, float $y, float $width, float $height, string $color): string
    {
        return $color." rg\n"
            .$this->number($x).' '.$this->number($y).' '.$this->number($width).' '.$this->number($height)
            ." re\nf\n";
    }

    private function strokeRect(float $x, float $y, float $width, float $height, string $color, float $lineWidth = 1): string
    {
        return $color." RG\n".$this->number($lineWidth)." w\n"
            .$this->number($x).' '.$this->number($y).' '.$this->number($width).' '.$this->number($height)
            ." re\nS\n";
    }

    private function line(float $x1, float $y1, float $x2, float $y2, string $color, float $lineWidth = 1): string
    {
        return $color." RG\n".$this->number($lineWidth)." w\n"
            .$this->number($x1).' '.$this->number($y1)." m\n"
            .$this->number($x2).' '.$this->number($y2)." l\nS\n";
    }

    private function statusColor(string $status): string
    {
        return match ($status) {
            'paid' => '0.05 0.50 0.25',
            'pending' => '0.75 0.45 0.05',
            'cancelled' => '0.75 0.15 0.15',
            default => '0.42 0.46 0.54',
        };
    }

    private function fit(string $value, int $maxLength): string
    {
        return mb_strlen($value) > $maxLength
            ? mb_substr($value, 0, $maxLength - 3).'...'
            : $value;
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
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
