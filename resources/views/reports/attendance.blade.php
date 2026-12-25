<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $title }}</title>

    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
        }

        h2 {
            text-align: center;
            margin-bottom: 5px;
        }

        .school-info {
            text-align: center;
            margin-bottom: 15px;
            font-size: 9px;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #333;
            padding: 4px 6px;
            text-align: left;
        }

        th {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        .footer {
            margin-top: 20px;
            font-size: 8px;
            color: #777;
            text-align: right;
        }
    </style>
</head>

<body>
    <h2>{{ $title }}</h2>
    <div class="school-info">
        {{ $schoolName }} | Dicetak: {{ $generatedAt }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>Status</th>
                <th>Kedatangan</th>
                <th>Scan (WIB)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record['date'] }}</td>
                    <td>{{ $record['nis'] }}</td>
                    <td>{{ $record['student_name'] }}</td>
                    <td>{{ $record['class_name'] }}</td>
                    <td>{{ ucfirst($record['attendance_status']) }}</td>
                    <td>{{ $record['arrival_status'] !== 'na' ? ucfirst(str_replace('_', ' ', $record['arrival_status'])) : '-' }}
                    </td>
                    <td>{{ $record['scanned_at'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Total records: {{ count($records) }}</div>
</body>

</html>
