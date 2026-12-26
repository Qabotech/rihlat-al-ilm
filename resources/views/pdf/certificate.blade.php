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
    body { margin: 0; font-family: 'Cairo', sans-serif; color: #1d3e1e; line-height: 1.25; }
    .page { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: #fbf8ef; }
    .frame { position: absolute; top: 10mm; left: 10mm; right: 10mm; bottom: 10mm; border: 3mm solid #38783a; border-radius: 6mm; }
    .inner { position: absolute; top: 15mm; left: 15mm; right: 15mm; bottom: 15mm; border: 0.6mm solid #cfa81d; border-radius: 4mm; }
    .content { position: absolute; top: 21mm; left: 25mm; right: 25mm; text-align: center; }
    /* Emblem: concentric circles (no glyph needed, so no font dependency). */
    .badge { width: 15mm; height: 15mm; margin: 0 auto 1mm; border-radius: 7.5mm; background: #38783a; border: 0.8mm solid #f3b603; }
    .badge-dot { width: 6mm; height: 6mm; margin: 4.5mm auto 0; border-radius: 3mm; background: #f3b603; }
    .brand { font-size: 14pt; font-weight: bold; color: #38783a; }
    .tagline { font-size: 9.5pt; color: #386f86; margin-bottom: 3mm; }
    .title { font-size: 28pt; font-weight: bold; color: #cfa81d; margin: 0 0 2mm; }
    .presented { font-size: 12pt; color: #555; }
    .name { font-size: 26pt; font-weight: bold; color: #38783a; margin: 1mm 0; }
    .rule { width: 90mm; height: 0.6mm; background: #f3b603; margin: 1mm auto 3mm; }
    .for { font-size: 12pt; color: #555; }
    .course { font-size: 17pt; font-weight: bold; color: #1d3e1e; margin-top: 1mm; }
    .level { font-size: 11pt; color: #386f86; }
    .footer { position: absolute; left: 25mm; right: 25mm; bottom: 19mm; text-align: center; }
    .meta { font-size: 9.5pt; color: #444; }
    .terms { font-size: 8pt; color: #777; margin-top: 1mm; }
    .domain { font-size: 9pt; color: #38783a; font-weight: bold; margin-top: 0.5mm; }
</style>
</head>
<body>
<div class="page">
    <div class="frame"></div>
    <div class="inner"></div>

    <div class="content">
        <div class="badge"><div class="badge-dot"></div></div>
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
