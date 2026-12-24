<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Couleur d'un type d'opération : de la clé de palette à « #RRGGBB »
 * (ADR 0016). Les huit clés prennent exactement la teinte affichée jusque-là.
 *
 * MySQL valide chaque ALTER TABLE aussitôt : une migration interrompue peut
 * être relancée, les valeurs déjà converties étant acceptées. Une valeur
 * inconnue arrête tout avant la première modification.
 *
 * Retour arrière avec perte : une couleur sans clé d'origine devient « gray ».
 */
return new class extends Migration
{
    private const COLORS = [
        'blue' => '#0072B2',
        'green' => '#009E73',
        'pink' => '#CC79A7',
        'sky_blue' => '#56B4E9',
        'yellow' => '#F0E442',
        'purple' => '#6A4C93',
        'teal' => '#00798C',
        'gray' => '#6B7280',
    ];

    private const HEX = "REGEXP_LIKE(color, '^#[0-9A-F]{6}$', 'c')";

    public function up(): void
    {
        $unknown = DB::table('operation_types')
            ->whereNotIn('color', array_keys(self::COLORS))
            ->whereRaw('NOT '.self::HEX)
            ->pluck('color', 'id');

        if ($unknown->isNotEmpty()) {
            throw new RuntimeException("Couleurs inconnues dans operation_types, rien n'a été modifié : ".$unknown->toJson());
        }

        $this->dropCheck();

        foreach (self::COLORS as $key => $hex) {
            DB::table('operation_types')->where('color', $key)->update(['color' => $hex]);
        }

        DB::statement('ALTER TABLE operation_types MODIFY color VARCHAR(7) NOT NULL');
        DB::statement('ALTER TABLE operation_types ADD CONSTRAINT operation_types_color_check CHECK ('.self::HEX.')');
    }

    public function down(): void
    {
        $this->dropCheck();
        DB::statement('ALTER TABLE operation_types MODIFY color VARCHAR(20) NOT NULL');

        foreach (self::COLORS as $key => $hex) {
            DB::table('operation_types')->where('color', $hex)->update(['color' => $key]);
        }

        DB::table('operation_types')->whereNotIn('color', array_keys(self::COLORS))->update(['color' => 'gray']);

        $keys = "'".implode("', '", array_keys(self::COLORS))."'";
        DB::statement("ALTER TABLE operation_types ADD CONSTRAINT operation_types_color_check CHECK (color IN ({$keys}))");
    }

    private function dropCheck(): void
    {
        $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'operation_types')
            ->where('CONSTRAINT_NAME', 'operation_types_color_check')
            ->exists();

        if ($exists) {
            DB::statement('ALTER TABLE operation_types DROP CHECK operation_types_color_check');
        }
    }
};
