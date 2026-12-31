{{--
    Planning des ressources humaines en PDF (spécification 002, section 20).
    Composé par dompdf (App\Services\Planning\PeopleSchedulePdf), jamais servi
    au navigateur : les styles en ligne n'y sont pas soumis à la CSP.

    L'en-tête et l'échelle des jours sont en position fixe : dompdf les répète
    sur chaque page. Un tableau par personne, aux mêmes largeurs de colonnes,
    pour qu'une personne ne soit pas coupée entre deux pages.
--}}
@use('App\Models\HrEntry')
@use('App\Support\HalfDay')
@use('App\Support\HexColor')
@use('App\Support\OrderLabel')
@php
    $slots = range($start, $end - 1);
    $nameWidth = $week ? 32 : 46;
    $slotWidth = $week ? 17.5 : 72;
    $weekend = fn (int $slot): bool => HalfDay::toDate($slot)->isWeekend();
    $items = collect($rows)->pluck('tracks')->flatten(2)->pluck('item');
    [$hrEntries, $operations] = $items->partition(fn ($item): bool => $item instanceof HrEntry);
    $types = $operations->pluck('operationType')->unique('id')->sortBy('name');
    $categories = $hrEntries->pluck('category')->unique('id')->sortBy('name');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Planning des ressources humaines – {{ $period }}</title>
    <style>
        @font-face { font-family: "Montserrat"; font-weight: 600; src: url("{{ $assets }}/Montserrat-SemiBold.ttf") format("truetype"); }
        @page { margin: {{ $week ? 39.2 : 41.2 }}mm 10mm 13mm; }
        body, div, p, table, th, td { margin: 0; padding: 0; } /* pas « * » : il annulerait les marges de @page */
        body { font-family: Helvetica, "DejaVu Sans"; font-size: {{ $week ? 7 : 9.5 }}pt; line-height: 1.2; color: #333333; }

        .entete { position: fixed; top: {{ $week ? -30.2 : -32.2 }}mm; left: 0; right: 0; }
        .entete-titre { width: 100%; border-collapse: collapse; border-bottom: 3px solid #EC6608; margin-bottom: 3mm; }
        .entete-titre td { vertical-align: middle; padding-bottom: 2.5mm; }
        .logo { width: 42mm; }
        .titre { font-family: Montserrat, "DejaVu Sans"; font-weight: 600; font-size: 14pt; color: #111111; }
        .periode { font-size: 10pt; margin-top: 1mm; }
        .generation { width: 34mm; text-align: right; font-size: 7.5pt; }

        table.grille { table-layout: fixed; border-collapse: collapse; width: {{ $nameWidth + $slotWidth * count($slots) }}mm; }
        .grille th, .grille td { border: 0.5pt solid #D1D5DB; }
        .grille .debut-jour { border-left: 1pt solid #6B7280; }
        .grille th { background: #F3F4F6; color: #111111; font-weight: bold; text-align: center; padding: 1mm 0; }
        .grille th.demi { font-weight: normal; font-size: {{ $week ? 6 : 8.5 }}pt; color: #333333; }
        .grille th.jour { font-size: {{ $week ? 8 : 10 }}pt; }

        .personne { page-break-inside: avoid; margin-top: -0.5pt; }
        .grille td { height: {{ $week ? 9 : 11 }}mm; vertical-align: middle; padding: 0.5mm; }
        .grille td.nom { font-weight: bold; font-size: {{ $week ? 8 : 10.5 }}pt; color: #111111; padding: 1mm 1.5mm; word-wrap: break-word; }
        .grille td.week-end { background: #F3F4F6; }

        .barre { border-left: 2.5pt solid; padding: 0.8mm 0.8mm 0.8mm 1.2mm; color: #111111; word-wrap: break-word; }
        .barre .of { font-weight: bold; }
        .rh { border: 1pt dashed; border-left-width: 2.5pt; }
        .suite { font-family: "DejaVu Sans"; font-size: 5pt; }

        .vide { padding: 8mm 0; text-align: center; font-size: 11pt; }
        .legende { margin-top: 4mm; font-size: 7.5pt; page-break-inside: avoid; }
        .legende span { margin-right: 4mm; }
        .pastille { display: inline-block; width: 2.6mm; height: 2.6mm; margin-right: 1mm; }
        .pastille-rh { width: 2.2mm; height: 2.2mm; border: 1pt dashed; }
    </style>
</head>
<body>
    <div class="entete">
        <table class="entete-titre">
            <tr>
                <td class="logo"><img src="{{ $assets }}/damsteel-logo.png" alt="DAMSTEEL" style="width: 36mm"></td>
                <td>
                    <div class="titre">Planning des ressources humaines</div>
                    <div class="periode">{{ $period }}@if ($onlyCompleted) – OF terminés @endif</div>
                </td>
                <td class="generation">Généré le {{ $generatedAt->format('d/m/Y') }}<br>à {{ $generatedAt->format('H:i') }}</td>
            </tr>
        </table>
        <table class="grille">
            <tr>
                <th rowspan="2" style="width: {{ $nameWidth }}mm">Personne</th>
                @foreach (array_chunk($slots, 2) as [$morning])
                    <th class="jour debut-jour" colspan="2" style="width: {{ 2 * $slotWidth }}mm">{{ ucfirst(HalfDay::toDate($morning)->locale('fr')->isoFormat($week ? 'ddd Do MMM' : 'dddd Do MMMM')) }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach ($slots as $slot)
                    <th class="demi {{ HalfDay::slot($slot) === HalfDay::MORNING ? 'debut-jour' : '' }}" style="width: {{ $slotWidth }}mm">{{ HalfDay::slot($slot) === HalfDay::MORNING ? 'Matin' : 'Après-midi' }}</th>
                @endforeach
            </tr>
        </table>
    </div>

    @forelse ($rows as $row)
        <table class="grille personne">
            @foreach ($row['tracks'] as $track)
                <tr>
                    @if ($loop->first)
                        <td class="nom" rowspan="{{ count($row['tracks']) }}" style="width: {{ $nameWidth }}mm">{{ $row['person']->fullName() }}</td>
                    @endif
                    @php
                        $bars = array_column($track, null, 'start');
                    @endphp
                    @for ($slot = $start; $slot < $end; $slot += $span)
                        @php
                            $bar = $bars[$slot] ?? null;
                            $span = $bar ? $bar['end'] - $slot : 1;
                        @endphp
                        <td colspan="{{ $span }}" style="width: {{ $span * $slotWidth }}mm" class="{{ HalfDay::slot($slot) === HalfDay::MORNING ? 'debut-jour' : '' }} {{ $weekend($slot) ? 'week-end' : '' }}">
                            @if ($bar)
                                @php
                                    $isHr = $bar['item'] instanceof HrEntry;
                                    $color = $isHr ? $bar['item']->category->color : $bar['item']->operationType->color;
                                    $order = $isHr ? null : $bar['item']->manufacturingOrder;
                                    $details = $isHr ? '' : implode("\u{A0}· ", OrderLabel::details($order->customer, $order->description));
                                @endphp
                                {{-- Entrée RH (LK6) : bord en pointillé, dompdf ne sait pas hachurer. --}}
                                <div class="barre {{ $isHr ? 'rh' : '' }}" style="border-color: {{ $color }}; background-color: {{ HexColor::tint($color) }}">
                                    @if ($bar['continues_before'])<span class="suite">◀</span>@endif
                                    <span class="of">{{ $isHr ? $bar['item']->category->name : $order->number }}</span>@if ($details !== '')&nbsp;· {{ $details }}@endif
                                    @if ($bar['continues_after'])<span class="suite">▶</span>@endif
                                </div>
                            @endif
                        </td>
                    @endfor
                </tr>
            @endforeach
        </table>
    @empty
        <p class="vide">Aucune affectation ni entrée RH sur cette période.</p>
    @endforelse

    @if ($rows !== [])
        <div class="legende">
            @foreach ($types as $type)
                <span><span class="pastille" style="margin-right: 1mm; background-color: {{ $type->color }}"></span>{{ $type->name }}</span>
            @endforeach
            @foreach ($categories as $category)
                <span><span class="pastille pastille-rh" style="margin-right: 1mm; border-color: {{ $category->color }}; background-color: {{ HexColor::tint($category->color) }}"></span>{{ $category->name }}</span>
            @endforeach
        </div>
    @endif
</body>
</html>
