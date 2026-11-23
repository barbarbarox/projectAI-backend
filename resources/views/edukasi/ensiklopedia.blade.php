@extends('layouts.app')
@section('title', 'Ensiklopedia Keamanan — RedSim')
@section('header', 'Ensiklopedia Keamanan')
@section('subheader', 'Database pengetahuan keamanan siber')

@section('content')
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
    <div class="p-6 rounded-2xl" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle)">
        <h3 class="font-semiboldmb-2" style="color:var(--rs-text)">MITRE ATT&CK</h3>
        <p class="text-sm" style="color:var(--rs-text-2)">Framework taktik dan teknik serangan siber yang digunakan oleh penyerang di seluruh dunia.</p>
    </div>
    <div class="p-6 rounded-2xl" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle)">
        <h3 class="font-semiboldmb-2" style="color:var(--rs-text)">CWE (Common Weakness Enumeration)</h3>
        <p class="text-sm" style="color:var(--rs-text-2)">Daftar kelemahan perangkat lunak dan perangkat keras yang diidentifikasi secara global.</p>
    </div>
    <div class="p-6 rounded-2xl" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle)">
        <h3 class="font-semibold text-green-400 mb-2">OWASP</h3>
        <p class="text-sm" style="color:var(--rs-text-2)">Panduan keamanan aplikasi web dari Open Web Application Security Project.</p>
    </div>
    <div class="p-6 rounded-2xl" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle)">
        <h3 class="font-semibold text-red-400 mb-2">NVD (CVE)</h3>
        <p class="text-sm" style="color:var(--rs-text-2)">Database kerentanan nasional berisi ribuan CVE yang teridentifikasi dan terdokumentasi.</p>
    </div>
    <div class="p-6 rounded-2xl" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle)">
        <h3 class="font-semibold text-orange-400 mb-2">CISA KEV</h3>
        <p class="text-sm" style="color:var(--rs-text-2)">Katalog kerentanan yang diketahui sedang dieksploitasi secara aktif oleh penyerang.</p>
    </div>
    <div class="p-6 rounded-2xl" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle)">
        <h3 class="font-semibold text-yellow-400 mb-2">CAPEC</h3>
        <p class="text-sm" style="color:var(--rs-text-2)">Enumerasi dan klasifikasi pola serangan umum yang dapat digunakan untuk menyerang sistem.</p>
    </div>
</div>
@endsection
