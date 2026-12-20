<?php

namespace App\Support;

use App\Traits\UploadsToCloudinary;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class FishoAnalysis
{
    use UploadsToCloudinary;

    public function analyze(UploadedFile $image): array
    {
        $base64Image = base64_encode(file_get_contents($image->path()));
        $mimeType = $image->getMimeType();

        $prompt = "Kamu adalah Pakar Perikanan Air Tawar di Dinas Perikanan Indramayu. 
        Analisa foto ini. Jika ini BUKAN foto ikan atau air kolam/tambak, balas dengan Penyakit: 'Tidak Terdeteksi', Kualitas Air: 'Tidak Terdeteksi', Solusi: 'Maaf, gambar tidak valid. Harap unggah foto ikan atau air kolam yang jelas.'
        Jika ini foto air kolam, fokus pada analisa kualitas air dan berikan solusi untuk memperbaiki kualitas air tersebut, bagian penyakit isi dengan 'Tidak ada ikan terdeteksi'.
        Jika ini foto ikan sakit, sebutkan dugaan penyakitnya, kondisi air (jika terlihat/relevan), dan solusi pengobatannya.
        
        WAJIB kembalikan HANYA dalam format JSON persis seperti ini, tanpa format markdown, tanpa backtick:
        {
            \"disease_detected\": \"Nama Penyakit atau Tidak Terdeteksi\",
            \"water_quality_status\": \"Status Air atau Tidak Terdeteksi\",
            \"solution\": \"Langkah-langkah solusi penanganan di sini\"
        }";
        $apiKey = config('services.gemini.key');
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';

        $response = Http::connectTimeout(5)->timeout(120)->withOptions(['allow_redirects' => false])->withHeaders([
            'Content-Type' => 'application/json',
            'x-goog-api-key' => $apiKey,
        ])->post($url, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64Image,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        if ($response->successful()) {
            $geminiData = $response->json();

            $aiTextResponse = $geminiData['candidates'][0]['content']['parts'][0]['text'] ?? null;
            abort_unless(is_string($aiTextResponse), 500, 'Hasil analisis AI tidak tersedia.');

            $aiTextResponse = str_replace(['```json', '```'], '', $aiTextResponse);
            $aiTextResponse = trim($aiTextResponse);

            $hasilAnalisa = json_decode($aiTextResponse, true);

            $text = static function (string $field) use ($hasilAnalisa): ?string {
                $value = $hasilAnalisa[$field] ?? null;

                return is_string($value) && trim($value) !== '' ? $value : null;
            };
            $disease = $text('disease_detected');
            $water = $text('water_quality_status');
            $solution = $text('solution');
            if ($disease === null && $water === null && $solution === null) {
                throw new HttpResponseException(response()->json(['success' => false, 'message' => 'Hasil analisis AI tidak tersedia.'], 500));
            }

            return [
                'disease_detected' => $disease ?? 'Gagal mendeteksi penyakit',
                'water_quality_status' => $water ?? 'Gagal mendeteksi kualitas air',
                'solution' => $solution ?? 'Gagal menyusun solusi',
                'raw_ai_response' => $aiTextResponse,
            ];

        } else {
            $statusCode = $response->status();

            if ($statusCode == 429) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Sistem SAMUDERA sedang sibuk melayani banyak petani. Antrean sistem sedang penuh, silakan coba lagi dalam 1 menit ya!',
                ], 429));
            }

            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Maaf, Sistem SAMUDERA sedang mengalami gangguan jaringan. Silakan periksa koneksi internet Anda dan coba lagi. (Kode: '.$statusCode.')',
            ], 500));
        }
    }

    public function upload(UploadedFile $image): string
    {
        $path = $this->uploadFotoToCloudinary($image, 'samudera/consultations');
        abort_unless($path, 503, 'Upload foto gagal.');

        return $path;
    }

    public function discardPhoto(string $path): void
    {
        $this->deleteFotoFromCloudinary($path);
    }
}
