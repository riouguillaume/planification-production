<?php

namespace App\Http\Requests\Planning;

use App\Models\ManufacturingOrder;
use App\Services\Altior\AltiorExport;
use App\Services\Altior\AltiorFileRefused;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Fichier d'import des OF (spécification 003, I9, I10, R16) : droit, présence,
 * extension et taille. Le contenu est contrôlé par XlsxArchive. Le fichier
 * reste dans le dossier temporaire de PHP, supprimé en fin de requête (R15).
 */
class ManufacturingOrderImportRequest extends FormRequest
{
    private const MAX_KILOBYTES = 2048;

    public function authorize(): Response
    {
        return Gate::inspect('import', ManufacturingOrder::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', 'extensions:xlsx', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choisissez un fichier.',
            'file.file' => 'Choisissez un fichier.',
            // Envoi interrompu ou supérieur à la limite de PHP.
            'file.uploaded' => "Le fichier n'a pas pu être envoyé. Il doit peser 2 Mo au plus.",
            'file.extensions' => 'Le fichier doit être un classeur Excel .xlsx.',
            'file.max' => 'Le fichier doit peser 2 Mo au plus.',
        ];
    }

    /**
     * Contenu du fichier ; un fichier refusé devient une erreur de saisie.
     */
    public function export(): AltiorExport
    {
        try {
            return AltiorExport::read($this->file('file')->getRealPath());
        } catch (AltiorFileRefused $refusal) {
            throw ValidationException::withMessages(['file' => $refusal->getMessage()]);
        }
    }
}
