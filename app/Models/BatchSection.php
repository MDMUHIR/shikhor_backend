<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchSection extends Model
{
    protected $fillable = [
        'badge', 'heading', 'subheading', 'items', 'cta_label', 'cta_link',
        'featured_course_id', 'is_active',
    ];

    protected $casts = [
        'items' => 'array',
        'is_active' => 'boolean',
    ];

    public function featuredCourse()
    {
        return $this->belongsTo(Course::class, 'featured_course_id');
    }

    /** The section is a single row; create it with defaults on first use. */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([
            'subheading' => 'Book your seat now!',
            'cta_label' => 'See All Courses',
            'cta_link' => '/courses',
            'items' => [],
        ]);
    }
}
