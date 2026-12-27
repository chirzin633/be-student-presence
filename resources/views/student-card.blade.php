<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Kartu Pelajar</title>
    <style>
        @page {
            margin: 0;
            size: landscape;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            margin: 0;
            padding: 0;
        }

        .card-grid {
            padding: 10px;
        }

        .card {
            display: inline-block;
            vertical-align: top;
            margin: 0 8px 10px 0;
            width: 320px;
            height: 200px;
            border: 2px solid #1a56db;
            border-radius: 10px;
            overflow: hidden;
            page-break-inside: avoid;
            position: relative;
            background: #ffffff;
        }

        .card-header {
            background: #1a56db;
            color: #ffffff;
            padding: 6px 12px;
            height: 36px;
        }

        .card-header table,
        .card-body table {
            width: 100%;
            border-collapse: collapse;
        }

        .card-header img.logo {
            width: 28px;
            height: 28px;
        }

        .card-header .school-name {
            font-size: 11px;
            font-weight: bold;
            line-height: 1.2;
        }

        .card-body {
            padding: 10px 12px;
        }

        .card-photo {
            width: 80px;
            height: 100px;
            background: #e5e7eb;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            text-align: center;
            line-height: 100px;
            font-size: 8px;
            color: #6b7280;
            overflow: hidden;
        }

        .card-photo img {
            width: 80px;
            height: 100px;
            border-radius: 4px;
        }

        .card-info {
            font-size: 9px;
            line-height: 1.5;
        }

        .card-info .label {
            color: #6b7280;
            font-size: 7px;
            text-transform: uppercase;
        }

        .card-info .value {
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 4px;
        }

        .card-info .student-name {
            font-size: 12px;
            font-weight: bold;
            color: #1e3a5f;
            margin-bottom: 6px;
        }

        .card-barcode {
            position: absolute;
            bottom: 8px;
            right: 12px;
            text-align: center;
        }

        .card-barcode img {
            height: 30px;
        }

        .card-barcode .barcode-value {
            font-size: 6px;
            color: #374151;
            margin-top: 1px;
        }

        .card-footer {
            position: absolute;
            bottom: 4px;
            left: 12px;
            font-size: 6px;
            color: #9ca3af;
        }
    </style>
</head>

<body>
    @php
        $logoFullPath = !empty($schoolLogoPath) ? storage_path('app/public/' . $schoolLogoPath) : null;
        $hasLogo = $logoFullPath && is_file($logoFullPath);
    @endphp

    <div class="card-grid">
        @foreach ($students as $student)
            @php
                $photoFullPath = !empty($student['photo_path'])
                    ? storage_path('app/public/' . $student['photo_path'])
                    : null;
                $hasPhoto = $photoFullPath && is_file($photoFullPath);
            @endphp

            <div class="card">
                {{-- Header --}}
                <div class="card-header">
                    <table>
                        <tr>
                            @if ($hasLogo)
                                <td style="width: 36px; vertical-align: middle;">
                                    <img class="logo" src="{{ $logoFullPath }}" alt="Logo">
                                </td>
                            @endif
                            <td style="vertical-align: middle;">
                                <div class="school-name">{{ $schoolName }}</div>
                            </td>
                        </tr>
                    </table>
                </div>

                {{-- Body --}}
                <div class="card-body">
                    <table>
                        <tr>
                            <td style="width: 92px; vertical-align: top;">
                                <div class="card-photo">
                                    @if ($hasPhoto)
                                        <img src="{{ $photoFullPath }}" alt="Foto">
                                    @else
                                        FOTO
                                    @endif
                                </div>
                            </td>
                            <td style="vertical-align: top;">
                                <div class="card-info">
                                    <div class="student-name">{{ $student['full_name'] }}</div>

                                    <div class="label">NIS</div>
                                    <div class="value">{{ $student['nis'] }}</div>

                                    <div class="label">KELAS</div>
                                    <div class="value">{{ $student['class_name'] ?? '-' }}</div>

                                    <div class="label">TAHUN AJARAN</div>
                                    <div class="value">{{ $student['academic_year'] ?? '-' }}</div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>

                {{-- Barcode --}}
                @if (!empty($student['barcode_image']))
                    <div class="card-barcode">
                        <img src="{{ $student['barcode_image'] }}" alt="Barcode">
                        <div class="barcode-value">{{ $student['barcode_value'] }}</div>
                    </div>
                @endif

                {{-- Footer --}}
                <div class="card-footer">
                    Dicetak: {{ $generatedAt }}
                </div>
            </div>
        @endforeach
    </div>
</body>

</html>
