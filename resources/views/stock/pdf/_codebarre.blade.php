@if (! empty($image))
    <div style="text-align: center; margin: 0 0 4mm;">
        <img src="{{ $image }}" style="width: 105mm; height: 6mm;"><br>
        <span dir="ltr" style="font-size: 9pt; letter-spacing: 0.4pt;">{{ $valeur }}</span>
    </div>
@endif
