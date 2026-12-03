<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>محضر لجنة إعدام الممتلكات</title>
    <style>
        body { font-family: xbriyaz, dejavusans, sans-serif; font-size: 11pt; direction: rtl; }
        h1 { text-align: center; font-size: 15pt; margin: 0 0 5mm; }
        h3 { font-size: 12pt; margin: 6mm 0 2mm; }
        p { margin: 0 0 3mm; line-height: 1.8; text-align: justify; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 0.3mm solid #000; padding: 1.2mm 1.5mm; text-align: center; vertical-align: middle; font-size: 9.5pt; }
        th { background: #e8e8e8; }
        td.r { text-align: right; }
        .sig td { border: none; width: 33%; text-align: right; padding: 2mm 1mm; font-size: 10pt; }
    </style>
</head>
<body>
    @include('recolement._entete')

    @php
        $case = fn (bool $v) => '<span style="font-family: dejavusans; font-size: 15pt;">' . ($v ? '&#9745;' : '&#9744;') . '</span>';
    @endphp

    <h1>محضر لجنة إعدام الممتلكات</h1>

    <p>
        عمًلا بالمقرر رقم {{ $reforme->decision_numero }} المؤرخ في {{ $dateDecision }}
        المتضمن تعيين لجنة إعدام الممتلكات (« {{ $reforme->nom }} »)، اجتمعت اللجنة
        بتاريخ {{ $dateReunion }} بمقر الغرفة، وقامت بمعاينة الممتلكات المبينة أدناه المصنفة «غير صالحة للاستعمال»،
        وبعد الفحص اتخذت القرارات التالية.
    </p>

    <h3>أعضاء اللجنة</h3>
    <table>
        <thead><tr><th>الصفة</th><th>الاسم واللقب</th><th>التوقيع</th></tr></thead>
        <tbody>
            @foreach ($membres as $i => $nom)
                <tr><td>{{ $i === 0 ? 'رئيس اللجنة' : 'عضو' }}</td><td>{{ $nom }}</td><td>&nbsp;</td></tr>
            @endforeach
        </tbody>
    </table>

    <h3>قائمة الممتلكات المعاينة</h3>
    <table>
        <thead>
            <tr>
                <th style="width:6%">رقم</th>
                <th>تسمية الممتلك</th>
                <th>رقم الجرد</th>
                <th>تاريخ الاقتناء</th>
                <th>القيمة (دج)</th>
                <th>قرار اللجنة</th>
                <th>ملاحظات</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $r)
                <tr>
                    <td>{{ $r['n'] }}</td>
                    <td class="r">{{ $r['designation'] }}</td>
                    <td>{{ $r['inventaire'] }}</td>
                    <td>{{ $r['date'] }}</td>
                    <td>{{ $r['valeur'] }}</td>
                    <td>{{ $r['decision'] }}</td>
                    <td class="r">{{ $r['remarque'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>خلاصة اللجنة</h3>
    <p>– عدد الممتلكات المعروضة على اللجنة : {{ $resume['total'] }}</p>
    <p>– الممتلكات التي وافقت اللجنة على إعدامها : {{ $resume['reformes'] }}</p>
    <p>– الممتلكات التي تقرر إبقاؤها : {{ $resume['refuses'] }}</p>

    <p>حرر هذا المحضر في {{ $dateRedaction }}، ووقع عليه أعضاء اللجنة، ورفع إلى مدير الغرفة للاطلاع واتخاذ ما يراه مناسبًا.</p>

    <h3>توقيعات أعضاء اللجنة</h3>
    <table class="sig">
        <tr>
            @foreach (['رئيس اللجنة', 'العضو الأول', 'العضو الثاني'] as $i => $titre)
                <td>
                    <strong>{{ $titre }}</strong><br>
                    الاسم واللقب : {{ $membres[$i] ?? '....................' }}<br>
                    التوقيع : ....................
                </td>
            @endforeach
        </tr>
    </table>

    <h3>تأشيرة مدير الغرفة</h3>
    <p>
        {!! $case(false) !!} اعتماد النتائج
        &nbsp; {!! $case(false) !!} طلب استكمال/تحقق
        &nbsp; {!! $case(false) !!} تشكيل لجنة جديدة
    </p>
    <p>ملاحظات المدير : ................................................</p>
    <table class="sig">
        <tr>
            <td>الاسم واللقب : {{ config('recolement.directeur') }}</td>
            <td>التاريخ : ……/……/……</td>
            <td>الإمضاء والختم</td>
        </tr>
    </table>
</body>
</html>