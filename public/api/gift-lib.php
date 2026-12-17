<?php
declare(strict_types=1);

require_once __DIR__ . '/enquiries-lib.php';
require_once __DIR__ . '/mail-lib.php';
require_once __DIR__ . '/mobilepay.php';
require_once __DIR__ . '/gift-pdf.php';

function gift_is_offer(string $offer): bool
{
    $name = strtolower(trim($offer));

    return $name === 'gavekort' || $name === 'gift card';
}

function gift_reference(int $id): string
{
    return 'GK-' . $id;
}

function gift_url(string $code): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'valbyguitarskole.dk';
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', $host) ?? 'valbyguitarskole.dk';

    return 'https://' . $host . '/gavekort/index.php?kode=' . rawurlencode($code);
}

function gift_pdf_url(string $code): string
{
    return gift_url($code) . '&pdf=1';
}

function gift_pdf_filename(array $card): string
{
    $english = ($card['language'] ?? '') === 'en';
    $code = preg_replace('/[^A-Za-z0-9-]/', '', (string) ($card['code'] ?? '')) ?? '';
    if ($code === '') {
        $code = 'gavekort';
    }

    return ($english ? 'Gift-card-' : 'Gavekort-') . $code . '.pdf';
}

function gift_text(bool $english): array
{
    if ($english) {
        return [
            'title' => 'Gift card',
            'for' => 'For',
            'code' => 'Code',
            'used' => 'This gift card has been used.',
            'missing' => 'This gift card could not be found.',
            'print' => 'Print',
            'pdf' => 'Download PDF',
            'open' => 'Open the gift card',
            'intro' => 'Here is the gift card. You can print it, or pass the link on.',
            'attached' => 'The gift card is also attached as a PDF.',
            'subject' => 'Your Valby Guitarskole gift card',
        ];
    }

    return [
        'title' => 'Gavekort',
        'for' => 'Til',
        'code' => 'Kode',
        'used' => 'Dette gavekort er brugt.',
        'missing' => 'Gavekortet blev ikke fundet.',
        'print' => 'Udskriv',
        'pdf' => 'Hent PDF',
        'open' => 'Åbn gavekortet',
        'intro' => 'Her er gavekortet. Du kan printe det, eller sende linket videre.',
        'attached' => 'Gavekortet ligger også vedhæftet som PDF.',
        'subject' => 'Dit gavekort fra Valby Guitarskole',
    ];
}

function gift_amount_parts(string $amount): array
{
    $amount = trim($amount);
    $pieces = preg_split('/\s*·\s*/u', $amount, 2) ?: [];
    if (count($pieces) === 2 && trim((string) $pieces[0]) !== '' && trim((string) $pieces[1]) !== '') {
        return ['course' => trim((string) $pieces[0]), 'price' => trim((string) $pieces[1])];
    }

    return ['course' => '', 'price' => $amount];
}

function gift_place(): array
{
    if (!function_exists('content_read')) {
        require_once __DIR__ . '/content-lib.php';
    }
    $content = content_read();
    $footer = is_array($content) ? ($content['footer'] ?? null) : null;
    $line1 = is_array($footer) ? trim((string) ($footer['address1'] ?? '')) : '';
    $line2 = is_array($footer) ? trim((string) ($footer['address2'] ?? '')) : '';
    $email = is_array($footer) ? trim((string) ($footer['email'] ?? '')) : '';
    if ($line1 === '') {
        $line1 = 'Eschrichtsvej 28';
    }
    if ($line2 === '') {
        $line2 = '2500 Valby';
    }
    if ($email === '') {
        $email = 'hej@valbyguitarskole.dk';
    }

    return ['address' => $line1 . ', ' . $line2, 'email' => $email];
}

function gift_present(array $card): array
{
    $english = ($card['language'] ?? '') === 'en';
    $parts = gift_amount_parts((string) ($card['amount'] ?? ''));
    $place = gift_place();

    return [
        'english' => $english,
        'text' => gift_text($english),
        'course' => $parts['course'],
        'price' => $parts['price'],
        'recipient' => trim((string) ($card['recipient'] ?? '')),
        'greeting' => trim((string) ($card['greeting'] ?? '')),
        'code' => trim((string) ($card['code'] ?? '')),
        'used' => ($card['status'] ?? '') === 'redeemed',
        'address' => $place['address'],
        'email' => $place['email'],
    ];
}

function gift_pin_curves(): array
{
    return [
        [[21.0, 3.0], [12.3, 3.0], [6.0, 10.2], [6.0, 19.6]],
        [[6.0, 19.6], [6.0, 30.0], [15.5, 38.0], [21.0, 39.0]],
        [[21.0, 39.0], [26.5, 38.0], [36.0, 30.0], [36.0, 19.6]],
        [[36.0, 19.6], [36.0, 10.2], [29.7, 3.0], [21.0, 3.0]],
    ];
}

function gift_pin_svg(): string
{
    return '<svg class="pin" viewBox="0 0 42 42" width="52" height="52" aria-hidden="true" focusable="false">'
        . '<path d="M21 3C12.3 3 6 10.2 6 19.6 6 30 15.5 38 21 39c5.5-1 15-9 15-19.4C36 10.2 29.7 3 21 3Z" fill="none" stroke="#173f37" stroke-width="1.35" stroke-linejoin="round" stroke-linecap="round"/>'
        . '<circle cx="21" cy="17.5" r="6.5" fill="none" stroke="#173f37" stroke-width="1.35"/>'
        . '</svg>';
}

function gift_pin_png(): string
{
    static $png = null;
    if ($png !== null) {
        return $png;
    }
    $png = '';
    if (!function_exists('imagecreatetruecolor')) {
        return $png;
    }

    $size = 312;
    $image = imagecreatetruecolor($size, $size);
    if ($image === false) {
        return $png;
    }
    $white = imagecolorallocate($image, 255, 255, 255);
    if ($white === false) {
        return $png;
    }
    imagefilledrectangle($image, 0, 0, $size, $size, $white);
    imagealphablending($image, false);

    $pad = 22.0;
    $unit = ($size - 2 * $pad) / 42;
    $segments = [];
    $add = static function (float $x1, float $y1, float $x2, float $y2) use (&$segments, $pad, $unit): void {
        $segments[] = [$pad + $x1 * $unit, $pad + $y1 * $unit, $pad + $x2 * $unit, $pad + $y2 * $unit];
    };
    $bezier = static function (float $t, array $curve): array {
        $u = 1 - $t;

        return [
            $u * $u * $u * $curve[0][0] + 3 * $u * $u * $t * $curve[1][0] + 3 * $u * $t * $t * $curve[2][0] + $t * $t * $t * $curve[3][0],
            $u * $u * $u * $curve[0][1] + 3 * $u * $u * $t * $curve[1][1] + 3 * $u * $t * $t * $curve[2][1] + $t * $t * $t * $curve[3][1],
        ];
    };
    foreach (gift_pin_curves() as $curve) {
        $previous = $bezier(0, $curve);
        for ($step = 1; $step <= 56; $step++) {
            $next = $bezier($step / 56, $curve);
            $add($previous[0], $previous[1], $next[0], $next[1]);
            $previous = $next;
        }
    }
    $previous = null;
    for ($step = 0; $step <= 120; $step++) {
        $angle = 2 * M_PI * $step / 120;
        $point = [21 + 6.5 * cos($angle), 17.5 + 6.5 * sin($angle)];
        if ($previous !== null) {
            $add($previous[0], $previous[1], $point[0], $point[1]);
        }
        $previous = $point;
    }

    $radius = 4.6;
    $reach = $radius + 1.3;
    $nearest = array_fill(0, $size * $size, $reach + 2);
    foreach ($segments as $segment) {
        [$x1, $y1, $x2, $y2] = $segment;
        $minX = max(0, (int) floor(min($x1, $x2) - $reach));
        $maxX = min($size - 1, (int) ceil(max($x1, $x2) + $reach));
        $minY = max(0, (int) floor(min($y1, $y2) - $reach));
        $maxY = min($size - 1, (int) ceil(max($y1, $y2) + $reach));
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $length = $dx * $dx + $dy * $dy;
        for ($y = $minY; $y <= $maxY; $y++) {
            for ($x = $minX; $x <= $maxX; $x++) {
                $px = $x + 0.5;
                $py = $y + 0.5;
                $t = $length > 0 ? (($px - $x1) * $dx + ($py - $y1) * $dy) / $length : 0.0;
                $t = max(0.0, min(1.0, $t));
                $ex = $px - ($x1 + $t * $dx);
                $ey = $py - ($y1 + $t * $dy);
                $distance = sqrt($ex * $ex + $ey * $ey);
                $index = $y * $size + $x;
                if ($distance < $nearest[$index]) {
                    $nearest[$index] = $distance;
                }
            }
        }
    }

    for ($index = 0, $count = $size * $size; $index < $count; $index++) {
        $distance = $nearest[$index];
        if ($distance >= $reach) {
            continue;
        }
        $coverage = $distance <= $radius - 1.1 ? 1.0 : max(0.0, ($reach - $distance) / ($reach - ($radius - 1.1)));
        $red = (int) round(255 + (23 - 255) * $coverage);
        $green = (int) round(255 + (63 - 255) * $coverage);
        $blue = (int) round(255 + (55 - 255) * $coverage);
        $color = imagecolorallocate($image, $red, $green, $blue);
        if ($color === false) {
            continue;
        }
        imagesetpixel($image, $index % $size, intdiv($index, $size), $color);
    }

    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();

    return $png;
}

function gift_payment_lines(): array
{
    $config = function_exists('content_config') ? content_config() : null;
    if (!is_array($config)) {
        return [];
    }

    $lines = [];
    $mobilepay = trim((string) ($config['mobilepay'] ?? ''));
    $reg = trim((string) ($config['bank_reg'] ?? ''));
    $account = trim((string) ($config['bank_account'] ?? ''));
    $name = trim((string) ($config['account_name'] ?? ''));
    if ($mobilepay !== '') {
        $lines[] = 'MobilePay: ' . $mobilepay;
    }
    if ($reg !== '' && $account !== '') {
        $bank = 'Bank: ';
        if ($name !== '') {
            $bank .= $name . ', ';
        }
        $lines[] = $bank . 'reg. ' . $reg . ' konto ' . $account;
    }

    return $lines;
}

function gift_order_reply(string $name, string $amount, string $recipient, string $language, int $id, bool $newsletter = false, bool $moms = false): array
{
    $reference = $id > 0 ? gift_reference($id) : '';
    $payment = gift_payment_lines();
    $english = $language === 'en';
    $safeName = mail_esc($name);
    $safeAmount = mail_esc($amount);
    $safeRecipient = mail_esc($recipient);

    if ($english) {
        $subject = 'Pay for your Valby Guitarskole gift card';
        $paragraphs = [
            'Hi ' . $safeName . ',',
            'Thank you for ordering a gift card of ' . $safeAmount . ' for ' . $safeRecipient . '.',
            'Pay ' . $safeAmount . ' by MobilePay or bank transfer.',
        ];
        if ($reference !== '') {
            $paragraphs[] = 'Write this reference in the payment message: <span style="color:#173f37;">' . mail_esc($reference) . '</span>';
        }
        $fallback = 'Reply to this email if you need the account details.';
        $closing = 'When the payment has arrived, we will email the gift card to this address so you can pass it on.';
        $newsletterLine = $newsletter ? 'You are also signed up for the newsletter.' : '';
    } else {
        $subject = 'Betal dit gavekort til Valby Guitarskole';
        $paragraphs = [
            'Hej ' . $safeName . ',',
            'Tak for din bestilling af et gavekort på ' . $safeAmount . ' til ' . $safeRecipient . '.',
            'Betal ' . $safeAmount . ' med MobilePay eller bankoverførsel.',
        ];
        if ($reference !== '') {
            $paragraphs[] = 'Skriv denne reference i beskeden: <span style="color:#173f37;">' . mail_esc($reference) . '</span>';
        }
        $fallback = 'Svar på denne mail, hvis du mangler kontonummeret.';
        $closing = 'Når betalingen er gået ind, sender vi gavekortet til denne e-mail, så du kan give det videre.';
        $newsletterLine = $newsletter ? 'Du er også tilmeldt nyhedsbrevet.' : '';
    }

    $body = mail_brand();
    foreach ($paragraphs as $paragraph) {
        $body .= mail_p($paragraph);
    }
    if ($payment !== []) {
        $last = count($payment) - 1;
        foreach ($payment as $index => $line) {
            $body .= mail_p(mail_esc($line), $index === $last ? '0 0 16px' : '0 0 6px');
        }
    } else {
        $body .= mail_p($fallback);
    }
    $body .= mobilepay_moms_html($amount, $moms, $english);
    if ($newsletterLine !== '') {
        $body .= mail_p($newsletterLine);
    }
    $body .= mail_p($closing) . mail_signoff($english);

    return [$subject, mail_shell($english ? 'en' : 'da', mail_card($body)), []];
}

function gift_by_code(string $code): ?array
{
    $statement = enquiries_pdo()->prepare('SELECT * FROM gift_cards WHERE code = :code');
    $statement->execute(['code' => $code]);
    $card = $statement->fetch();

    return is_array($card) ? $card : null;
}

function gift_issue(int $enquiryId): array
{
    $pdo = enquiries_pdo();
    $statement = $pdo->prepare('SELECT * FROM enquiries WHERE id = :id');
    $statement->execute(['id' => $enquiryId]);
    $enquiry = $statement->fetch();
    if (!is_array($enquiry) || !gift_is_offer((string) $enquiry['offer'])) {
        throw new InvalidArgumentException('Not a gift card order');
    }

    $existing = $pdo->prepare('SELECT * FROM gift_cards WHERE enquiry_id = :id');
    $existing->execute(['id' => $enquiryId]);
    $card = $existing->fetch();
    if (is_array($card)) {
        return $card;
    }

    $code = '';
    $insert = $pdo->prepare(
        'INSERT INTO gift_cards (enquiry_id, code, amount, buyer_name, buyer_email, recipient, greeting, language)
         VALUES (:enquiry_id, :code, :amount, :buyer_name, :buyer_email, :recipient, :greeting, :language)'
    );
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $code = gift_make_code();
        try {
            $insert->execute([
                'enquiry_id' => $enquiryId,
                'code' => $code,
                'amount' => $enquiry['student'],
                'buyer_name' => $enquiry['name'],
                'buyer_email' => $enquiry['email'],
                'recipient' => $enquiry['recipient'],
                'greeting' => $enquiry['greeting'],
                'language' => $enquiry['language'] === 'en' ? 'en' : 'da',
            ]);
            break;
        } catch (PDOException $error) {
            $duplicate = str_contains($error->getMessage(), '1062') || str_contains($error->getMessage(), 'Duplicate');
            if (!$duplicate || $attempt === 4) {
                throw $error;
            }
        }
    }

    $pdo->prepare("UPDATE enquiries SET status = 'booked' WHERE id = :id AND status <> 'closed'")
        ->execute(['id' => $enquiryId]);
    $created = gift_by_code($code);
    if ($created === null) {
        throw new RuntimeException('Gift card could not be read back');
    }

    return $created;
}

function gift_buyer_message(array $card): array
{
    $view = gift_present($card);
    $text = $view['text'];
    $english = $view['english'];
    $url = gift_url($view['code']);
    $pdfUrl = gift_pdf_url($view['code']);
    $sans = mail_sans();
    $serif = mail_serif();
    $pin = gift_pin_png();
    $preview = array_values(array_filter([
        $view['price'],
        $view['course'],
        $view['recipient'] !== '' ? mb_strtolower($text['for']) . ' ' . $view['recipient'] : '',
    ], static fn (string $part): bool => $part !== ''));

    $cardInner = '';
    if ($view['used']) {
        $cardInner .= gift_mail_center(mail_esc($text['used']), $sans, '11px', '1.4', '#4f4f4f', '0', 'normal');
    }
    if ($pin !== '') {
        $cardInner .= gift_mail_mark();
    }
    $cardInner .= gift_mail_center('VALBY GUITARSKOLE', $sans, '11px', '1.2', '#1a1a1a', '16px 0 0', 'normal', '0.28em');
    $cardInner .= gift_mail_rule(16);
    $cardInner .= gift_mail_center(mail_esc($text['title']), $serif, '46px', '1', '#1a1a1a', '18px 0 0', 'italic');
    if ($view['price'] !== '') {
        $cardInner .= gift_mail_center(mail_esc($view['price']), $serif, '30px', '1.15', '#1a1a1a', '22px 0 0', 'normal');
    }
    if ($view['course'] !== '') {
        $cardInner .= gift_mail_center(mail_esc($view['course']), $serif, '18px', '1.35', '#1a1a1a', '6px 0 0', 'normal');
    }
    if ($view['recipient'] !== '') {
        $cardInner .= gift_mail_center(mail_esc(mb_strtoupper($text['for'])), $sans, '11px', '1.2', '#4f4f4f', '26px 0 0', 'normal', '0.18em');
        $cardInner .= gift_mail_center(mail_esc($view['recipient']), $serif, '24px', '1.25', '#1a1a1a', '6px 0 0', 'normal');
    }
    if ($view['greeting'] !== '') {
        $cardInner .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" style="padding-top:16px;">'
            . mail_lines(
                $view['greeting'],
                'margin:6px 0 0;font-family:' . $serif . ';font-style:italic;font-size:18px;line-height:1.45;color:#1a1a1a;text-align:center;'
            )
            . '</td></tr></table>';
    }
    $cardInner .= gift_mail_rule(26);
    $cardInner .= gift_mail_center(mail_esc(mb_strtoupper($text['code'])), $sans, '10px', '1.2', '#4f4f4f', '16px 0 0', 'normal', '0.2em');
    $cardInner .= gift_mail_center(mail_esc($view['code']), $sans, '15px', '1.3', '#1a1a1a', '6px 0 0', 'normal', '0.28em');
    $cardInner .= gift_mail_center(mail_esc($view['address']), $sans, '12px', '1.5', '#4f4f4f', '24px 0 0', 'normal');
    $cardInner .= gift_mail_center(mail_esc($view['email']), $sans, '12px', '1.5', '#4f4f4f', '0', 'normal');

    $voucher = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="border:1px solid #1a1a1a;background-color:#ffffff;">'
        . '<tr><td bgcolor="#ffffff" style="padding:8px;background-color:#ffffff;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="border:1px solid #1a1a1a;background-color:#ffffff;">'
        . '<tr><td align="center" bgcolor="#ffffff" style="padding:36px 22px 32px;background-color:#ffffff;">' . $cardInner . '</td></tr>'
        . '</table></td></tr></table>';

    $body = '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#ffffff;">'
        . mail_esc(implode(', ', $preview)) . '</div>';
    $body .= '<p style="margin:0 0 22px;font-family:' . $sans . ';font-size:16px;line-height:1.6;color:#1a1a1a;">' . mail_esc($text['intro']) . '</p>';
    $body .= $voucher;
    $body .= '<p style="margin:22px 0 0;font-family:' . $sans . ';font-size:15px;line-height:1.6;color:#1a1a1a;">' . mail_esc($text['attached']) . '</p>';
    $body .= '<p style="margin:8px 0 0;font-family:' . $sans . ';font-size:15px;line-height:1.5;">'
        . '<a href="' . mail_esc($url) . '" style="color:#173f37;text-decoration:underline;">' . mail_esc($text['open']) . '</a>'
        . '<span style="color:#8a8a8a;"> &middot; </span>'
        . '<a href="' . mail_esc($pdfUrl) . '" style="color:#173f37;text-decoration:underline;">' . mail_esc($text['pdf']) . '</a>'
        . '</p>';
    $body .= mail_signoff($english);

    $inline = [];
    $signature = mail_signature_bytes();
    if ($signature !== '') {
        $inline[] = ['cid' => 'email-signature', 'data' => $signature];
    }
    if ($pin !== '') {
        $inline[] = ['cid' => 'gift-pin', 'data' => $pin];
    }

    return [
        'subject' => $text['subject'],
        'html' => mail_shell($english ? 'en' : 'da', $body, false),
        'inline' => $inline,
        'attachments' => [[
            'filename' => gift_pdf_filename($card),
            'type' => 'application/pdf',
            'data' => gift_pdf($card),
        ]],
    ];
}

function gift_mail_center(string $safeHtml, string $family, string $size, string $line, string $color, string $margin, string $style, string $tracking = '0'): string
{
    $pad = $tracking === '0' ? '' : 'padding-left:' . $tracking . ';';

    return '<p style="margin:' . $margin . ';font-family:' . $family . ';font-size:' . $size . ';line-height:' . $line . ';font-weight:400;font-style:' . $style . ';letter-spacing:' . $tracking . ';' . $pad . 'color:' . $color . ';text-align:center;">' . $safeHtml . '</p>';
}

function gift_mail_rule(int $marginTop): string
{
    return '<table role="presentation" align="center" width="72" cellpadding="0" cellspacing="0" border="0" style="margin:' . $marginTop . 'px auto 0;">'
        . '<tr><td height="1" bgcolor="#1a1a1a" style="font-size:0;line-height:0;height:1px;background-color:#1a1a1a;">&nbsp;</td></tr></table>';
}

function gift_mail_mark(): string
{
    $hair = '<table role="presentation" width="48" cellpadding="0" cellspacing="0" border="0"><tr><td height="1" bgcolor="#1a1a1a" style="font-size:0;line-height:0;height:1px;background-color:#1a1a1a;">&nbsp;</td></tr></table>';

    return '<table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto;">'
        . '<tr>'
        . '<td width="48" valign="top" style="padding-top:20px;">' . $hair . '</td>'
        . '<td width="16">&nbsp;</td>'
        . '<td valign="middle"><img src="cid:gift-pin" width="52" height="52" alt="" style="display:block;width:52px;height:52px;border:0;"></td>'
        . '<td width="16">&nbsp;</td>'
        . '<td width="48" valign="top" style="padding-top:20px;">' . $hair . '</td>'
        . '</tr></table>';
}

function gift_send(array $card): void
{
    $mail = mail_config();
    if ($mail === null) {
        throw new RuntimeException('Booking mail is not configured');
    }
    $message = gift_buyer_message($card);
    mail_send(
        (string) $card['buyer_email'],
        (string) $mail['from'],
        $message['subject'],
        $message['html'],
        false,
        'text/html',
        $message['inline'],
        $message['attachments']
    );
}

function gift_redeem(string $code): void
{
    $statement = enquiries_pdo()->prepare(
        "UPDATE gift_cards
         SET status = 'redeemed', redeemed_at = COALESCE(redeemed_at, NOW())
         WHERE code = :code AND status = 'issued'"
    );
    $statement->execute(['code' => $code]);
    if ($statement->rowCount() < 1 && gift_by_code($code) === null) {
        throw new InvalidArgumentException('Unknown gift card');
    }
}

function gift_make_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $length = strlen($alphabet);
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $alphabet[random_int(0, $length - 1)];
    }

    return 'VG-' . $code;
}
