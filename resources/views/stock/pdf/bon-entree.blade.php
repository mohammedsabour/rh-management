<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>سند دخول المخزون</title>
    @include('stock.pdf._style')
</head>
<body>
    @include('stock.pdf._entete', ['numeroDoc' => $numeroDoc, 'dateRedaction' => $dateRedaction])

    <h1>سند دخول المخزون</h1>
    @include('stock.pdf._codebarre', ['image' => $codeBarre, 'valeur' => $bon->barcode_value])
    <h2>مواد استهلاكية — {{ $typeAr }}</h2>

    <table class="infos">
        <tr>
            <td style="width: 50%;">رقم السند: <span dir="ltr">{{ $numeroDoc }}</span></td>
            <td>تاريخ الدخول: {{ $dateRedaction }}</td>
        </tr>
        <tr>
            <td>مرجع الوثيقة (وصل التسليم / الفاتورة): {{ $bon->reference_document ?: '………………' }}</td>
            <td>نوع الدخول: {{ $typeAr }}</td>
        </tr>
    </table>

    <table class="liste">
        <thead>
            <tr>
                <th style="width: 7%;">رقم</th>
                <th>المنتج</th>
                <th style="width: 12%;">الوحدة</th>
                <th style="width: 11%;">الكمية</th>
                <th style="width: 16%;">سعر الوحدة (دج)</th>
                <th style="width: 17%;">المبلغ (دج)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lignes as $l)
                <tr>
                    <td>{{ $l['n'] }}</td>
                    <td class="r">{{ $l['produit'] }}</td>
                    <td>{{ $l['unite'] }}</td>
                    <td>{{ $l['quantite'] }}</td>
                    <td><span dir="ltr">{{ $l['prix'] }}</span></td>
                    <td><span dir="ltr">{{ $l['montant'] }}</span></td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="5" class="r">المجموع</td>
                <td><span dir="ltr">{{ $total }}</span> دج</td>
            </tr>
        </tbody>
    </table>

    @if ($bon->observations)
        <p style="margin-top: 5mm;">ملاحظات: {{ $bon->observations }}</p>
    @endif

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
