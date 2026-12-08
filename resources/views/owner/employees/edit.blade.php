@extends('layouts.app')

@section('content')
<div class="w-full space-y-4 pb-16">
    <div class="flex items-center gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <a href="{{ route('owner.employees.index') }}"
           class="w-10 h-10 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl flex items-center justify-center transition border border-slate-200 shrink-0">
            <i class="fa-solid fa-arrow-left text-sm"></i>
        </a>
        <div>
            <h2 class="text-base sm:text-lg font-black text-slate-800">Edit Karyawan</h2>
            <p class="text-[11px] text-slate-400 font-medium">Perbarui nama atau status personel</p>
        </div>
    </div>

    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm">
        <form action="{{ route('owner.employees.update', $employee) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1.5">
                    Nama Karyawan <span class="text-rose-500">*</span>
                </label>
                <input id="name" type="text" name="name" value="{{ old('name', $employee->name) }}" required maxlength="100"
                       class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('name')
                    <p class="text-[10px] text-rose-600 font-bold mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="is_active" class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1.5">Status</label>
                <select id="is_active" name="is_active" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="1" {{ old('is_active', (string) $employee->is_active) === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ old('is_active', (string) $employee->is_active) === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <a href="{{ route('owner.employees.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
