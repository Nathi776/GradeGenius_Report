<?php

namespace App\Models;

use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'name',
        'code',
        'subject',
        'grade',
        'academic_year',
        'target',
    ];

    protected static function booted(): void
    {
        static::creating(function (SchoolClass $class): void {
            if (empty($class->code)) {
                $class->code = 'CLS-'.Str::upper(Str::random(6));
            }
            if (empty($class->academic_year)) {
                $class->academic_year = (int) date('Y');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'academic_year' => 'integer',
            'target' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function learners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_learner', 'school_class_id', 'learner_id')
            ->withPivot(['status', 'enrolled_at'])
            ->withTimestamps();
    }
}
