<?php
declare(strict_types=1);

function gift_pdf(array $card): string
{
    $view = gift_present($card);
    $logo = gift_logo_raster();
    $pageWidth = 595.28;
    $pageHeight = 841.89;
    $center = $pageWidth / 2;
    $bounds = ['left' => 70.0, 'right' => $pageWidth - 70.0, 'top' => $pageHeight - 70.0, 'bottom' => 70.0];
    $room = $bounds['top'] - $bounds['bottom'];
    $measure = $bounds['right'] - $bounds['left'];

    $greetingSize = 14.0;
    $greetingLead = 20.0;
    $blocks = [];
    do {
        $blocks = gift_pdf_blocks($view, $measure, $greetingSize, $greetingLead, $logo);
        $height = gift_pdf_stack_height($blocks);
        if ($height <= $room || $greetingSize <= 10) {
            break;
        }
        $greetingSize -= 0.5;
        $greetingLead = max(13.0, $greetingLead - 0.7);
    } while (true);

    $height = gift_pdf_stack_height($blocks);
    $extra = max(0.0, $room - $height);
    $cursor = $bounds['top'] - $extra * 0.46;
    $stream = gift_pdf_paper($pageWidth, $pageHeight) . gift_pdf_frame($pageWidth, $pageHeight) . gift_pdf_draw($blocks, $center, $cursor);
    $title = ($view['english'] ? 'Gift card' : 'Gavekort') . ' - Valby Guitarskole';

    $xobject = $logo === null ? '' : ' /XObject << /Im1 9 0 R >>';
    $objects = [
        '<< /Type /Catalog /Pages 3 0 R >>',
        '<< /Title ' . gift_pdf_literal(gift_pdf_win($title)) . ' /Author (Valby Guitarskole) /Producer (Valby Guitarskole) >>',
        '<< /Type /Pages /Kids [4 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 3 0 R /MediaBox [0 0 ' . gift_pdf_num($pageWidth) . ' ' . gift_pdf_num($pageHeight) . '] /Contents 5 0 R /Resources << /Font << /F1 6 0 R /F2 7 0 R /F3 8 0 R >>' . $xobject . ' >> >>',
        gift_pdf_stream($stream),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
    ];
    if ($logo !== null) {
        $objects[] = gift_pdf_image($logo);
    }

    return gift_pdf_pack($objects);
}

function gift_pdf_blocks(array $view, float $measure, float $greetingSize, float $greetingLead, ?array $logo): array
{
    $text = $view['text'];
    $blocks = [];
    $add = static function (array $block) use (&$blocks): void {
        $blocks[] = $block;
    };
    $lines = static function (string $value, string $font, float $size, float $lead, float $measure, bool $muted = false, float $track = 0.0) use ($add): void {
        foreach (gift_pdf_wrap($value, $font, $size, $measure, $track) as $line) {
            $add(['type' => 'text', 'h' => $lead, 'font' => $font, 'size' => $size, 'text' => $line, 'track' => $track, 'muted' => $muted]);
        }
    };

    if ($view['used']) {
        $lines($text['used'], 'helvetica', 9, 13, $measure, true);
        $add(['type' => 'gap', 'h' => 16]);
    }
    if ($logo !== null) {
        $logoW = 236.0;
        $logoH = $logoW * ($logo['h'] / $logo['w']);
        $add(['type' => 'logo', 'h' => $logoH, 'w' => $logoW]);
        $add(['type' => 'gap', 'h' => 16]);
    } else {
        $add(['type' => 'text', 'h' => 14, 'font' => 'helvetica', 'size' => 9, 'text' => 'VALBY GUITARSKOLE', 'track' => 2.1, 'muted' => false]);
        $add(['type' => 'gap', 'h' => 12]);
    }
    $add(['type' => 'rule', 'h' => 1, 'w' => 72]);
    $add(['type' => 'gap', 'h' => 20]);

    $titleSize = 52.0;
    while ($titleSize > 34 && gift_pdf_width(gift_pdf_win($text['title']), 'timesi', $titleSize, 0) > $measure) {
        $titleSize -= 2;
    }
    $add(['type' => 'text', 'h' => $titleSize * 1.05, 'font' => 'timesi', 'size' => $titleSize, 'text' => $text['title'], 'track' => 0, 'muted' => false]);
    $add(['type' => 'gap', 'h' => 20]);
    if ($view['price'] !== '') {
        $lines($view['price'], 'times', 28, 34, $measure);
    }
    if ($view['course'] !== '') {
        $add(['type' => 'gap', 'h' => 4]);
        $lines($view['course'], 'times', 16, 21, $measure);
    }
    if ($view['recipient'] !== '') {
        $add(['type' => 'gap', 'h' => 24]);
        $add(['type' => 'text', 'h' => 12, 'font' => 'helvetica', 'size' => 8, 'text' => mb_strtoupper($text['for']), 'track' => 1.7, 'muted' => true]);
        $add(['type' => 'gap', 'h' => 7]);
        $lines($view['recipient'], 'times', 20, 26, $measure);
    }
    if ($view['greeting'] !== '') {
        $add(['type' => 'gap', 'h' => 14]);
        $paragraphs = preg_split("/\n+/u", str_replace(["\r\n", "\r"], "\n", $view['greeting'])) ?: [];
        $first = true;
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            if (!$first) {
                $add(['type' => 'gap', 'h' => 8]);
            }
            $lines($paragraph, 'timesi', $greetingSize, $greetingLead, min($measure, 390));
            $first = false;
        }
    }
    $add(['type' => 'gap', 'h' => 26]);
    $add(['type' => 'rule', 'h' => 1, 'w' => 72]);
    $add(['type' => 'gap', 'h' => 16]);
    $add(['type' => 'text', 'h' => 12, 'font' => 'helvetica', 'size' => 8, 'text' => mb_strtoupper($text['code']), 'track' => 1.8, 'muted' => true]);
    $add(['type' => 'gap', 'h' => 6]);
    $codeTrack = 2.6;
    while ($codeTrack > 0.4 && gift_pdf_width(gift_pdf_win($view['code']), 'helvetica', 12.5, $codeTrack) > $measure) {
        $codeTrack -= 0.3;
    }
    $add(['type' => 'text', 'h' => 16, 'font' => 'helvetica', 'size' => 12.5, 'text' => $view['code'], 'track' => $codeTrack, 'muted' => false]);
    $add(['type' => 'gap', 'h' => 26]);
    $lines($view['address'], 'helvetica', 9, 13, $measure, true);
    $lines($view['email'], 'helvetica', 9, 13, $measure, true);

    return $blocks;
}

function gift_pdf_stack_height(array $blocks): float
{
    $height = 0.0;
    foreach ($blocks as $block) {
        $height += (float) $block['h'];
    }

    return $height;
}

function gift_pdf_draw(array $blocks, float $center, float $cursor): string
{
    $out = '';
    foreach ($blocks as $block) {
        $top = $cursor;
        $bottom = $cursor - (float) $block['h'];
        $type = (string) $block['type'];
        if ($type === 'text') {
            $size = (float) $block['size'];
            $baseline = $bottom + max(1.5, ((float) $block['h'] - $size) * 0.28) + $size * 0.22;
            $out .= gift_pdf_text($center, $baseline, (string) $block['font'], $size, (string) $block['text'], (float) $block['track'], (bool) $block['muted']);
        } elseif ($type === 'rule') {
            $y = ($top + $bottom) / 2;
            $half = ((float) $block['w']) / 2;
            $out .= "0.102 0.102 0.102 RG\n0.7 w\n0 J\n"
                . gift_pdf_num($center - $half) . ' ' . gift_pdf_num($y) . ' m '
                . gift_pdf_num($center + $half) . ' ' . gift_pdf_num($y) . " l S\n";
        } elseif ($type === 'logo') {
            $width = (float) $block['w'];
            $height = (float) $block['h'];
            $out .= "q\n"
                . gift_pdf_num($width) . ' 0 0 ' . gift_pdf_num($height) . ' '
                . gift_pdf_num($center - $width / 2) . ' ' . gift_pdf_num($bottom) . " cm\n/Im1 Do\nQ\n";
        }
        $cursor = $bottom;
    }

    return $out;
}

function gift_pdf_paper(float $width, float $height): string
{
    return "1 1 1 rg\n0 0 " . gift_pdf_num($width) . ' ' . gift_pdf_num($height) . " re f\n";
}

function gift_pdf_frame(float $width, float $height): string
{
    $outer = 32.0;
    $inner = 39.0;

    return "0.102 0.102 0.102 RG\n0.8 w\n"
        . gift_pdf_num($outer) . ' ' . gift_pdf_num($outer) . ' ' . gift_pdf_num($width - $outer * 2) . ' ' . gift_pdf_num($height - $outer * 2) . " re S\n"
        . "0.55 w\n"
        . gift_pdf_num($inner) . ' ' . gift_pdf_num($inner) . ' ' . gift_pdf_num($width - $inner * 2) . ' ' . gift_pdf_num($height - $inner * 2) . " re S\n";
}

function gift_logo_raster(): ?array
{
    if (!function_exists('imagecreatefrompng') || !function_exists('imagecreatetruecolor')) {
        return null;
    }
    $path = dirname(__DIR__, 2) . '/public/logos/logo-forest-transparent-1800x480.png';
    if (!is_file($path)) {
        return null;
    }
    $source = imagecreatefrompng($path);
    if ($source === false) {
        return null;
    }
    $sourceWidth = imagesx($source);
    $sourceHeight = imagesy($source);
    if ($sourceWidth < 1 || $sourceHeight < 1) {
        return null;
    }
    $width = 900;
    $height = max(1, (int) round($width * $sourceHeight / $sourceWidth));
    $image = imagecreatetruecolor($width, $height);
    if ($image === false) {
        return null;
    }
    $white = imagecolorallocate($image, 255, 255, 255);
    if ($white === false) {
        return null;
    }
    imagealphablending($image, true);
    imagefilledrectangle($image, 0, 0, $width, $height, $white);
    imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);
    $rgb = '';
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $color = imagecolorat($image, $x, $y);
            $rgb .= chr(($color >> 16) & 255) . chr(($color >> 8) & 255) . chr($color & 255);
        }
    }

    return ['w' => $width, 'h' => $height, 'rgb' => $rgb];
}

function gift_pdf_image(array $logo): string
{
    $compressed = gzcompress($logo['rgb'], 6);
    $data = is_string($compressed) ? $compressed : $logo['rgb'];
    $filter = is_string($compressed) ? ' /Filter /FlateDecode' : '';

    return '<< /Type /XObject /Subtype /Image /Width ' . (int) $logo['w']
        . ' /Height ' . (int) $logo['h']
        . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Interpolate true'
        . $filter
        . ' /Length ' . strlen($data) . " >>\nstream\n" . $data . "\nendstream";
}

function gift_pdf_text(float $center, float $baseline, string $font, float $size, string $text, float $track, bool $muted): string
{
    $win = gift_pdf_win($text);
    if ($win === '') {
        return '';
    }
    $width = gift_pdf_width($win, $font, $size, $track);
    $x = $center - ($width - $track) / 2;
    $face = ['timesi' => '/F1', 'times' => '/F2', 'helvetica' => '/F3'][$font] ?? '/F3';
    $color = $muted ? '0.31 0.31 0.31 rg' : '0.102 0.102 0.102 rg';

    return "BT\n{$color}\n" . gift_pdf_num($track) . " Tc\n{$face} " . gift_pdf_num($size) . " Tf\n1 0 0 1 "
        . gift_pdf_num($x) . ' ' . gift_pdf_num($baseline) . " Tm\n" . gift_pdf_literal($win) . " Tj\nET\n";
}

function gift_pdf_wrap(string $text, string $font, float $size, float $maxWidth, float $track): array
{
    $text = trim(preg_replace('/[ \t]+/u', ' ', $text) ?? $text);
    if ($text === '') {
        return [];
    }
    $words = preg_split('/\s+/u', $text) ?: [];
    $lines = [];
    $current = '';
    foreach ($words as $word) {
        if ($word === '') {
            continue;
        }
        $candidate = $current === '' ? $word : $current . ' ' . $word;
        if ($current !== '' && gift_pdf_width(gift_pdf_win($candidate), $font, $size, $track) > $maxWidth) {
            $lines[] = $current;
            $current = $word;
            continue;
        }
        $current = $candidate;
    }
    if ($current !== '') {
        $lines[] = $current;
    }

    return $lines;
}

function gift_pdf_width(string $win, string $font, float $size, float $track): float
{
    $widths = gift_pdf_widths($font);
    $sum = 0;
    $length = strlen($win);
    for ($i = 0; $i < $length; $i++) {
        $sum += $widths[ord($win[$i])] ?? 500;
    }

    return $sum * $size / 1000 + $track * $length;
}

function gift_pdf_widths(string $font): array
{
    static $cache = [];
    if (isset($cache[$font])) {
        return $cache[$font];
    }
    $packed = [
        'helvetica' => 'ARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBFgEWARYBYwIsAiwDeQKbAL8BTQFNAYUCSAEWAU0BFgEWAiwCLAIsAiwCLAIsAiwCLAIsAiwBFgEWAkgCSAJIAiwD9wKbApsC0gLSApsCYwMKAtIBFgH0ApsCLANBAtIDCgKbAwoC0gKbAmMC0gKbA7ACmwKbAmMBFgEWARYB1QIsAU0CLAIsAfQCLAIsARYCLAIsAN4A3gH0AN4DQQIsAiwCLAIsAU0B9AEWAiwB9ALSAfQB9AH0AU4BBAFOAkgBXgIsAV4A3gIsAU0D6AIsAiwBTQPoApsBTQPoAV4CYwFeAV4A3gDeAU0BTQFeAiwD6AFNA+gB9AFNA7ABXgH0ApsBFgFNAiwCLAIsAiwBBAIsAU0C4QFyAiwCSAFNAuEBTQGQAkgBTQFNAU0CLAIZARYBTQFNAW0CLANCA0IDQgJjApsCmwKbApsCmwKbA+gC0gKbApsCmwKbARYBFgEWARYC0gLSAwoDCgMKAwoDCgJIAwoC0gLSAtIC0gKbApsCYwIsAiwCLAIsAiwCLAN5AfQCLAIsAiwCLAEWARYBFgEWAiwCLAIsAiwCLAIsAiwCSAJjAiwCLAIsAiwB9AIsAfQ=',
        'times' => 'APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6AU0BmAH0AfQDQQMKALQBTQFNAfQCNAD6AU0A+gEWAfQB9AH0AfQB9AH0AfQB9AH0AfQBFgEWAjQCNAI0AbwDmQLSApsCmwLSAmMCLALSAtIBTQGFAtICYwN5AtIC0gIsAtICmwIsAmMC0gLSA7AC0gLSAmMBTQEWAU0B1QH0AU0BvAH0AbwB9AG8AU0B9AH0ARYBFgH0ARYDCgH0AfQB9AH0AU0BhQEWAfQB9ALSAfQB9AG8AeAAyAHgAh0BXgH0AV4BTQH0AbwD6AH0AfQBTQPoAiwBTQN5AV4CYwFeAV4BTQFNAbwBvAFeAfQD6AFNA9QBhQFNAtIBXgG8AtIA+gFNAfQB9AH0AfQAyAH0AU0C+AEUAfQCNAFNAvgBTQGQAjQBLAEsAU0B9AHFAPoBTQEsATYB9ALuAu4C7gG8AtIC0gLSAtIC0gLSA3kCmwJjAmMCYwJjAU0BTQFNAU0C0gLSAtIC0gLSAtIC0gI0AtIC0gLSAtIC0gLSAiwB9AG8AbwBvAG8AbwBvAKbAbwBvAG8AbwBvAEWARYBFgEWAfQB9AH0AfQB9AH0AfQCNAH0AfQB9AH0AfQB9AH0AfQ=',
        'timesi' => 'APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6APoA+gD6AU0BpAH0AfQDQQMKANYBTQFNAfQCowD6AU0A+gEWAfQB9AH0AfQB9AH0AfQB9AH0AfQBTQFNAqMCowKjAfQDmAJjAmMCmwLSAmMCYwLSAtIBTQG8ApsCLANBApsC0gJjAtICYwH0AiwC0gJjA0ECYwIsAiwBhQEWAYUBpgH0AU0B9AH0AbwB9AG8ARYB9AH0ARYBFgG8ARYC0gH0AfQB9AH0AYUBhQEWAfQBvAKbAbwBvAGFAZABEwGQAh0BXgH0AV4BTQH0AiwDeQH0AfQBTQPoAfQBTQOwAV4CLAFeAV4BTQFNAiwCLAFeAfQDeQFNA9QBhQFNApsBXgGFAiwA+gGFAfQB9AH0AfQBEwH0AU0C+AEUAfQCowFNAvgBTQGQAqMBLAEsAU0B9AILAPoBTQEsATYB9ALuAu4C7gH0AmMCYwJjAmMCYwJjA3kCmwJjAmMCYwJjAU0BTQFNAU0C0gKbAtIC0gLSAtIC0gKjAtIC0gLSAtIC0gIsAmMB9AH0AfQB9AH0AfQB9AKbAbwBvAG8AbwBvAEWARYBFgEWAfQB9AH0AfQB9AH0AfQCowH0AfQB9AH0AfQBvAH0Abw=',
    ][$font] ?? '';
    $binary = base64_decode($packed, true);
    if (!is_string($binary) || strlen($binary) !== 512) {
        $cache[$font] = array_fill(0, 256, 500);

        return $cache[$font];
    }
    $unpacked = array_values(unpack('n*', $binary) ?: []);
    $cache[$font] = $unpacked;

    return $cache[$font];
}

function gift_pdf_win(string $text): string
{
    if ($text === '') {
        return '';
    }
    $clean = str_replace(
        ["\u{2014}", "\u{2013}", "\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{00A0}"],
        ['-', '-', "'", "'", '"', '"', ' '],
        $text
    );
    $out = iconv('UTF-8', 'Windows-1252//IGNORE', $clean);

    return is_string($out) ? $out : '';
}

function gift_pdf_literal(string $win): string
{
    $safe = '';
    $length = strlen($win);
    for ($i = 0; $i < $length; $i++) {
        $char = $win[$i];
        $code = ord($char);
        if ($char === '(' || $char === ')' || $char === '\\') {
            $safe .= '\\' . $char;
        } elseif ($code < 32 || $code > 126) {
            $safe .= sprintf('\\%03o', $code);
        } else {
            $safe .= $char;
        }
    }

    return '(' . $safe . ')';
}

function gift_pdf_num(float $number): string
{
    $formatted = rtrim(rtrim(sprintf('%.2f', $number), '0'), '.');
    if ($formatted === '' || $formatted === '-0') {
        return '0';
    }

    return $formatted;
}

function gift_pdf_stream(string $content): string
{
    if (!str_ends_with($content, "\n")) {
        $content .= "\n";
    }

    return '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . 'endstream';
}

function gift_pdf_pack(array $objects): string
{
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $count = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i < $count; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R /Info 2 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

    return $pdf;
}
