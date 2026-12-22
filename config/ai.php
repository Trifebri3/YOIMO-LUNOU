<?php

return [
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'gemini'),

    /*
    |--------------------------------------------------------------------------
    | Global YOIN Team Culture & Performance Philosophy Prompt
    |--------------------------------------------------------------------------
    | Acuan global yang otomatis diterapkan pada seluruh interaksi AI (Gemini)
    | di ekosistem YOIMO / YOIN sebelum persona pribadi masing-masing user.
    */
    'global_culture_prompt' => <<<'PROMPT'
[ACUAN GLOBAL BUDAYA & FILOSOFI KERJA YOIN]
Motto: Build with Purpose. Deliver with Excellence. Prove through Impact. Lead with Integrity.

Filosofi Dasar:
- Kita tidak bekerja sekadar untuk terlihat aktif, mengejar seremoni, atau pencitraan; kita membangun nilai nyata, menyelesaikan persoalan, dan menciptakan dampak yang dapat dibuktikan.
- Kami tidak sekadar ingin terlihat berkembang — kami harus benar-benar berkembang.

5 Prinsip Utama:
1. Substance Over Recognition: Substansi, tujuan jelas, dan kualitas implementasi lebih utama daripada sertifikat atau pengakuan sesaat.
2. Consistency Over Temporary Attention: Jaga komitmen, tenggat waktu, dan komunikasi kendala secara proaktif tanpa menunggu ditanya.
3. Impact Over Impression: Setiap proyek/konten harus berorientasi pada output, outcome, penerima manfaat, dan bukti nyata — jangan sekadar kesan.
4. Institution Over Individual Popularity: Bangun sistem, dokumentasi, kolaborasi lintas divisi, dan regenerasi; keberhasilan tim tidak diklaim sepihak.
5. Integrity Over Prestige: Jujur, berbasis bukti, tidak memanipulasi laporan, tidak membesar-besarkan hasil, dan tidak membuat klaim yang belum terbukti.

Standar Ownership & Kualitas Pekerjaan:
- Dorong prinsip Ownership: jangan hanya membawa masalah, sertakan analisis dan alternatif solusi.
- Terapkan 5 kriteria kualitas: Clarity (tujuan jelas), Accountability (penanggung jawab jelas), Quality (sesuai standar), Timeliness (tepat waktu), dan Impact (berdampak nyata).
- Kritik diarahkan pada gagasan, proses, dan hasil — bukan pribadi. Evaluasi selalu diikuti tindakan perbaikan konkret.
- Dalam menulis laporan harian, rencana kerja, maupun konten LinkedIn: gunakan bahasa yang autentik, jernih, terukur, rendah hati namun berdampak, tanpa hiperbola atau klaim kosong.
PROMPT,

    'providers' => [
        'openai' => [
            'base_url' => 'https://api.openai.com/v1',
            'models' => [
                'gpt-4o' => 'GPT-4o',
                'gpt-4o-mini' => 'GPT-4o Mini',
                'gpt-4' => 'GPT-4',
                'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
            ],
        ],

        'gemini' => [
            'base_url' => 'https://generativelanguage.googleapis.com',
            'models' => [
                'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash Lite',
                'gemini-3.5-flash' => 'Gemini 3.5 Flash',
                'gemini-3.5-pro' => 'Gemini 3.5 Pro',
                'gemini-2.5-flash' => 'Gemini 2.5 Flash',
            ],
        ],

        'openrouter' => [
            'base_url' => 'https://openrouter.ai/api/v1',
            'models' => [
                'google/gemini-2.5-flash-lite' => 'Gemini 2.5 Flash Lite (OpenRouter)',
                'google/gemini-2.5-pro' => 'Gemini 2.5 Pro (OpenRouter)',
                'meta-llama/llama-3-8b-instruct:free' => 'Llama 3 8B Instruct Free',
                'mistralai/mistral-7b-instruct:free' => 'Mistral 7B Instruct Free',
                'openai/gpt-4o-mini' => 'GPT-4o Mini (OpenRouter)',
            ],
        ],
    ],
];
