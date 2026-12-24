{{-- Liste de types d'opérations (actifs ou archivés), triée par nom (QA10). --}}
<table class="tableau tableau--liste" data-list-table>
    <thead>
        <tr>
            <th scope="col" data-sort aria-sort="ascending">Nom</th>
            <th scope="col" data-sort>Couleur</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
    </thead>
    <tbody>
        @forelse ($operationTypes as $operationType)
            <tr data-search="{{ $operationType->name }}|{{ App\Support\HexColor::label($operationType->color) }}">
                <td>
                    {{-- Icône sur la couleur du type ; le nom et la couleur sont écrits (DESIGN_SYSTEM.md § 7). --}}
                    <div class="flex items-center gap-3">
                        <x-pastille-couleur :couleur="$operationType->color" class="pastille-ligne"><x-icone nom="type" /></x-pastille-couleur>
                        <span class="min-w-0 font-semibold break-words text-encre">{{ $operationType->name }}</span>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ App\Support\HexColor::label($operationType->color) }}</td>
                <td>@include('settings.operation-types.partials.actions', ['operationType' => $operationType])</td>
            </tr>
        @empty
            <tr>
                <td colspan="3">{{ $empty }}</td>
            </tr>
        @endforelse
        <tr data-list-empty hidden>
            <td colspan="3">Aucun type d'opération ne correspond à la recherche.</td>
        </tr>
    </tbody>
</table>
