{{-- En-tête d'un document Stock : image de l'attestation, n° du document et date --}}
<div style="border-bottom: 0.35mm solid #000; padding-bottom: 1mm; text-align: center;">
    <img src="{{ $entete }}" style="width: {{ $largeur ?? 170 }}mm;">
</div>

<table style="width: 100%; border-collapse: collapse; margin: 4mm 0 6mm; font-size: 12pt;">
    <tr>
        <td style="text-align: right; border: none; padding: 0;">@if (! empty($numeroDoc)) الـرقـم: <span dir="ltr">{{ $numeroDoc }}</span> @endif</td>
        <td style="text-align: left; border: none; padding: 0;">حرر بمستغانم في : {{ $dateRedaction }}</td>
    </tr>
</table>