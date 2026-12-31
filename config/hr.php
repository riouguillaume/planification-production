<?php

/*
|--------------------------------------------------------------------------
| Planning RH (spécification 002, section 21, LK12)
|--------------------------------------------------------------------------
|
| Durée de conservation des entrées RH (congés, absences, formations), en
| mois après leur dernier jour. Appliquée par la commande
| app:purge-hr-entries, qui refuse une valeur vide, nulle ou non entière.
|
*/

return [

    'entries_retention_months' => env('HR_ENTRIES_RETENTION_MONTHS', 18),

];
