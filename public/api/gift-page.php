<?php
declare(strict_types=1);

function gift_card_document(?array $card): string
{
    $english = is_array($card) && (($card['language'] ?? '') === 'en');
    $text = gift_text($english);
    $view = is_array($card) ? gift_present($card) : null;
    $title = ($view === null ? ($english ? 'Gift card' : 'Gavekort') : $text['title']) . ' - Valby Guitarskole';
    $pdfHref = $view === null ? '' : 'index.php?kode=' . rawurlencode($view['code']) . '&pdf=1';

    ob_start();
    ?>
<!doctype html>
<html lang="<?= $english ? 'en' : 'da' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="color-scheme" content="light">
  <link rel="icon" href="/favicon.ico" sizes="any">
  <link rel="icon" type="image/svg+xml" href="/favicons/favicon.svg">
  <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon-180x180.png">
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,400;1,6..72,400&display=swap">
  <style>
    :root { color-scheme: light; }
    * { box-sizing: border-box; }
    html, body { margin: 0; background: #fff; color: #1a1a1a; }
    body {
      min-height: 100vh;
      font-family: "DM Sans", "Helvetica Neue", Helvetica, Arial, sans-serif;
      font-size: 16px;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
    }
    main {
      width: min(640px, calc(100% - 40px));
      margin: 56px auto 72px;
    }
    .sheet { border: 1px solid #1a1a1a; padding: 8px; background: #fff; }
    .frame { border: 1px solid #1a1a1a; padding: 52px 48px 40px; text-align: center; background: #fff; }
    .used {
      margin: 0 0 22px;
      font-size: 12px;
      letter-spacing: 0.04em;
      color: #4f4f4f;
    }
    .mark { display: flex; align-items: center; justify-content: center; gap: 18px; }
    .pin { display: block; width: 52px; height: 52px; }
    .hair { width: 56px; border-top: 1px solid #1a1a1a; transform: translateY(-8px); }
    .school {
      margin: 18px 0 0;
      padding-left: 0.32em;
      font-size: 11px;
      font-weight: 500;
      letter-spacing: 0.32em;
      text-transform: uppercase;
    }
    .rule { width: 72px; margin: 16px auto 0; border-top: 1px solid #1a1a1a; }
    h1 {
      margin: 18px 0 0;
      font-family: "Newsreader", "Iowan Old Style", Palatino, Georgia, serif;
      font-weight: 400;
      font-style: italic;
      font-size: clamp(48px, 11vw, 72px);
      line-height: 0.95;
      letter-spacing: -0.03em;
      text-wrap: balance;
    }
    .price {
      margin: 26px 0 0;
      font-family: "Newsreader", "Iowan Old Style", Palatino, Georgia, serif;
      font-size: clamp(28px, 5vw, 36px);
      line-height: 1.1;
      text-wrap: balance;
    }
    .course {
      margin: 6px 0 0;
      font-family: "Newsreader", "Iowan Old Style", Palatino, Georgia, serif;
      font-size: 18px;
      line-height: 1.35;
      text-wrap: balance;
    }
    .for {
      margin: 30px 0 0;
      padding-left: 0.2em;
      font-size: 11px;
      font-weight: 500;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      color: #4f4f4f;
    }
    .recipient {
      margin: 6px 0 0;
      font-family: "Newsreader", "Iowan Old Style", Palatino, Georgia, serif;
      font-size: clamp(22px, 4vw, 28px);
      line-height: 1.25;
      text-wrap: balance;
      overflow-wrap: break-word;
    }
    .greeting {
      margin: 18px auto 0;
      max-width: 34ch;
      font-family: "Newsreader", "Iowan Old Style", Palatino, Georgia, serif;
      font-style: italic;
      font-size: 20px;
      line-height: 1.45;
      text-wrap: balance;
    }
    .code-rule { margin-top: 32px; }
    .code-label {
      margin: 16px 0 0;
      padding-left: 0.22em;
      font-size: 10px;
      font-weight: 500;
      letter-spacing: 0.22em;
      text-transform: uppercase;
      color: #4f4f4f;
    }
    .code {
      margin: 6px 0 0;
      padding-left: 0.28em;
      font-size: 15px;
      font-weight: 500;
      letter-spacing: 0.28em;
    }
    .place {
      margin: 26px 0 0;
      font-size: 13px;
      line-height: 1.6;
      color: #4f4f4f;
    }
    .missing {
      margin: 12px 0;
      font-family: "Newsreader", "Iowan Old Style", Palatino, Georgia, serif;
      font-style: italic;
      font-size: 28px;
      line-height: 1.3;
    }
    .actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 28px; margin: 28px 0 0; }
    .actions a, .actions button {
      appearance: none;
      background: transparent;
      border: 0;
      border-bottom: 1px solid #173f37;
      padding: 0 0 3px;
      color: #173f37;
      font-family: "DM Sans", "Helvetica Neue", Helvetica, Arial, sans-serif;
      font-size: 12px;
      font-weight: 500;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      text-decoration: none;
      cursor: pointer;
    }
    .actions a:hover, .actions button:hover { color: #24574d; border-bottom-color: #24574d; }
    .actions a:focus-visible, .actions button:focus-visible { outline: 2px solid #173f37; outline-offset: 4px; }
    @media (max-width: 560px) {
      main { width: min(100% - 28px, 640px); margin: 28px auto 48px; }
      .frame { padding: 32px 18px 28px; }
      .hair { width: 28px; }
      .greeting { font-size: 18px; }
    }
    @page { size: A4 portrait; margin: 14mm; }
    @media print {
      body { background: #fff; }
      main { width: min(180mm, 100%); margin: 0 auto; }
      .sheet, .frame { break-inside: avoid; page-break-inside: avoid; }
      .actions { display: none !important; }
      .pin { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    }
  </style>
</head>
<body>
<main>
  <?php if ($view === null): ?>
    <article class="sheet">
      <div class="frame">
        <p class="missing"><?= htmlspecialchars($text['missing'], ENT_QUOTES, 'UTF-8') ?></p>
      </div>
    </article>
  <?php else: ?>
    <article class="sheet">
      <div class="frame">
        <?php if ($view['used']): ?>
          <p class="used"><?= htmlspecialchars($text['used'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <div class="mark">
          <span class="hair" aria-hidden="true"></span>
          <?= gift_pin_svg() ?>
          <span class="hair" aria-hidden="true"></span>
        </div>
        <p class="school">Valby Guitarskole</p>
        <div class="rule" aria-hidden="true"></div>
        <h1><?= htmlspecialchars($text['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($view['price'] !== ''): ?>
          <p class="price"><?= htmlspecialchars($view['price'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($view['course'] !== ''): ?>
          <p class="course"><?= htmlspecialchars($view['course'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($view['recipient'] !== ''): ?>
          <p class="for"><?= htmlspecialchars($text['for'], ENT_QUOTES, 'UTF-8') ?></p>
          <p class="recipient"><?= htmlspecialchars($view['recipient'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($view['greeting'] !== ''): ?>
          <p class="greeting"><?= nl2br(htmlspecialchars($view['greeting'], ENT_QUOTES, 'UTF-8'), false) ?></p>
        <?php endif; ?>
        <div class="rule code-rule" aria-hidden="true"></div>
        <p class="code-label"><?= htmlspecialchars($text['code'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="code" translate="no"><?= htmlspecialchars($view['code'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="place">
          <?= htmlspecialchars($view['address'], ENT_QUOTES, 'UTF-8') ?><br>
          <?= htmlspecialchars($view['email'], ENT_QUOTES, 'UTF-8') ?>
        </p>
      </div>
    </article>
    <p class="actions">
      <button type="button" onclick="window.print()"><?= htmlspecialchars($text['print'], ENT_QUOTES, 'UTF-8') ?></button>
      <a href="<?= htmlspecialchars($pdfHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($text['pdf'], ENT_QUOTES, 'UTF-8') ?></a>
    </p>
  <?php endif; ?>
</main>
</body>
</html>
    <?php

    return (string) ob_get_clean();
}
