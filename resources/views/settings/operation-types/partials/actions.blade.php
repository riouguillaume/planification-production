{{--
    Actions sur un type d'opération. La suppression est confirmée (QA8) ; un
    type utilisé par des opérations est archivé (E16, C-42).
--}}
<div class="flex items-center justify-end gap-2">
    @if ($operationType->isArchived())
        <form method="POST" action="{{ route('settings.operation-types.restore', $operationType) }}">
            @csrf
            <button type="submit" class="bouton bouton-secondaire bouton-compact"><x-icone nom="retablir" />Rétablir<span class="sr-only"> le type {{ $operationType->name }}</span></button>
        </form>
    @endif
    @include('settings.partials.row-actions', [
        'element' => 'le type '.$operationType->name,
        'editUrl' => route('settings.operation-types.edit', $operationType),
        'destroyUrl' => route('settings.operation-types.destroy', $operationType),
        'confirm' => "Confirmer la suppression du type d'opération « {$operationType->name} » ?",
    ])
</div>
