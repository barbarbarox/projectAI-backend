<?php

return [
    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI'),
        'ai_redirect'   => env('GOOGLE_AI_REDIRECT_URI') ?: env('GOOGLE_REDIRECT_URI'),
    ],

    'openai_oauth' => [
        'client_id'     => env('OPENAI_OAUTH_CLIENT_ID'),
        'client_secret' => env('OPENAI_OAUTH_CLIENT_SECRET'),
    ],

    'ai' => [
        'max_tokens' => max((int) env('AI_MAX_TOKENS', 16384), 4096),
    ],

    // Konfigurasi RAG & Threshold (aman saat php artisan config:cache aktif)
    'rag' => [
        'strategy'               => strtolower((string) env('RAG_STRATEGY', 'hybrid')),
        'hybrid_semantic_weight' => (float) env('RAG_HYBRID_SEMANTIC_WEIGHT', 0.7),
        'hybrid_keyword_weight'  => (float) env('RAG_HYBRID_KEYWORD_WEIGHT', 0.3),
        'threshold_minimum'      => (float) env('RAG_THRESHOLD_MINIMUM', 0.65),
        'threshold_tinggi'       => (float) env('RAG_THRESHOLD_TINGGI', 0.78),
        'threshold_sedang'       => (float) env('RAG_THRESHOLD_SEDANG', 0.65),
        'nvd_top_k'              => max((int) env('NVD_RAG_TOP_K', 5), 1),
        'nvd_threshold_tech'     => (float) env('NVD_RAG_THRESHOLD_TECH', 0.70),
        'nvd_threshold'          => (float) env('NVD_RAG_THRESHOLD', 0.60),
    ],

    'nvd' => [
        'api_key' => env('NVD_API_KEY', ''),
    ],

    'limits' => [
        'max_scans_per_day_free' => max((int) env('MAX_SCANS_PER_DAY_FREE', 10), 1),
    ],

    // Layanan Embedding Lokal (opsional untuk RAG #2 NVD CVE dense index 768-dim)
    'embedding_service' => [
        'url'     => env('EMBEDDING_SERVICE_URL', env('ML_SERVICE_URL', 'http://127.0.0.1:5001')),
        'enabled' => env('EMBEDDING_SERVICE_ENABLED', true),
        'timeout' => env('EMBEDDING_SERVICE_TIMEOUT', 5),
    ],

    // Pinecone Vector Database (Triple RAG: General KB, NVD CVE, RedSim Self-Knowledge)
    'pinecone' => [
        'api_key'          => env('PINECONE_API_KEY', ''),
        'index'            => env('PINECONE_INDEX', 'redsim-rag'),
        'environment'      => env('PINECONE_ENVIRONMENT', 'us-east-1'),
        'nvd_api_key'      => env('PINECONE_NVD_API_KEY', env('PINECONE_API_KEY', '')),
        'nvd_index'        => env('PINECONE_NVD_INDEX', 'redsim-nvd-cve'),
        'redsim_api_key'   => env('PINECONE_REDSIM_API_KEY', env('PINECONE_API_KEY', '')),
        'redsim_index'     => env('PINECONE_REDSIM_INDEX', 'redsim-self-knowlage'),
        'redsim_host'      => env('PINECONE_REDSIM_HOST', ''),
        'redsim_namespace' => env('PINECONE_REDSIM_NAMESPACE', 'default'),
    ],

    // VirusTotal API
    'virustotal' => [
        'api_key' => env('VIRUSTOTAL_API_KEY', ''),
    ],

    // URLScan API
    'urlscan' => [
        'api_key' => env('URLSCAN_API_KEY', ''),
    ],

    // Google Gemini API
    'gemini' => [
        'api_key' => env('GOOGLE_GEMINI_API_KEY')
            ?: ((str_starts_with((string) env('GEMINI_API_KEY', ''), 'AIza') || str_starts_with((string) env('GEMINI_API_KEY', ''), 'AQ.'))
                ? env('GEMINI_API_KEY')
                : ''),
        'model'   => env('GEMINI_MODEL', 'gemini-3.1-flash-lite'),
    ],

    // HuggingFace Embeddings
    'huggingface' => [
        'api_token' => env('HUGGINGFACE_API_TOKEN', ''),
        'model'     => env('HUGGINGFACE_MODEL', 'intfloat/multilingual-e5-base'),
    ],

    // Fonnte WhatsApp Notification
    'fonnte' => [
        'token' => env('FONNTE_TOKEN', ''),
    ],

    // Google reCAPTCHA v3
    'recaptcha' => [
        'site_key'   => env('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => env('RECAPTCHA_SECRET_KEY', ''),
    ],
];

