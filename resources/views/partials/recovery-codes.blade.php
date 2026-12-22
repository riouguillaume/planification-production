{{-- Liste des codes de secours, en police à chasse fixe pour éviter les confusions de caractères. --}}
<ul aria-label="Codes de secours" class="mb-6 grid grid-cols-1 gap-2 rounded-champ border border-bordure bg-fond-alt p-4 font-mono text-base sm:grid-cols-2">
    @foreach ($codes as $code)
        <li class="rounded-fin bg-fond px-3 py-2 text-center tracking-wide text-encre select-all"><code>{{ $code }}</code></li>
    @endforeach
</ul>
