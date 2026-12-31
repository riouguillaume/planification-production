{{--
    Actions sur un type d'opération ou une catégorie RH. La suppression est
    confirmée (QA8) ; un élément utilisé est archivé (E16, C-42, LK1).
--}}
<div class="flex items-center justify-end gap-2">
    @if ($item->isArchived())
        <form method="POST" action="{{ route($routes.'.restore', $item) }}">
            @csrf
            <button type="submit" class="bouton bouton-secondaire bouton-compact"><x-icone nom="retablir" />Rétablir<span class="sr-only"> {{ $noun }} {{ $item->name }}</span></button>
        </form>
    @endif
    @include('settings.partials.row-actions', [
        'element' => $noun.' '.$item->name,
        'editUrl' => route($routes.'.edit', $item),
        'destroyUrl' => route($routes.'.destroy', $item),
        'confirm' => "Confirmer la suppression {$confirm} « {$item->name} » ?",
    ])
</div>
