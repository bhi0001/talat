<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportCorpusRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé
     * à effectuer cette requête.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Règles de validation du fichier CSV.
     */
    public function rules(): array
    {
        return [
            'dataset' => [
                'required',
                'file',
                'extensions:csv',
                'max:20480',
            ],
        ];
    }

    /**
     * Messages de validation personnalisés.
     */
    public function messages(): array
    {
        return [
            'dataset.required' =>
                'Veuillez sélectionner un fichier CSV.',

            'dataset.file' =>
                'Le fichier envoyé est invalide.',

            'dataset.extensions' =>
                'Le fichier doit avoir l’extension .csv.',

            'dataset.max' =>
                'Le fichier ne doit pas dépasser 20 Mo.',
        ];
    }
}