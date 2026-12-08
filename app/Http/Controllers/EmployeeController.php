<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString() ?: 'active';

        $employees = User::query()
            ->where('role', 'karyawan')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search')->toString());

                return $query->where('name', 'like', "%{$search}%");
            })
            ->where('is_active', $status === 'active')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('owner.employees.index', compact('employees'));
    }

    public function create()
    {
        return view('owner.employees.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama karyawan wajib diisi.',
            'name.max' => 'Nama karyawan maksimal 100 karakter.',
        ]);

        User::create([
            'name' => trim($validated['name']),
            'email' => $this->generateInternalEmail(),
            'password' => Hash::make(Str::random(40)),
            'role' => 'karyawan',
            'store_id' => null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('owner.employees.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(User $employee)
    {
        abort_unless($employee->role === 'karyawan', 404);

        return view('owner.employees.edit', compact('employee'));
    }

    public function update(Request $request, User $employee)
    {
        abort_unless($employee->role === 'karyawan', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama karyawan wajib diisi.',
            'name.max' => 'Nama karyawan maksimal 100 karakter.',
        ]);

        $employee->update([
            'name' => trim($validated['name']),
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('owner.employees.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(User $employee)
    {
        abort_unless($employee->role === 'karyawan', 404);

        $employee->update(['is_active' => false]);

        return Redirect::back()->with('success', 'Karyawan berhasil dinonaktifkan.');
    }

    private function generateInternalEmail(): string
    {
        do {
            $email = 'employee-'.Str::lower(Str::random(24)).'@internal.local';
        } while (User::where('email', $email)->exists());

        return $email;
    }
}
