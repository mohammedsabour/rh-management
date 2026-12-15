<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>طلب مواد استهلاكية وسند خروج</title>
    @include('stock.pdf._style')
</head>
<body>
    {{-- ===================== 1) الطلب : signé par le bénéficiaire ===================== --}}
    @include('stock.pdf._entete', ['numeroDoc' => $demande->numero, 'dateRedaction' => $dateDemande])

    <h1>طلب مواد استهلاكية</h1>
    @include('stock.pdf._codebarre', ['image' => $codeBarre, 'valeur' => $demande->barcode_value])

    <table class="infos">
        <tr>
            <td style="width: 50%;">المستفيد: <strong>{{ $beneficiaire }}</strong></td>
            <td>تاريخ الطلب: {{ $dateDemande }}</td>
        </tr>
    </table>

    <table class="liste">
        <thead>
            <tr>
                <th style="width: 8%;">رقم</th>
                <th>المنتج</th>
                <th style="width: 18%;">الوحدة</th>
                <th style="width: 18%;">الكمية المطلوبة</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lignesDemande as $l)
                <tr>
                    <td>{{ $l['n'] }}</td>
                    <td class="r">{{ $l['produit'] }}</td>
                    <td>{{ $l['unite'] }}</td>
                    <td>{{ $l['quantite'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($demande->observations)
        <p style="margin-top: 5mm;">ملاحظات: {{ $demande->observations }}</p>
    @endif

    <table class="sig">
        <tr>
            <td>
                توقيع المعني<br>
                ({{ $beneficiaire }})
                <div class="cadre">&nbsp;</div>
            </td>
            <td>&nbsp;</td>
        </tr>
    </table>

    {{-- ===================== 2) سند الخروج : un par livraison, signé par le responsable ===================== --}}
    @foreach ($pagesBons as $page)
        <pagebreak />

        @include('stock.pdf._entete', ['numeroDoc' => $page['bon']->numero, 'dateRedaction' => $page['dateRedaction']])

        <h1>سند خروج المخزون</h1>
        @include('stock.pdf._codebarre', ['image' => $page['codeBarre'], 'valeur' => $page['bon']->barcode_value])
        <h2>بناءً على الطلب رقم <span dir="ltr">{{ $demande->numero }}</span></h2>

        <table class="infos">
            <tr>
                <td style="width: 50%;">المستفيد: <strong>{{ $beneficiaire }}</strong></td>
                <td>تاريخ الخروج: {{ $page['dateRedaction'] }}</td>
            </tr>
        </table>

        <table class="liste">
            <thead>
                <tr>
                    <th style="width: 7%;">رقم</th>
                    <th>المنتج</th>
                    <th style="width: 12%;">الوحدة</th>
                    <th style="width: 12%;">الكمية المسلمة</th>
                    <th style="width: 16%;">سعر الوحدة (دج)</th>
                    <th style="width: 17%;">المبلغ (دج)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($page['lignes'] as $l)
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
                    <td><span dir="ltr">{{ $page['total'] }}</span> دج</td>
                </tr>
            </tbody>
        </table>

        <table class="sig">
            <tr>
                <td>
                    المسؤول<br>
                    (الاسم واللقب والتوقيع)
                    <div class="cadre">&nbsp;</div>
                </td>
                <td>&nbsp;</td>
            </tr>
        </table>
    @endforeach
</body>
</html>
