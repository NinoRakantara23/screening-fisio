<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Assessment Pelatih — FootScreen Pro</title>
    <style>
        @page { margin: 34px 38px 50px; }

        body {
            margin: 0;
            color: #18261f;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.4;
        }

        .page-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -28px;
            height: 16px;
            border-top: 1px solid #d5e1d9;
            padding-top: 5px;
            color: #5f6f66;
            font-size: 8px;
        }

        .page-footer .num { float: right; }
        .page-footer .num:after { content: "Halaman " counter(page); }

        .masthead { width: 100%; border-collapse: collapse; border-bottom: 2px solid #12784a; }
        .masthead td { padding: 0 0 12px; vertical-align: bottom; }
        .title { color: #10231a; font-size: 20px; font-weight: bold; }
        .meta { color: #66756d; font-size: 8.5px; text-align: right; line-height: 1.6; }
        .meta b { color: #12784a; }

        .section { width: 100%; border-collapse: collapse; table-layout: fixed; }

        .section-title { margin-top: 22px; padding-bottom: 8px; color: #10231a; font-size: 12px; font-weight: bold; page-break-after: avoid; }
        .section-title .count { color: #7b8a82; font-size: 9px; font-weight: normal; }

        .section th {
            padding: 0 10px 6px 0;
            border-bottom: 1px solid #c9d6ce;
            color: #66756d;
            font-size: 8px;
            font-weight: normal;
            text-align: left;
        }

        .section td.cell {
            padding: 9px 10px 9px 0;
            border-bottom: 1px solid #e8eeea;
            vertical-align: top;
        }

        .section tbody tr { page-break-inside: avoid; }

        .name { font-weight: bold; }
        .num-cell { text-align: center; white-space: nowrap; }
        .score { font-size: 11px; font-weight: bold; }
        .score small { color: #5f6f66; font-size: 8px; font-weight: normal; }
        .muted { color: #8a978f; }

        .empty {
            margin-top: 18px;
            padding: 22px;
            border: 1px dashed #c9d8cf;
            color: #5f6f66;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="page-footer">
        FootScreen Pro · Laporan Assessment Pelatih
        <span class="num"></span>
    </div>

    <table class="masthead">
        <tr>
            <td><div class="title">Laporan Assessment Pelatih</div></td>
            <td class="meta">
                <b>FootScreen Pro</b><br>
                Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB<br>
                oleh {{ auth()->user()->nama }}
            </td>
        </tr>
    </table>

    @foreach ([['Assessment Mental', $mentalAssessments], ['Assessment Taktik', $taktikAssessments]] as [$title, $assessments])
        @if ($assessments->count())
            <div class="section-title">{{ $title }} <span class="count">&nbsp; {{ $assessments->count() }} penilaian</span></div>
            <table class="section">
                <thead>
                    <tr>
                        <th style="width:21%">Atlet</th>
                        <th style="width:19%">Tanggal</th>
                        <th style="width:13%; text-align:center">Rata-rata skor</th>
                        <th style="width:47%">Penilaian keseluruhan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($assessments as $assessment)
                        <tr>
                            <td class="cell name">{{ $assessment->athlete?->nama ?? $assessment->nama ?? '-' }}</td>
                            <td class="cell">{{ $assessment->tanggal_penilaian->translatedFormat('d M Y') }}<br><span class="muted">Pukul {{ $assessment->tanggal_penilaian->format('H:i') }}</span></td>
                            <td class="cell num-cell"><span class="skor">{{ number_format((float) $assessment->average_score, 2, ',', '') }}</span> <small>/ 5</small></td>
                            <td class="cell">{{ $assessment->penilaian_keseluruhan ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    @if (!$mentalAssessments->count() && !$taktikAssessments->count())
        <div class="empty">Belum ada assessment yang tercatat.</div>
    @endif
</body>

</html>
