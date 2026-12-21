{{-- Liste de types d'opérations (actifs ou archivés), triée par nom (QA10). --}}
<table class="tableau">
    <thead>
        <tr>
            <th scope="col">Nom</th>
            <th scope="col">Couleur</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
    </thead>
    <tbody>
        @forelse ($operationTypes as $operationType)
            <tr>
                <td>@include('settings.operation-types.partials.label', ['operationType' => $operationType])</td>
                <td class="whitespace-nowrap">{{ $operationType->color->label() }}</td>
                <td>@include('settings.operation-types.partials.actions', ['operationType' => $operationType])</td>
            </tr>
        @empty
            <tr>
                <td colspan="3">{{ $empty }}</td>
            </tr>
        @endforelse
    </tbody>
</table>
