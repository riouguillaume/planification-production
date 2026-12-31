{{--
    Liste d'éléments nommés et colorés (actifs ou archivés), triée par nom
    (QA10). $items, $empty, $noMatch, $routes, $icone, $noun (« le type »),
    $confirm (« du type d'opération »).
--}}
<table class="tableau tableau--liste" data-list-table>
    <thead>
        <tr>
            <th scope="col" data-sort aria-sort="ascending">Nom</th>
            <th scope="col" data-sort>Couleur</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $item)
            <tr data-search="{{ $item->name }}|{{ App\Support\HexColor::label($item->color) }}">
                <td>
                    {{-- Icône sur la couleur de l'élément ; le nom et la couleur sont écrits (DESIGN_SYSTEM.md § 7). --}}
                    <div class="flex items-center gap-3">
                        <x-pastille-couleur :couleur="$item->color" class="pastille-ligne"><x-icone :nom="$icone" /></x-pastille-couleur>
                        <span class="min-w-0 font-semibold break-words text-encre">{{ $item->name }}</span>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ App\Support\HexColor::label($item->color) }}</td>
                <td>@include('settings.color-labels.actions', ['item' => $item])</td>
            </tr>
        @empty
            <tr>
                <td colspan="3">{{ $empty }}</td>
            </tr>
        @endforelse
        <tr data-list-empty hidden>
            <td colspan="3">{{ $noMatch }}</td>
        </tr>
    </tbody>
</table>
