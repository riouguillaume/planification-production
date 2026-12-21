{{--
    Actions sur un type d'opération. La suppression est confirmée (QA8) ;
    au lot A elle est toujours réelle (QA4).
--}}
<div class="flex flex-wrap items-center justify-end gap-2">
    @if ($operationType->isArchived())
        <form method="POST" action="{{ route('settings.operation-types.restore', $operationType) }}">
            @csrf
            <button type="submit" class="bouton bouton-secondaire">Rétablir<span class="sr-only"> le type {{ $operationType->name }}</span></button>
        </form>
    @endif
    <a href="{{ route('settings.operation-types.edit', $operationType) }}" class="bouton bouton-secondaire">Modifier<span class="sr-only"> le type {{ $operationType->name }}</span></a>
    <form method="POST" action="{{ route('settings.operation-types.destroy', $operationType) }}"
        data-confirm="Confirmer la suppression du type d'opération « {{ $operationType->name }} » ?">
        @csrf
        @method('DELETE')
        <button type="submit" class="bouton bouton-destructif">Supprimer<span class="sr-only"> le type {{ $operationType->name }}</span></button>
    </form>
</div>
