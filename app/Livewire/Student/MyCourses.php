<?php

namespace App\Livewire\Student;

use App\Authorization\RoleName;
use App\Models\Course;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantAccess;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Menampilkan daftar kursus berstatus published yang sedang diikuti siswa.
 */
class MyCourses extends Component
{
    public int $tenantId;

    public function mount(int $tenantId): void
    {
        $this->tenantId = $tenantId;
        $this->authorizeStudent();
    }

    public function render(): View
    {
        $student = $this->authorizeStudent();

        $courses = Course::query()
            ->visibleTo($student)
            ->with(['teachers:id,name'])
            ->withCount('modules')
            ->orderBy('title')
            ->get();

        return view('livewire.student.my-courses', [
            'courses' => $courses,
        ]);
    }

    private function authorizeStudent(): User
    {
        $user = auth()->user();

        abort_unless(
            $user instanceof User
            && (int) $user->tenant_id === $this->tenantId
            && $user->roleName() === RoleName::Siswa
            && app(TenantAccess::class)->denialReasonFor($user) === null,
            403,
            'Halaman ini khusus untuk siswa.'
        );

        Tenant::query()->findOrFail($this->tenantId);

        return $user;
    }
}
