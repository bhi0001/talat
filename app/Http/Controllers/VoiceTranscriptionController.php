<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VoiceTranscriptionController extends Controller
{
    public function transcribe(Request $request): JsonResponse
    {
        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'audio' => [
                'required',
                'file',
                'max:20480',
            ],

            'target' => [
                'required',
                'in:source,target',
            ],
        ]);

        $audio = $request->file('audio');

        $apiKey = config('services.openai.key');

        if (! $apiKey) {
            return response()->json([
                'message' =>
                    'La clé API de transcription n’est pas configurée.',
            ], 500);
        }


        try {

            /*
            |--------------------------------------------------------------------------
            | 1. Transcription audio
            |--------------------------------------------------------------------------
            */

            $isSource =
                $validated['target'] === 'source';


            $language = $isSource
                ? 'ar'
                : 'fr';


            $prompt = $isSource

                ? implode(' ', [
                    'The speaker is using Chadian Arabic.',
                    'Transcribe the spoken words faithfully.',
                    'Do not translate.',
                    'Preserve Chadian dialect words, names and local expressions.',
                    'Do not replace dialect vocabulary with Modern Standard Arabic.',
                ])

                : implode(' ', [
                    'Transcris fidèlement le français parlé.',
                    'Ne traduis pas.',
                    'Ne résume pas.',
                    'Ne reformule pas.',
                    'Conserve les noms propres et les expressions prononcées.',
                ]);


            $response = Http::withToken($apiKey)
                ->timeout(120)
                ->retry(
                    2,
                    1000
                )
                ->attach(
                    'file',
                    file_get_contents(
                        $audio->getRealPath()
                    ),
                    $audio->getClientOriginalName()
                        ?: 'recording.webm'
                )
                ->post(
                    'https://api.openai.com/v1/audio/transcriptions',
                    [
                        'model' =>
                            'gpt-4o-transcribe',

                        'language' =>
                            $language,

                        'prompt' =>
                            $prompt,

                        'response_format' =>
                            'json',

                        'temperature' =>
                            0,
                    ]
                );


            /*
            |--------------------------------------------------------------------------
            | Erreur transcription
            |--------------------------------------------------------------------------
            */

            if ($response->failed()) {

                Log::error(
                    'Voice transcription failed',
                    [
                        'target' =>
                            $validated['target'],

                        'status' =>
                            $response->status(),

                        'body' =>
                            $response->body(),
                    ]
                );


                return response()->json([
                    'message' =>
                        'La transcription a échoué.',

                    'details' =>
                        $response->json(
                            'error.message'
                        )
                        ?? 'Erreur du service de transcription.',
                ], 502);
            }


            $rawTranscript = trim(
                (string) $response->json('text')
            );


            if ($rawTranscript === '') {

                return response()->json([
                    'message' =>
                        'Aucun texte n’a été reconnu dans l’audio.',
                ], 422);
            }


            /*
            |--------------------------------------------------------------------------
            | Français
            |--------------------------------------------------------------------------
            |
            | Pour le français, le résultat de la transcription peut
            | être envoyé directement vers le champ "fr".
            |
            */

            if (! $isSource) {

                return response()->json([
                    'text' =>
                        $rawTranscript,

                    'raw_text' =>
                        $rawTranscript,

                    'target' =>
                        'target',

                    'romanized' =>
                        false,
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | 2. Romanisation KÉLOU
            |--------------------------------------------------------------------------
            |
            | IMPORTANT :
            |
            | Le champ ar_td_latin doit contenir UNIQUEMENT
            | des caractères latins.
            |
            | La transcription audio peut éventuellement être produite
            | en alphabet arabe. On effectue donc une deuxième étape
            | de romanisation.
            |
            */

            $romanized = $this->romanizeChadianArabic(
                $rawTranscript,
                $apiKey
            );


            /*
            |--------------------------------------------------------------------------
            | 3. Contrôle alphabet arabe
            |--------------------------------------------------------------------------
            */

            if ($this->containsArabicCharacters($romanized)) {

                Log::warning(
                    'KÉLOU romanization still contains Arabic characters',
                    [
                        'raw_text' =>
                            $rawTranscript,

                        'romanized_text' =>
                            $romanized,
                    ]
                );


                return response()->json([
                    'message' =>
                        'La romanisation contient encore des caractères arabes.',

                    'details' =>
                        'Veuillez refaire l’enregistrement ou corriger manuellement la transcription.',

                    'raw_text' =>
                        $rawTranscript,

                    'text' =>
                        $romanized,
                ], 422);
            }


            /*
            |--------------------------------------------------------------------------
            | Résultat KÉLOU
            |--------------------------------------------------------------------------
            */

            return response()->json([
                'text' =>
                    $romanized,

                'raw_text' =>
                    $rawTranscript,

                'target' =>
                    'source',

                'romanized' =>
                    true,
            ]);

        } catch (\Throwable $e) {

            Log::error(
                'Voice transcription exception',
                [
                    'message' =>
                        $e->getMessage(),

                    'file' =>
                        $e->getFile(),

                    'line' =>
                        $e->getLine(),
                ]
            );


            return response()->json([
                'message' =>
                    'Erreur pendant la transcription.',
            ], 500);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Romanisation de l'arabe tchadien
    |--------------------------------------------------------------------------
    */

    private function romanizeChadianArabic(
        string $transcript,
        string $apiKey
    ): string {

        $instructions = <<<'PROMPT'
You are the KÉLOU Chadian Arabic romanization module.

Your task is to convert Chadian Arabic speech transcription into Latin script.

STRICT RULES:

1. Output ONLY the final romanized Chadian Arabic sentence.
2. Use Latin/Roman characters only.
3. NEVER output Arabic script.
4. Do not translate into French or English.
5. Do not summarize.
6. Do not replace Chadian dialect vocabulary with Modern Standard Arabic vocabulary.
7. Preserve the meaning and spoken wording as closely as possible.
8. Keep punctuation simple.
9. Do not add explanations, labels, quotation marks, markdown, notes or commentary.

Examples of the desired style:
Ana mchi souk.
Ana nibiya biyat wa dihin.
Bukra ana namchi madrasa.
Ummi tabukh akil fi bait.

The result must be suitable for the KÉLOU field named ar_td_latin.
PROMPT;


        $response = Http::withToken($apiKey)
            ->timeout(60)
            ->retry(
                2,
                1000
            )
            ->post(
                'https://api.openai.com/v1/responses',
                [
                    'model' =>
                        'gpt-4.1-mini',

                    'instructions' =>
                        $instructions,

                    'input' =>
                        $transcript,

                    'store' =>
                        false,
                ]
            );


        if ($response->failed()) {

            Log::error(
                'KÉLOU romanization failed',
                [
                    'status' =>
                        $response->status(),

                    'body' =>
                        $response->body(),

                    'raw_transcript' =>
                        $transcript,
                ]
            );


            throw new \RuntimeException(
                $response->json(
                    'error.message'
                )
                ?? 'La romanisation KÉLOU a échoué.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Extraction du texte depuis Responses API
        |--------------------------------------------------------------------------
        */

        $output = $response->json('output', []);

        $romanized = '';


        foreach ($output as $item) {

            if (
                ($item['type'] ?? null)
                !== 'message'
            ) {
                continue;
            }


            foreach (
                $item['content'] ?? []
                as $content
            ) {

                if (
                    ($content['type'] ?? null)
                    === 'output_text'
                ) {
                    $romanized .=
                        ($content['text'] ?? '');
                }
            }
        }


        $romanized = trim(
            preg_replace(
                '/\s+/u',
                ' ',
                $romanized
            ) ?? $romanized
        );


        if ($romanized === '') {

            throw new \RuntimeException(
                'Le service de romanisation n’a retourné aucun texte.'
            );
        }


        return $romanized;
    }


    /*
    |--------------------------------------------------------------------------
    | Détection des caractères arabes
    |--------------------------------------------------------------------------
    */

    private function containsArabicCharacters(
        string $text
    ): bool {

        return preg_match(
            '/[\x{0600}-\x{06FF}'
            . '\x{0750}-\x{077F}'
            . '\x{08A0}-\x{08FF}'
            . '\x{FB50}-\x{FDFF}'
            . '\x{FE70}-\x{FEFF}]/u',
            $text
        ) === 1;
    }
}