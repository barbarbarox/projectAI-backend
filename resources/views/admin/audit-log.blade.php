@extends('layouts.app')
@section('title', 'Audit Log — Admin RedSim')
@section('header', 'Audit Log')
@section('subheader', 'Catatan aktivitas sistem dan pengguna')

@section('content')
<div class="space-y-6">
    
    {{-- Filter Form --}}
    <div class="rs-panel p-6">
        <form method="GET" action="{{ route('admin.audit-log') }}" class="flex flex-col md:flex-row gap-4">
            <div class="flex-1">
                <label class="block text-xsmb-1" style="color:var(--rs-text-2)">Cari Pengguna</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau email..." class="w-full px-3 py-2 rounded-lg rs-panel text-sm text-white focus:border-rs-red focus:outline-none">
            </div>
            <div class="flex-1">
                <label class="block text-xsmb-1" style="color:var(--rs-text-2)">Filter Tindakan</label>
                <select name="action" class="w-full px-3 py-2 rounded-lg rs-panel text-sm text-white focus:border-rs-red focus:outline-none">
                    <option value="">Semua Tindakan</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="px-6 py-2 rounded-lg bg-[var(--rs-text-2)] text-white text-sm font-semibold hover:bg-[var(--rs-red-500)] transition-colors">Terapkan Filter</button>
                @if(request()->hasAny(['search', 'action']))
                    <a href="{{ route('admin.audit-log') }}" class="ml-2 px-4 py-2 rounded-lgtext-sm" style="background:var(--rs-surface-2);color:var(--rs-text-2)" hover:text-white transition-colors">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Log Table --}}
    <div class="rounded-2xloverflow-hidden" style="background:var(--rs-surface-1);border:1px solid var(--rs-border-subtle)">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm" style="color:var(--rs-text-2)">
                <thead class="text-xs uppercase/50 text-[--rs-text]" style="background:var(--rs-surface-2)">
                    <tr>
                        <th class="px-6 py-4">Waktu</th>
                        <th class="px-6 py-4">Pengguna</th>
                        <th class="px-6 py-4">Tindakan</th>
                        <th class="px-6 py-4">Deskripsi</th>
                        <th class="px-6 py-4">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--rs-border)]">
                    @forelse($logs as $log)
                        <tr class="/30 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                            <td class="px-6 py-4">
                                @if($log->user)
                                    <div class="text-[--rs-text]">{{ $log->user->name }}</div>
                                    <div class="text-xs" style="color:var(--rs-text-3)">{{ $log->user->email }}</div>
                                @else
                                    <span class="italic" style="color:var(--rs-text-3)">Sistem / Guest</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[var(--rs-text-2)]/10" style="color:var(--rs-text)">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs">{{ $log->description ?? '-' }}</td>
                            <td class="px-6 py-4 font-mono text-xs">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center">Tidak ada catatan audit yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t" style="border-color:var(--rs-border)">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
