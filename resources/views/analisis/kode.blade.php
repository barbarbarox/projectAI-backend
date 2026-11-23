@extends('layouts.app')
@section('title', 'Analisis Kode — RedSim')
@section('header', 'Analisis Kode')
@section('subheader', 'Tempel kode sumber untuk analisis kerentanan keamanan')
@section('page_feature', 'analisis-kode')

@section('content')
<div class="max-w-4xl">
    <form method="POST" action="{{ route('analisis.kode') }}" class="space-y-6">
        @csrf
        <div class="rs-panel">
            <div class="flex items-center justify-between mb-4">
                <label for="bahasa" class="block text-sm font-medium" style="color:var(--rs-text-2)">Bahasa Pemrograman</label>
                <button type="button"
                        @click="$dispatch('open-help', { feature: 'analisis-kode' })"
                        class="btn-ghost w-6 h-6 rounded-full flex items-center justify-center transition-colors"
                        title="Bantuan Analisis Kode">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color:var(--rs-text-3)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </button>
            </div>
            <div class="mb-4">
                <select id="bahasa" name="bahasa" class="rs-input w-full md:w-64">
                    <option value="php">PHP</option>
                    <option value="javascript">JavaScript</option>
                    <option value="python">Python</option>
                    <option value="java">Java</option>
                    <option value="go">Go</option>
                    <option value="ruby">Ruby</option>
                </select>
            </div>
            <div>
                <label for="kode" class="block text-sm font-medium mb-2" style="color:var(--rs-text-2)">Kode Sumber</label>
                <textarea id="kode" name="kode" rows="18" required
                    class="rs-input rs-mono w-full text-sm resize-y"
                    style="height:auto;min-height:280px;"
                    placeholder="Tempel kode sumber Anda di sini...">{{ old('kode') }}</textarea>
            </div>
        </div>

        {{-- AI & RAG Options --}}
        @include('components.ai-options')

        <button type="submit" class="btn-primary flex items-center gap-2 px-6 py-3">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            Mulai Analisis
        </button>
    </form>
</div>
@endsection
