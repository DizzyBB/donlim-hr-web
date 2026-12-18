<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat - {{ $values['nama'] ?? 'Karyawan' }}</title>
    <style>
        @page {
            size: a4 {{ $orientation }};
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            overflow: hidden;
        }
        .canvas {
            position: relative;
            width: 100%;
            height: 100%;
            background: #ffffff;
        }
        .bg-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        .field-box {
            position: absolute;
            line-height: 1.25;
            word-wrap: break-word;
        }
    </style>
</head>
<body>
    <div class="canvas">
        @if ($backgroundDataUri)
            <img src="{{ $backgroundDataUri }}" class="bg-image" alt="Template">
        @endif

        @foreach ($fields as $field)
            @if (! empty($field['enabled']))
                @php
                    $key = $field['key'] ?? '';
                    $text = $values[$key] ?? ($field['sample'] ?? '');
                    $x = max(0, min(100, (float) ($field['x'] ?? 50)));
                    $y = max(0, min(100, (float) ($field['y'] ?? 50)));
                    $fontSize = max(8, min(72, (int) ($field['fontSize'] ?? 16)));
                    $fontWeight = ($field['fontWeight'] ?? 'normal') === 'bold' ? 'bold' : (($field['fontWeight'] ?? 'normal') === 'semibold' ? 'bold' : 'normal');
                    $color = $field['color'] ?? '#0F172A';
                    $align = in_array($field['align'] ?? 'center', ['left', 'center', 'right'], true) ? $field['align'] : 'center';

                    if ($align === 'center') {
                        $leftCss = ($x - 40) . '%';
                        $widthCss = '80%';
                    } elseif ($align === 'right') {
                        $leftCss = max(0, $x - 60) . '%';
                        $widthCss = '60%';
                    } else {
                        $leftCss = $x . '%';
                        $widthCss = (100 - $x) . '%';
                    }
                @endphp
                <div
                    class="field-box"
                    style="left: {{ $leftCss }}; top: {{ $y }}%; width: {{ $widthCss }}; font-size: {{ $fontSize }}px; font-weight: {{ $fontWeight }}; color: {{ $color }}; text-align: {{ $align }}; margin-top: -{{ round($fontSize * 0.65) }}px;"
                >
                    {{ $text }}
                </div>
            @endif
        @endforeach
    </div>
</body>
</html>
