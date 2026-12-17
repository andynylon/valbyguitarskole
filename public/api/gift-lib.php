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

function gift_cvr(): string
{
    return '34159718';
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
    $body .= mail_p('CVR ' . gift_cvr());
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
    $logo = mail_signature_bytes();
    $preview = array_values(array_filter([
        $view['price'],
        $view['course'],
        $view['recipient'] !== '' ? mb_strtolower($text['for']) . ' ' . $view['recipient'] : '',
    ], static fn (string $part): bool => $part !== ''));

    $cardInner = '';
    if ($view['used']) {
        $cardInner .= gift_mail_center(mail_esc($text['used']), $sans, '11px', '1.4', '#4f4f4f', '0', 'normal');
    }
    if ($logo !== '') {
        $cardInner .= '<p style="margin:0;text-align:center;line-height:0;font-size:0;"><img src="cid:email-signature" width="240" height="64" alt="Valby Guitarskole" style="display:inline-block;width:240px;max-width:88%;height:auto;border:0;"></p>';
    } else {
        $cardInner .= gift_mail_center('VALBY GUITARSKOLE', $sans, '11px', '1.2', '#1a1a1a', '0', 'normal', '0.28em');
    }
    $cardInner .= gift_mail_rule(18);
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
    return [
        'subject' => $text['subject'],
        'html' => mail_shell($english ? 'en' : 'da', $body),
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
