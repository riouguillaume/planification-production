{{-- Formulaire d'une catégorie RH : $hrCategory, nul à la création. --}}
@include('settings.color-labels.editor', [
    'item' => $hrCategory ?? null,
    'routes' => 'settings.hr-categories',
    'placeholder' => 'Congés, Absence, Formation…',
    'nameHint' => '50 caractères au plus. Nom unique, même parmi les catégories archivées (casse, accents et espaces de début et de fin ignorés).',
    'colorHint' => 'Plusieurs catégories peuvent partager la même couleur.',
    'createLabel' => 'Créer la catégorie',
    'sample' => 'Nom de la catégorie',
    'notice' => App\Models\HrCategory::PRIVACY_NOTICE,
])
