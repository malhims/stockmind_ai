<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GeminiService
{
    /**
     * Menghasilkan laporan dari Asisten AI.
     *
     * @return array{
     *     text: string,
     *     model: string,
     *     source: string
     * }
     */
    public function generateReport(
        string $prompt,
        string $fingerprint
    ): array {
        $apiKey = trim(
            (string) config(
                'services.gemini.api_key'
            )
        );

        $primaryModel = trim(
            (string) config(
                'services.gemini.model',
                'gemini-3.1-flash-lite'
            )
        );

        $fallbackModel = trim(
            (string) config(
                'services.gemini.fallback_model',
                'gemini-3.5-flash'
            )
        );

        $baseUrl = rtrim(
            (string) config(
                'services.gemini.base_url',
                'https://generativelanguage.googleapis.com/v1beta'
            ),
            '/'
        );

        $cacheHours = max(
            1,
            (int) config(
                'services.gemini.cache_hours',
                12
            )
        );

        if ($apiKey === '') {
            throw new RuntimeException(
                'Kunci layanan Asisten AI belum dikonfigurasi.'
            );
        }

        if ($primaryModel === '') {
            throw new RuntimeException(
                'Model layanan Asisten AI belum dikonfigurasi.'
            );
        }

        $preparedPrompt = $this->prepareUserFacingPrompt(
            $prompt
        );

        $cacheKey = 'stockmind:gemini-report:'
            . hash('sha256', $fingerprint);

        $cachedResult = Cache::get($cacheKey);

        if (
            is_array($cachedResult)
            && isset(
                $cachedResult['text'],
                $cachedResult['model']
            )
        ) {
            return [
                'text' =>
                $this->cleanGeneratedText(
                    $cachedResult['text']
                ),

                'model' =>
                $cachedResult['model'],

                'source' =>
                'cache',
            ];
        }

        $models = array_values(
            array_unique(
                array_filter([
                    $primaryModel,
                    $fallbackModel,
                ])
            )
        );

        $lastStatus = null;
        $lastMessage = null;

        foreach ($models as $model) {
            try {
                $response = $this->sendRequest(
                    apiKey: $apiKey,
                    baseUrl: $baseUrl,
                    model: $model,
                    prompt: $preparedPrompt
                );
            } catch (ConnectionException $exception) {
                Log::warning(
                    'Koneksi layanan AI gagal.',
                    [
                        'model' => $model,

                        'message' =>
                        $exception->getMessage(),
                    ]
                );

                $lastStatus = 504;

                $lastMessage =
                    'Koneksi ke layanan analisis melewati batas waktu.';

                continue;
            }

            if ($response->successful()) {
                $text = $this->extractText(
                    $response
                );

                $finishReason = data_get(
                    $response->json(),
                    'candidates.0.finishReason'
                );

                if ($finishReason === 'MAX_TOKENS') {
                    $lastStatus = 500;

                    $lastMessage =
                        'Respons analisis terpotong karena mencapai batas keluaran.';

                    continue;
                }

                if ($finishReason === 'SAFETY') {
                    $lastStatus = 400;

                    $lastMessage =
                        'Respons dihentikan oleh pengaturan keamanan.';

                    continue;
                }

                if ($text === '') {
                    $lastStatus = 500;

                    $lastMessage =
                        'Layanan analisis memberikan respons kosong.';

                    continue;
                }

                $cleanedText = $this->cleanGeneratedText(
                    $text
                );

                $result = [
                    'text' => $cleanedText,
                    'model' => $model,
                ];

                Cache::put(
                    $cacheKey,
                    $result,
                    now()->addHours(
                        $cacheHours
                    )
                );

                Log::info(
                    'Laporan AI berhasil dibuat.',
                    [
                        'model' => $model,

                        'prompt_tokens' => data_get(
                            $response->json(),
                            'usageMetadata.promptTokenCount'
                        ),

                        'output_tokens' => data_get(
                            $response->json(),
                            'usageMetadata.candidatesTokenCount'
                        ),

                        'total_tokens' => data_get(
                            $response->json(),
                            'usageMetadata.totalTokenCount'
                        ),
                    ]
                );

                return [
                    'text' => $cleanedText,
                    'model' => $model,
                    'source' => 'api',
                ];
            }

            $lastStatus = $response->status();

            $lastMessage = trim(
                (string) data_get(
                    $response->json(),
                    'error.message',
                    'Tidak ada detail kesalahan.'
                )
            );

            Log::warning(
                'Layanan AI gagal.',
                [
                    'model' => $model,
                    'status' => $lastStatus,
                    'message' => $lastMessage,
                ]
            );

            if (
                in_array(
                    $lastStatus,
                    [400, 401, 403],
                    true
                )
            ) {
                throw new RuntimeException(
                    $this->mapErrorMessage(
                        $lastStatus,
                        $lastMessage
                    )
                );
            }
        }

        throw new RuntimeException(
            $this->mapErrorMessage(
                $lastStatus,
                $lastMessage
            )
        );
    }

    private function prepareUserFacingPrompt(
        string $prompt
    ): string {
        $prompt = str_ireplace(
            [
                'sistem Laravel',
                'Laravel',
                'Gemini',
                'barang kurang laku',
            ],
            [
                'sistem persediaan',
                'sistem persediaan',
                'asisten AI',
                'produk dengan penjualan relatif rendah',
            ],
            $prompt
        );

        /*
         * Hapus atribut internal yang tidak boleh
         * disebutkan dalam laporan pengguna.
         */
        $prompt = preg_replace(
            '/^\s*"priority_score"\s*:\s*\d+\s*,?\s*$/mi',
            '',
            $prompt
        );

        $prompt = preg_replace(
            '/^\s*"perlu_restock"\s*:\s*(true|false)\s*,?\s*$/mi',
            '',
            $prompt
        );

        $additionalRules = <<<'RULES'

ATURAN PENULISAN UNTUK PENGGUNA:

1. Jangan menyebut teknologi, framework, bahasa pemrograman, API, JSON, database, prompt, nama model, atau cara kerja internal aplikasi.

2. Gunakan istilah "sistem persediaan", "sistem", atau "Asisten AI".

3. Jangan menyebut skor, nilai skor, priority_score, atau variabel internal.

4. Stok nol tidak otomatis berarti seluruh barang habis karena penjualan. Gunakan kalimat "stok saat ini kosong" kecuali data secara jelas membuktikan penyebabnya.

5. Jangan menyebut "habis terjual" hanya berdasarkan stok saat ini yang bernilai nol.

6. Untuk estimasi waktu habis bernilai nol, tulis "stok saat ini sudah kosong", bukan "diperkirakan habis dalam 0 hari".

7. Istilah "barang kurang laku" harus ditulis sebagai "produk dengan penjualan relatif rendah selama periode analisis".

8. Jangan menyimpulkan bahwa suatu produk selalu tidak laku. Analisis hanya berlaku untuk periode yang dipilih.

9. Bedakan:
   - Unit terjual adalah transaksi keluar dengan alasan penjualan.
   - Barang keluar dapat mencakup penjualan, penyesuaian stok, barang rusak, retur, dan alasan lain.

10. Nilai persediaan merupakan estimasi nilai berdasarkan harga beli.

11. Jangan mengubah satuan barang. Pertahankan Pcs, Pack, Botol, Unit, atau satuan lain sesuai data.

12. Gunakan rekomendasi restock yang sudah dihitung sistem tanpa menghitung ulang.
RULES;

        return trim(
            $prompt . "\n\n" . $additionalRules
        );
    }

    private function sendRequest(
        string $apiKey,
        string $baseUrl,
        string $model,
        string $prompt
    ): Response {
        $url = "{$baseUrl}/models/{$model}:generateContent";

        $systemInstruction = <<<PROMPT
Anda adalah Asisten AI untuk analisis persediaan toko kecil dan UMKM.

Gunakan hanya data yang diberikan sistem persediaan.

Jangan mengarang nama barang, stok, penjualan, nilai persediaan, estimasi waktu habis, atau rekomendasi restock.

Jangan menyebut teknologi atau cara kerja internal aplikasi.

Jangan menyebut skor prioritas internal.

Jangan menghitung ulang angka yang telah tersedia.

Jelaskan kondisi persediaan dengan bahasa Indonesia formal, jelas, mudah dipahami, dan tidak terlalu teknis.

Setiap kesimpulan harus dibatasi pada periode analisis yang dipilih.
PROMPT;

        return Http::connectTimeout(8)
            ->timeout(35)
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
            ->post(
                $url,
                [
                    'systemInstruction' => [
                        'parts' => [
                            [
                                'text' =>
                                $systemInstruction,
                            ],
                        ],
                    ],

                    'contents' => [
                        [
                            'role' => 'user',

                            'parts' => [
                                [
                                    'text' =>
                                    $prompt,
                                ],
                            ],
                        ],
                    ],

                    'generationConfig' => [
                        'candidateCount' => 1,
                        'temperature' => 0.15,
                        'topP' => 0.85,
                        'maxOutputTokens' => 1600,

                        'responseMimeType' =>
                        'text/plain',
                    ],
                ]
            );
    }

    private function extractText(
        Response $response
    ): string {
        $parts = data_get(
            $response->json(),
            'candidates.0.content.parts',
            []
        );

        if (!is_array($parts)) {
            return '';
        }

        return trim(
            collect($parts)
                ->filter(function ($part) {
                    return is_array($part)
                        && !data_get(
                            $part,
                            'thought',
                            false
                        );
                })
                ->pluck('text')
                ->filter(function ($text) {
                    return is_string($text)
                        && trim($text) !== '';
                })
                ->implode("\n\n")
        );
    }

    private function cleanGeneratedText(
        string $text
    ): string {
        $patterns = [
            '/\bsistem Laravel\b/iu',
            '/\bLaravel\b/iu',
            '/\bGemini\b/iu',
            '/\bAPI\b/u',
            '/\bJSON\b/u',

            '/\bscore prioritas(?: tertinggi)?\s*\(?\d+\)?/iu',
            '/\bskor prioritas(?: tertinggi)?\s*\(?\d+\)?/iu',

            '/\bstoknya sudah habis terjual\b/iu',
            '/\bstok sudah habis terjual\b/iu',
            '/\btelah habis terjual\b/iu',

            '/\bbarang kurang laku\b/iu',
        ];

        $replacements = [
            'sistem persediaan',
            'sistem persediaan',
            'asisten AI',
            'layanan analisis',
            'data sistem',

            'tingkat prioritas utama',
            'tingkat prioritas utama',

            'stoknya saat ini kosong',
            'stok saat ini kosong',
            'memiliki stok kosong',

            'produk dengan penjualan relatif rendah',
        ];

        $cleanedText = preg_replace(
            $patterns,
            $replacements,
            $text
        );

        return trim(
            $cleanedText ?? $text
        );
    }

    private function mapErrorMessage(
        ?int $status,
        ?string $apiMessage
    ): string {
        return match ($status) {
            400 =>
            'Permintaan analisis tidak dapat diproses.',

            401 =>
            'Konfigurasi layanan Asisten AI tidak diterima.',

            403 =>
            'Layanan Asisten AI tidak memiliki izin yang diperlukan.',

            404 =>
            'Layanan Asisten AI yang dipilih tidak tersedia.',

            429 =>
            'Batas penggunaan layanan Asisten AI telah tercapai. Silakan coba beberapa saat lagi.',

            500, 502 =>
            'Layanan Asisten AI mengalami gangguan internal.',

            503 =>
            'Layanan Asisten AI sedang penuh atau tidak tersedia sementara.',

            504 =>
            'Layanan Asisten AI tidak menyelesaikan respons dalam batas waktu.',

            default =>
            'Asisten AI belum dapat membuat laporan.',
        };
    }
}
