@extends('layouts.app')
@section('title', 'Manajemen Pengguna — Admin RedSim')
@section('header', 'Manajemen Pengguna')
@section('subheader', 'Kelola pendaftaran dan persetujuan akun pengguna')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors {{ !request('status') ? 'bg-[--rs-surface-2] text-white' : 'text-[--rs-text-2] opacity-50' }}">Semua Pengguna</a>
        <a href="{{ route('admin.users.index', ['status' => 'pending']) }}" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-colors {{ request('status') === 'pending' ? 'bg-yellow-500/20 text-yellow-500 border border-yellow-500/20' : 'text-[--rs-text-2] opacity-50' }}">
            Menunggu Persetujuan
            @if($pendingCount > 0)
            <span class="px-1.5 py-0.5 rounded-md bg-yellow-500 text-black text-xs font-bold">{{ $pendingCount }}</span>
            @endif
        </a>
        <a href="{{ route('admin.users.index', ['status' => 'verified']) }}" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors {{ request('status') === 'verified' ? 'bg-green-500/20 text-green-500 border border-green-500/20' : 'text-[--rs-text-2] opacity-50' }}">Disetujui</a>
    </div>

    @if(session('success'))
    <div class="px-4 py-3 rounded-lg bg-green-500/10 border border-green-500/30 text-green-400 text-sm">
        {{ session('success') }}
    </div>
    @endif

    <div class="overflow-x-autorounded-2xl" style="background:var(--rs-surface-1);border:1px solid var(--rs-border)"">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase/50" style="background:var(--rs-surface-2);color:var(--rs-text-2)"">
                <tr>
                    <th class="px-6 py-4 rounded-tl-xl">Nama Pengguna</th>
                    <th class="px-6 py-4">Kontak</th>
                    <th class="px-6 py-4">Pendaftaran</th>
                    <th class="px-6 py-4 text-center">Status</th>
                    <th class="px-6 py-4 text-center rounded-tr-xl">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--rs-border)]">
                @forelse($users as $user)
                <tr class="/30 transition-colors">
                    <td class="px-6 py-4">
                        <p class="font-medium text-white">{{ $user->name }}</p>
                        @if($user->nama_lengkap)
                        <p class="text-xs" style="color:var(--rs-text-3)">{{ $user->nama_lengkap }}</p>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <p class="text-[--rs-text]">{{ $user->email }}</p>
                        @if($user->phone)
                            <p class="text-xs font-mono flex items-center gap-1 mt-0.5" style="color:var(--rs-success)">
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                {{ $user->phone }}
                            </p>
                        @else
                            <p class="text-xs flex items-center gap-1 mt-0.5" style="color:var(--rs-sev-high)">
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 2a10 10 0 100 20A10 10 0 0012 2z"/></svg>
                                Belum ada nomor WA
                            </p>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <p class="text-[--rs-text]">{{ $user->created_at->format('d M Y') }}</p>
                        <p class="text-xs" style="color:var(--rs-text-3)">{{ $user->created_at->format('H:i') }}</p>
                    </td>
                    <td class="px-6 py-4 text-center">
                        @if($user->is_verified)
                        <span class="px-3 py-1 bg-green-500/10 text-green-400 border border-green-500/20 rounded-full text-xs font-bold">Disetujui</span>
                        @else
                        <span class="px-3 py-1 bg-yellow-500/10 text-yellow-500 border border-yellow-500/20 rounded-full text-xs font-bold flex items-center justify-center gap-1 inline-flex">
                            <span class="w-1.5 h-1.5 rounded-full bg-yellow-500 animate-pulse"></span> Pending
                        </span>
                        @endif
                    </td>
                    <td class="px-6 py-4 flex gap-2 justify-center items-center">
                        @if(!$user->is_verified)
                        @if($user->phone)
                        {{-- Tombol Setujui: hanya aktif jika sudah ada nomor WA --}}
                        <form action="{{ route('admin.users.verify', $user) }}" method="POST"
                              data-confirm="Setujui pendaftaran {{ $user->name }}? Notifikasi akan dikirim ke WhatsApp {{ $user->phone }}."
                              data-confirm-title="Setujui Pendaftaran"
                              data-confirm-type="info"
                              data-confirm-text="Ya, setujui">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    class="px-3 py-1.5 bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 border border-emerald-500/30 rounded-lg text-xs font-semibold transition-all">
                                Setujui
                            </button>
                        </form>
                        @else
                        {{-- Tombol nonaktif: belum ada nomor WA --}}
                        <span title="Tidak bisa disetujui — pengguna belum mendaftarkan nomor WhatsApp"
                              class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-not-allowed opacity-40 select-none flex items-center gap-1"
                              style="background:rgba(16,185,129,0.06);color:var(--rs-sev-low);border:1px solid rgba(16,185,129,0.2)">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            Setujui
                        </span>
                        @endif
                        <form action="{{ route('admin.users.resendNotification', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-[--rs-surface-1] text-[--rs-text-2] hover:bg-[--rs-surface-2] border border-[--rs-border] rounded-lg text-xs font-semibold transition-all">Kirim WA</button>
                        </form>
                        @else
                        <form action="{{ route('admin.users.unverify', $user) }}" method="POST">
                            @csrf @method('PATCH')
                            <button type="submit" class="px-3 py-1.5 bg-amber-500/10 text-amber-400 hover:bg-amber-500/20 border border-amber-500/30 rounded-lg text-xs font-semibold transition-all">Batalkan</button>
                        </form>
                        @endif
                        
                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                              data-confirm="Yakin ingin menghapus pengguna ini secara permanen? Semua data terkait akan ikut terhapus."
                              data-confirm-title="Hapus Pengguna"
                              data-confirm-text="Ya, hapus permanen">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 bg-red-500/10 text-red-400 hover:bg-red-500/20 border border-red-500/30 rounded-lg text-xs font-semibold transition-all">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-8 text-center" style="color:var(--rs-text-2)">
                        Tidak ada pengguna ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div class="mt-4">
        {{ $users->links() }}
    </div>
</div>
@endsection
