{{-- Formulaire d'un type d'opération : $operationType, nul à la création. --}}
@include('settings.color-labels.editor', [
    'item' => $operationType ?? null,
    'routes' => 'settings.operation-types',
    'placeholder' => 'Soudure, Pliage, Contrôle…',
    'nameHint' => '50 caractères au plus. Nom unique, même parmi les types archivés (casse, accents et espaces de début et de fin ignorés).',
    'colorHint' => 'Plusieurs types peuvent partager la même couleur.',
    'createLabel' => 'Créer le type',
    'sample' => 'Nom du type',
])
