{{--
    Branded certificate rendered by dompdf (CertificateService::render).
    Palette matches the SPA (ULI style): green #38783a, gold #f3b603/#cfa81d.
    Arabic strings arrive pre-shaped and in visual order, so the layout is
    centered text only, one line per block, with no reliance on dompdf bidi.
--}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<style>
    @font-face { font-family: 'Cairo'; font-weight: normal; src: url('{{ $fontRegular }}') format('truetype'); }
    @font-face { font-family: 'Cairo'; font-weight: bold; src: url('{{ $fontBold }}') format('truetype'); }
    @page { margin: 0; }
    body { margin: 0; font-family: 'Cairo', sans-serif; color: #1d3e1e; }
    .page { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: #fbf8ef; }
    .frame { position: absolute; top: 12mm; left: 12mm; right: 12mm; bottom: 12mm; border: 3mm solid #38783a; border-radius: 6mm; }
    .inner { position: absolute; top: 17mm; left: 17mm; right: 17mm; bottom: 17mm; border: 0.6mm solid #cfa81d; border-radius: 4mm; }
    .content { position: absolute; top: 26mm; left: 25mm; right: 25mm; text-align: center; }
    .badge { width: 22mm; height: 22mm; margin: 0 auto 2mm; border-radius: 11mm; background: #38783a; border: 1mm solid #f3b603; }
    .badge-star { color: #f3b603; font-size: 30pt; line-height: 22mm; font-weight: bold; }
    .brand { font-size: 15pt; font-weight: bold; color: #38783a; letter-spacing: 1px; }
    .tagline { font-size: 10pt; color: #386f86; margin-bottom: 5mm; }
    .title { font-size: 32pt; font-weight: bold; color: #cfa81d; margin: 1mm 0 3mm; }
    .presented { font-size: 13pt; color: #555; }
    .name { font-size: 30pt; font-weight: bold; color: #38783a; margin: 2mm 0; }
    .rule { width: 90mm; height: 0.6mm; background: #f3b603; margin: 1mm auto 4mm; }
    .for { font-size: 13pt; color: #555; }
    .course { font-size: 19pt; font-weight: bold; color: #1d3e1e; margin-top: 1mm; }
    .level { font-size: 12pt; color: #386f86; }
    .footer { position: absolute; left: 25mm; right: 25mm; bottom: 24mm; text-align: center; }
    .meta { font-size: 10pt; color: #444; }
    .terms { font-size: 8.5pt; color: #777; margin-top: 2mm; }
    .domain { font-size: 9pt; color: #38783a; font-weight: bold; margin-top: 1mm; }
</style>
</head>
<body>
<div class="page">
    <div class="frame"></div>
    <div class="inner"></div>

    <div class="content">
        <div class="badge"><div class="badge-star">&#9733;</div></div>
        <div class="brand">{{ $brand }}</div>
        <div class="tagline">{{ $tagline }}</div>
        <div class="title">{{ $title }}</div>
        <div class="presented">{{ $presentedTo }}</div>
        <div class="name">{{ $childName }}</div>
        <div class="rule"></div>
        <div class="for">{{ $forCompleting }}</div>
        <div class="course">{{ $courseTitle }}</div>
        @if ($levelTitle)
            <div class="level">{{ $levelTitle }}</div>
        @endif
    </div>

    <div class="footer">
        <div class="meta">{{ implode('  ·  ', $metaParts) }}</div>
        <div class="terms">{{ $termsLine }}</div>
        <div class="domain">{{ $domain }}</div>
    </div>
</div>
</body>
</html>
