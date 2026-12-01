<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    // 資料をダウンロードできるのは、教務課と、その授業の履修が承認済みの学生だけ
    public function download(User $user, Material $material): bool
    {
        return $material->course->isMaterialOpenTo($user);
    }
}
