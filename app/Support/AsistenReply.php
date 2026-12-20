<?php

namespace App\Support;

class AsistenReply
{
    public const REQUESTS_PER_MINUTE = 10;

    public function reply(string $message): string
    {
        $message = mb_strtolower($message);
        // Non-production simulation only. The configured AI path does not use
        // these rules and never falls back to simulation after a provider error.
        $id = match (true) {
            (bool) preg_match('/radar\s+satelit|ekspor\s+gis/u', $message) => 'not_covered',
            (bool) preg_match('/\b(sos|darurat)\b/u', $message) => 'sos',
            (bool) preg_match('/\b(cuaca|ombak|gelombang)\b/u', $message) => 'weather',
            (bool) preg_match('/\btpi\b|pelelangan ikan/u', $message) => 'tpi',
            (bool) preg_match('/konsultasi|penyuluh|chat.*dinas|wa\s+dinas/u', $message) => 'consultation',
            (bool) preg_match('/info(?:rmasi)?\s+dinas/u', $message) => 'department',
            (bool) preg_match('/\bberita\b/u', $message) => 'news',
            (bool) preg_match('/\bpasar\b/u', $message) => 'market',
            (bool) preg_match('/analisa usaha|analisis usaha/u', $message) => 'analysis',
            (bool) preg_match('/bisa (bantu|jawab)|pertanyaan apa/u', $message) => 'help',
            (bool) preg_match('/fitur.*(apa|samudera)|apa.*fitur/u', $message) => 'features',
            default => 'ambiguous',
        };

        return '[Asisten SAMUDERA — simulasi] '.GombyangGuide::answer($id);
    }
}
