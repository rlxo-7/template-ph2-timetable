<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    public $timestamps = false;

    public function timetableEntries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function tags(): BelongsToMany
    {
    return $this->belongsToMany(Tag::class, 'course_tag', 'course_id', 'tag_id');
    }

    public function students(): BelongsToMany
    {
        // 承認済みの学生だけを受講者として扱う（申請中・却下は含めない）
        return $this->belongsToMany(User::class, 'timetable_entries', 'course_id', 'user_id')
            ->wherePivot('status', 'approved');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites');
    }
}
