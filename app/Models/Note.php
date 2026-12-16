<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    use SoftDeletes;

    public const CATEGORY_WORK = 'work';
    public const CATEGORY_STUDY = 'study';
    public const CATEGORY_PERSONAL = 'personal';
    public const CATEGORY_IDEAS = 'ideas';

    public const COLOR_DEFAULT = 'default';
    public const COLOR_BLUE = 'blue';
    public const COLOR_AMBER = 'amber';
    public const COLOR_GREEN = 'green';
    public const COLOR_ROSE = 'rose';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'title',
        'content',
        'category',
        'color',
        'priority',
        'is_pinned',
        'is_done',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_done' => 'boolean',
        ];
    }

    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_PERSONAL => 'Личное',
            self::CATEGORY_WORK => 'Работа',
            self::CATEGORY_STUDY => 'Учёба',
            self::CATEGORY_IDEAS => 'Идеи',
        ];
    }

    public static function colorOptions(): array
    {
        return [
            self::COLOR_DEFAULT => 'Обычная',
            self::COLOR_BLUE => 'Голубая',
            self::COLOR_AMBER => 'Жёлтая',
            self::COLOR_GREEN => 'Зелёная',
            self::COLOR_ROSE => 'Розовая',
        ];
    }

    public static function priorityOptions(): array
    {
        return [
            self::PRIORITY_LOW => 'Низкий',
            self::PRIORITY_MEDIUM => 'Средний',
            self::PRIORITY_HIGH => 'Высокий',
        ];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_pinned')->latest();
    }
}