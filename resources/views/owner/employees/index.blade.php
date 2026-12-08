@extends('layouts.app')

@section('content')
<div class="w-full space-y-4 pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base shrink-0 border border-indigo-100">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-black text-slate-800">Manajemen Karyawan</h2>
                <p class="text-[11px] text-slate-400 font-medium">Data personel untuk absensi, shift, dan penugasan transaksi</p>
            </div>
        </div>

        <a href="{{ route('owner.employees.create') }}"
           class="bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs font-extrabold px-4 py-2.5 rounded-xl shadow-sm transition flex items-center justify-center space-x-1.5 shrink-0">
            <i class="fa-solid fa-user-plus text-xs"></i>
            <span>Tambah Karyawan</span>
        </a>
    </div>

    <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <form action="{{ route('owner.employees.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-[1fr_180px_auto] gap-2.5">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama karyawan..."
                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <select name="status" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="active" {{ ! request('status') || request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <button type="submit" class="bg-slate-800 hover:bg-black text-white px-4 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-magnifying-glass text-[10px]"></i>
                Cari
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto no-scrollbar">
            <table class="w-full text-left border-collapse min-w-[560px] text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 text-[10px] uppercase font-extrabold">
                        <th class="py-3 px-4">Nama Karyawan</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-center">Tanggal Ditambahkan</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($employees as $employee)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-black text-xs shrink-0 border border-indigo-200/60">
                                        {{ strtoupper(substr($employee->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <span class="font-extrabold text-slate-800 block">{{ $employee->name }}</span>
                                        <span class="text-[9px] text-slate-400 font-semibold uppercase">Karyawan</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                @if($employee->is_active)
                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-full text-[10px] font-extrabold">Aktif</span>
                                @else
                                    <span class="bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 rounded-full text-[10px] font-extrabold">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-center font-mono text-slate-600">
                                {{ $employee->created_at?->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('owner.employees.edit', $employee) }}"
                                       class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-indigo-600 hover:bg-indigo-50 flex items-center justify-center transition"
                                       title="Edit karyawan">
                                        <i class="fa-solid fa-pen text-[11px]"></i>
                                    </a>
                                    @if($employee->is_active)
                                        <form action="{{ route('owner.employees.destroy', $employee) }}" method="POST"
                                              data-swal-confirm
                                              data-confirm-title="Nonaktifkan karyawan?"
                                              data-confirm-text="Nonaktifkan {{ $employee->name }}? Riwayat absensi dan transaksi tetap tersimpan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="w-8 h-8 rounded-lg border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 flex items-center justify-center transition"
                                                    title="Nonaktifkan karyawan">
                                                <i class="fa-solid fa-user-slash text-[11px]"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300 block"></i>
                                <span class="text-xs font-bold">Belum ada data karyawan.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="p-3 border-t border-slate-100 bg-slate-50">
                {{ $employees->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-swal-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();

            Swal.fire({
                title: form.dataset.confirmTitle,
                text: form.dataset.confirmText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, nonaktifkan',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl text-xs font-bold px-5 py-2.5',
                    cancelButton: 'rounded-xl text-xs font-bold px-5 py-2.5'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
