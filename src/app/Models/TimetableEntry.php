<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    // status と decided_at は、承認・却下の処理の中で1項目ずつ代入して保存する
    protected $fillable = [
        'course_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // 画面に出す状態の名前
    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => '申請中',
            'approved' => '承認',
            'rejected' => '却下',
            default => $this->status,
        };
    }
}
