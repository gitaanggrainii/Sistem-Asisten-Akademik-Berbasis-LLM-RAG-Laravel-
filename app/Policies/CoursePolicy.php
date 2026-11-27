<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/** Mahasiswa hanya boleh mengakses mata kuliah miliknya sendiri. */
class CoursePolicy
{
    public function view(User $user, Course $course): bool
    {
        return $user->id === $course->user_id;
    }

    public function update(User $user, Course $course): bool
    {
        return $user->id === $course->user_id;
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->id === $course->user_id;
    }
}
