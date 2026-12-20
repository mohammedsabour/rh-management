<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>سجل حركات المخزون</title>
    @include('stock.pdf._style')
</head>
<body>
    @include('stock.pdf._entete', ['numeroDoc' => null, 'dateRedaction' => $dateRedaction, 'largeur' => $largeur])

    <h1>سجل حركات المخزون</h1>
    <h2>{{ $periodeAr }}</h2>

    <table class="liste">
        <thead>
            <tr>
                <th style="width: 4%;">رقم</th>
                <th style="width: 12%;">التاريخ</th>
                <th>المنتج</th>
                <th style="width: 8%;">النوع</th>
                <th style="width: 7%;">دخول</th>
                <th style="width: 7%;">خروج</th>
                <th style="width: 10%;">تكلفة الوحدة (دج)</th>
                <th style="width: 11%;">القيمة (دج)</th>
                <th style="width: 7%;">الرصيد</th>
                <th style="width: 22%;">البيان</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mouvements as $m)
                <tr>
                    <td>{{ $m['n'] }}</td>
                    <td><span dir="ltr">{{ $m['date'] }}</span></td>
                    <td class="r">{{ $m['produit'] }}</td>
                    <td>{{ $m['type'] }}</td>
                    <td>{{ $m['entree'] }}</td>
                    <td>{{ $m['sortie'] }}</td>
                    <td><span dir="ltr">{{ $m['cout'] }}</span></td>
                    <td><span dir="ltr">{{ $m['valeur'] }}</span></td>
                    <td>{{ $m['solde'] }}</td>
                    <td class="r">{{ $m['motif'] }}</td>
                </tr>
            @empty
                <tr><td colspan="10">لا توجد حركات خلال هذه الفترة.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="7" class="r">مجموع قيمة الدخول</td>
                <td colspan="3"><span dir="ltr">{{ $totalEntrees }}</span> دج</td>
            </tr>
            <tr class="total">
                <td colspan="7" class="r">مجموع قيمة الخروج</td>
                <td colspan="3"><span dir="ltr">{{ $totalSorties }}</span> دج</td>
            </tr>
        </tbody>
    </table>

    @if (count($synthese))
        <pagebreak />
        @include('stock.pdf._entete', ['numeroDoc' => null, 'dateRedaction' => $dateRedaction, 'largeur' => $largeur])

        <h1>ملخص الحركات حسب المنتج</h1>
        <h2>{{ $periodeAr }}</h2>

        <table class="liste">
            <thead>
                <tr>
                    <th>الصنف</th>
                    <th>المنتج</th>
                    <th style="width: 7%;">الوحدة</th>
                    <th style="width: 9%;">مخزون أول الفترة</th>
                    <th style="width: 8%;">الدخول</th>
                    <th style="width: 8%;">الخروج</th>
                    <th style="width: 9%;">مخزون آخر الفترة</th>
                    <th style="width: 12%;">قيمة الدخول (دج)</th>
                    <th style="width: 12%;">قيمة الخروج (دج)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($synthese as $s)
                    <tr>
                        <td class="r">{{ $s['categorie'] }}</td>
                        <td class="r">{{ $s['produit'] }}</td>
                        <td>{{ $s['unite'] }}</td>
                        <td>{{ $s['debut'] }}</td>
                        <td>{{ $s['entrees'] }}</td>
                        <td>{{ $s['sorties'] }}</td>
                        <td>{{ $s['fin'] }}</td>
                        <td><span dir="ltr">{{ $s['valeur_entrees_f'] }}</span></td>
                        <td><span dir="ltr">{{ $s['valeur_sorties_f'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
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