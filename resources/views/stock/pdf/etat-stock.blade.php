<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>حالة المخزون</title>
    @include('stock.pdf._style')
</head>
<body>
    @include('stock.pdf._entete', ['numeroDoc' => null, 'dateRedaction' => $dateRedaction])

    <h1>حالة المخزون</h1>
    <h2>
        المواد الاستهلاكية — الوضعية إلى غاية {{ $dateSituation }}
        @if ($categorie) — الصنف: {{ $categorie }} @endif
        @if ($sousSeuil) — المنتجات التي بلغت حد التنبيه فقط @endif
    </h2>

    <table class="liste">
        <thead>
            <tr>
                <th style="width: 6%;">رقم</th>
                <th style="width: 12%;">الرمز</th>
                <th>التسمية</th>
                <th style="width: 10%;">الوحدة</th>
                <th style="width: 10%;">الكمية</th>
                <th style="width: 15%;">متوسط التكلفة (دج)</th>
                <th style="width: 16%;">القيمة (دج)</th>
            </tr>
        </thead>
        <tbody>
            @php $i = 0; @endphp
            @forelse ($groupes as $g)
                <tr class="groupe"><td colspan="7">الصنف: {{ $g['categorie'] }}</td></tr>
                @foreach ($g['lignes'] as $l)
                    @php $i++; @endphp
                    <tr>
                        <td>{{ str_pad((string) $i, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $l['code'] }}</td>
                        <td class="r">{{ $l['designation'] }}</td>
                        <td>{{ $l['unite'] }}</td>
                        <td>{{ $l['stock'] }}{{ $l['sous_seuil'] ? ' *' : '' }}</td>
                        <td><span dir="ltr">{{ $l['cump_f'] }}</span></td>
                        <td><span dir="ltr">{{ $l['valeur_f'] }}</span></td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="6" class="r">مجموع الصنف</td>
                    <td><span dir="ltr">{{ $g['total'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7">لا توجد منتجات مطابقة.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="6" class="r">القيمة الإجمالية للمخزون ({{ $nombre }} منتج)</td>
                <td><span dir="ltr">{{ $total }}</span> دج</td>
            </tr>
        </tbody>
    </table>

    <p style="margin-top: 3mm; font-size: 9pt;">(*) الكمية في حدود حد التنبيه أو دونه — يجب إعادة التموين.</p>

    <table class="sig">
        <tr>
            <td>&nbsp;</td>
            <td>
                المسؤول<br>
                (الاسم واللقب والتوقيع)
                <div class="cadre">&nbsp;</div>
            </td>
        </tr>
    </table>
</body>
</html>