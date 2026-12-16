<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\User;
use App\Services\AuditService;
use App\Support\EmployeeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index(Request $r)
    {
        $q = Employee::with(['user', 'department', 'position', 'manager.user'])->orderBy('id');

        if ($cari = trim((string) $r->input('q'))) {
            $q->where(function ($w) use ($cari) {
                $w->where('nip', 'like', "%{$cari}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%")
                        ->orWhere('username', 'like', "%{$cari}%"));
            });
        }
        if ($r->filled('department_id')) {
            $q->where('department_id', $r->integer('department_id'));
        }
        if ($r->filled('position_id')) {
            $q->where('position_id', $r->integer('position_id'));
        }
        if ($r->filled('status')) {
            $q->where('aktif', $r->input('status') === 'aktif');
        }
        if ($r->filled('role')) {
            $q->whereHas('user', fn ($u) => $u->where('role', $r->input('role')));
        }

        return view('admin.employees.index', [
            'employees' => $q->paginate(10)->withQueryString(),
            'departments' => Department::orderBy('nama')->get(),
            'positions' => Position::orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.employees.form', $this->formData());
    }

    public function store(Request $r)
    {
        $data = $this->validasi($r);

        $employee = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'nik' => $data['nip'],
                'password' => $data['password'],
                'role' => $data['role'],
                'tanggal_masuk' => $data['tanggal_masuk'],
                'aktif' => true,
                'must_change_password' => true,
            ]);

            $employee = Employee::create([
                'user_id' => $user->id,
                'nip' => $data['nip'],
                'department_id' => $data['department_id'],
                'position_id' => $data['position_id'],
                'manager_id' => $data['manager_id'] ?? null,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'tanggal_keluar' => $data['tanggal_keluar'] ?? null,
                'aktif' => true,
            ]);

            $tahunSekarang = now()->year;
            foreach (LeaveType::where('aktif', true)->orderBy('id')->get() as $jenis) {
                foreach ([$tahunSekarang, $tahunSekarang + 1] as $tahun) {
                    LeaveBalance::firstOrCreate(
                        ['employee_id' => $employee->id, 'leave_type_id' => $jenis->id, 'tahun' => $tahun],
                        ['kuota' => $jenis->kuota]
                    );
                }
            }

            AuditService::log_audit('CREATE', $employee, [], $this->snapshot($employee));

            return $employee;
        });

        return redirect('/admin/karyawan')->with('ok', "Karyawan {$employee->user->name} berhasil ditambahkan.");
    }

    public function edit(Request $r, Employee $employee)
    {
        $this->pastikanAkses($r->user(), $employee);

        return view('admin.employees.form', $this->formData($employee) + [
            'employee' => $employee->load(['user', 'department', 'position']),
        ]);
    }

    public function update(Request $r, Employee $employee)
    {
        $this->pastikanAkses($r->user(), $employee);
        $data = $this->validasi($r, $employee);

        if (Employee::siklusAtasan($employee->id, $data['manager_id'] ?? null)) {
            $pesan = (int) ($data['manager_id'] ?? 0) === $employee->id
                ? 'Karyawan tidak dapat menjadi atasan dirinya sendiri.'
                : 'Penunjukan atasan menciptakan siklus hierarki.';
            throw ValidationException::withMessages(['manager_id' => $pesan]);
        }

        $roleLama = $employee->user->role;
        if ($data['role'] !== $roleLama) {
            if ($employee->subordinates()->exists()) {
                throw ValidationException::withMessages(['role' => 'Peran tidak dapat diubah karena karyawan masih memiliki bawahan langsung.']);
            }
            if ($roleLama === User::ROLE_HRD
                && User::where('role', User::ROLE_HRD)->where('aktif', true)->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'HRD aktif terakhir tidak dapat diubah perannya.']);
            }
        }

        DB::transaction(function () use ($data, $employee) {
            $lama = $this->snapshot($employee);

            $employee->user->update([
                'name' => $data['name'],
                'username' => $data['username'],
                'nik' => $data['nip'],
                'role' => $data['role'],
                'tanggal_masuk' => $data['tanggal_masuk'],
            ]);
            if (! empty($data['password'])) {
                $employee->user->update(['password' => $data['password']]);
            }

            $employee->update([
                'nip' => $data['nip'],
                'department_id' => $data['department_id'],
                'position_id' => $data['position_id'],
                'manager_id' => $data['manager_id'] ?? null,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'tanggal_keluar' => $data['tanggal_keluar'] ?? null,
            ]);

            AuditService::log_audit('UPDATE', $employee, $lama, $this->snapshot($employee));
        });

        return redirect('/admin/karyawan')->with('ok', 'Data karyawan berhasil diperbarui.');
    }

    // Soft delete: nonaktifkan akun tanpa menghapus data
    public function toggleAktif(Request $r, Employee $employee)
    {
        $this->pastikanAkses($r->user(), $employee);

        if ($employee->aktif) {
            if ($employee->user_id === $r->user()->id) {
                return back()->withErrors(['umum' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
            }
            if ($employee->user->role === User::ROLE_HRD
                && User::where('role', User::ROLE_HRD)->where('aktif', true)->count() <= 1) {
                return back()->withErrors(['umum' => 'HRD aktif terakhir tidak dapat dinonaktifkan.']);
            }
            if ($employee->subordinates()->exists()) {
                return back()->withErrors(['umum' => 'Karyawan tidak dapat dinonaktifkan karena masih memiliki bawahan langsung.']);
            }
        }

        DB::transaction(function () use ($employee) {
            $lama = $this->snapshot($employee);
            $aktifBaru = ! $employee->aktif;

            $employee->update([
                'aktif' => $aktifBaru,
                'tanggal_keluar' => $aktifBaru ? null : ($employee->tanggal_keluar ?? now()->toDateString()),
            ]);
            $employee->user->update(['aktif' => $aktifBaru]);

            AuditService::log_audit('UPDATE', $employee, $lama, $this->snapshot($employee));
        });

        return back()->with('ok', $employee->fresh()->aktif ? 'Akun karyawan diaktifkan.' : 'Akun karyawan dinonaktifkan.');
    }

    public function show(Request $r, Employee $employee)
    {
        $this->pastikanAkses($r->user(), $employee);

        return view('employee', [
            'employee' => $employee->load(['user', 'department', 'position', 'manager.user']),
        ]);
    }

    // F-03: HRD membuat password sementara dan membuka kunci akun
    public function resetPassword(Request $r, Employee $employee)
    {
        $this->pastikanAkses($r->user(), $employee);

        $sementara = Str::password(12);
        $employee->user->update([
            'password' => $sementara,
            'must_change_password' => true,
            'percobaan_gagal' => 0,
            'terkunci_sampai' => null,
        ]);

        return redirect('/employees/'.$employee->id)
            ->with('ok', 'Password sementara dibuat. Tampilkan sekali lalu minta karyawan menggantinya.')
            ->with('password_sementara', $sementara);
    }

    private function validasi(Request $r, ?Employee $employee = null): array
    {
        return $r->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($employee?->user_id)],
            'password' => $employee ? 'nullable|string|min:8' : 'required|string|min:8',
            'role' => ['required', Rule::in(User::ROLES)],
            'nip' => ['required', 'string', 'max:50', Rule::unique('employees', 'nip')->ignore($employee?->id)],
            'department_id' => 'required|exists:departments,id',
            'position_id' => 'required|exists:positions,id',
            'manager_id' => 'nullable|exists:employees,id',
            'tanggal_masuk' => 'required|date',
            'tanggal_keluar' => 'nullable|date|after_or_equal:tanggal_masuk',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah dipakai.',
            'username.max' => 'Username maksimal 50 karakter.',
            'password.required' => 'Password awal wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'role.required' => 'Peran wajib dipilih.',
            'role.in' => 'Peran tidak valid.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah dipakai.',
            'nip.max' => 'NIP maksimal 50 karakter.',
            'department_id.required' => 'Departemen wajib dipilih.',
            'department_id.exists' => 'Departemen tidak ditemukan.',
            'position_id.required' => 'Jabatan wajib dipilih.',
            'position_id.exists' => 'Jabatan tidak ditemukan.',
            'manager_id.exists' => 'Atasan tidak ditemukan.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'tanggal_masuk.date' => 'Format tanggal masuk tidak valid.',
            'tanggal_keluar.date' => 'Format tanggal keluar tidak valid.',
            'tanggal_keluar.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal masuk.',
        ]);
    }

    private function formData(?Employee $employee = null): array
    {
        return [
            'departments' => Department::orderBy('nama')->get(),
            'positions' => Position::orderBy('nama')->get(),
            'managers' => Employee::with('user')
                ->where('aktif', true)
                ->when($employee, fn ($q) => $q->where('id', '!=', $employee->id))
                ->get()
                ->sortBy(fn ($e) => $e->user->name)
                ->values(),
        ];
    }

    private function pastikanAkses(User $user, Employee $employee): void
    {
        abort_unless(
            EmployeeAccess::can_access_employee($user, $employee->id),
            403,
            'Anda tidak memiliki akses ke data karyawan ini.'
        );
    }

    private function snapshot(Employee $employee): array
    {
        $employee = $employee->fresh(['user']);

        return [
            'name' => $employee->user->name,
            'username' => $employee->user->username,
            'role' => $employee->user->role,
            'nip' => $employee->nip,
            'department_id' => $employee->department_id,
            'position_id' => $employee->position_id,
            'manager_id' => $employee->manager_id,
            'tanggal_masuk' => $employee->tanggal_masuk?->toDateString(),
            'tanggal_keluar' => $employee->tanggal_keluar?->toDateString(),
            'aktif' => $employee->aktif,
        ];
    }
}
