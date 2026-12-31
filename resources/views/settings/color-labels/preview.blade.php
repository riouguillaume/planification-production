{{--
    Aperçu : poutrelle en volume et barre du planning,
    à la couleur et au nom saisis. Demande JavaScript (type-color.js), qui
    retire l'attribut hidden. Couleur par variables CSS (CSSOM), jamais par un
    attribut style (CSP, ADR 0008) ; ombres et reflets en noir et blanc
    translucides, valables pour toute couleur.
--}}
<aside class="apercu-type" aria-label="Aperçu" data-type-preview data-sample="{{ $sample }}" hidden>
    <div>
        <p class="apercu-type__titre">Aperçu en direct</p>
        <p class="apercu-type__couleur" data-color-caption></p>
    </div>

    <svg class="poutrelle" viewBox="0 0 316 292" aria-hidden="true" focusable="false">
        <path class="poutrelle__sol" d="M161.7 47L-98.1 197M196.3 67L-63.5 217M231 87L-28.8 237M265.6 107L5.8 257M300.3 127L40.5 277M334.9 147L75.1 297M369.5 167L109.7 317M161.7 47L404.2 187M127.1 67L369.5 207M92.4 87L334.9 227M57.8 107L300.3 247M23.1 127L265.6 267M-11.5 147L231 287M-46.1 167L196.3 307" />
        <path class="poutrelle__ombre-portee" d="M276 163L295.1 198L130.5 293L111.5 258z" />
        <g class="poutrelle__acier">
            <path d="M205 96L238.8 115.5L65.6 215.5L31.8 196zM250.9 122.5L284.7 142L111.5 242L77.7 222.5z" />
            <path d="M284.7 158L111.5 258L111.5 242L284.7 142zM250.9 122.5L77.7 222.5L77.7 158.5L250.9 58.5zM284.7 78L111.5 178L111.5 162L284.7 62z" />
            <path d="M205 16L284.7 62L111.5 162L31.8 116z" />
            <path d="M31.8 212L111.5 258L111.5 242L77.7 222.5L77.7 158.5L111.5 178L111.5 162L31.8 116L31.8 132L65.6 151.5L65.6 215.5L31.8 196z" />
        </g>
        {{-- Mêmes faces : flanc le plus sombre, bout intermédiaire, dessus éclairé. --}}
        <path class="poutrelle__flanc" d="M284.7 158L111.5 258L111.5 242L284.7 142zM77.7 158.5L111.5 178L250.9 97.5L250.9 122.5L77.7 222.5zM284.7 78L111.5 178L111.5 162L284.7 62z" />
        <path class="poutrelle__creux" d="M77.7 158.5L111.5 178L250.9 97.5L250.9 110.5L77.7 210.5z" />
        <path class="poutrelle__bout" d="M31.8 212L111.5 258L111.5 242L77.7 222.5L77.7 158.5L111.5 178L111.5 162L31.8 116L31.8 132L65.6 151.5L65.6 215.5L31.8 196z" />
        <path class="poutrelle__dessus" d="M205 16L284.7 62L111.5 162L31.8 116z" />
        <g class="poutrelle__percages">
            <ellipse cx="196.3" cy="41" rx="6.1" ry="3.5" />
            <ellipse cx="241.4" cy="67" rx="6.1" ry="3.5" />
            <ellipse cx="75.1" cy="111" rx="6.1" ry="3.5" />
            <ellipse cx="120.1" cy="137" rx="6.1" ry="3.5" />
        </g>
        <path class="poutrelle__aretes" d="M31.8 116L205 16L284.7 62L111.5 162zM31.8 116V132L65.6 151.5V215.5L31.8 196V212L111.5 258V242L77.7 222.5V158.5L111.5 178V162M111.5 178L284.7 78V62M111.5 242L284.7 142V158L111.5 258" />
    </svg>

    <div>
        <p class="apercu-type__legende">Dans le planning</p>
        <div class="apercu-planning">
            <div class="apercu-planning__jours" aria-hidden="true"><span>Lun.</span><span>Mar.</span><span>Mer.</span><span>Jeu.</span><span>Ven.</span></div>
            <div class="apercu-planning__ligne">
                <span class="apercu-planning__vide" data-color-empty>Choisissez une couleur</span>
                <span class="apercu-planning__barre" data-color-preview hidden><span class="etiquette-operation couleur-type" data-color-sample></span></span>
            </div>
            <div class="apercu-planning__ligne" aria-hidden="true"><span class="apercu-planning__autre"></span></div>
        </div>
        <p class="apercu-type__contraste" data-color-contrast></p>
    </div>
</aside>
