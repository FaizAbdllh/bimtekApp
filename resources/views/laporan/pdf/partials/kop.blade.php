@php
    $compact = $compact ?? false;
    $logoSize = $compact ? 48 : 62;
    $kementerianSize = $compact ? 9 : 10;
    $unitSize = $compact ? 11 : 13;
@endphp
<table style="width: 100%; border-collapse: collapse; margin-bottom: {{ $compact ? 12 : 18 }}px;">
    <tr>
        <td style="width: {{ $logoSize + 14 }}px; vertical-align: middle; padding: 0;">
            <img src="{{ public_path('images/logo-bbpmp.png') }}" alt="Logo" style="width: {{ $logoSize }}px; height: {{ $logoSize }}px;">
        </td>
        <td style="text-align: center; vertical-align: middle; padding: 0;">
            <div style="font-size: {{ $kementerianSize }}px; letter-spacing: 0.5px; color: #444; text-transform: uppercase;">Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi</div>
            <div style="font-size: {{ $unitSize }}px; font-weight: bold; letter-spacing: 0.5px; color: #111; text-transform: uppercase; margin-top: 3px; line-height: 1.3;">Balai Besar Penjaminan Mutu Pendidikan<br>Sumatera Barat</div>
        </td>
        <td style="width: {{ $logoSize + 14 }}px; padding: 0;"></td>
    </tr>
</table>
<div style="border-top: 3px solid #222; border-bottom: 1px solid #222; height: 2px; margin-bottom: {{ $compact ? 8 : 12 }}px;"></div>
