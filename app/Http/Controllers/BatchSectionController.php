<?php

namespace App\Http\Controllers;

use App\Models\BatchSection;
use Illuminate\Http\Request;

class BatchSectionController extends Controller
{
    private const COURSE_RELATIONS = ['category', 'instructor:id,name,headline,bio,avatar,is_active'];

    /** Public: the section for the home page; featured course only when it is published. */
    public function show()
    {
        $section = BatchSection::current();

        if (! $section->is_active) {
            return $this->success('Batch section is hidden', null);
        }

        $course = $section->featured_course_id
            ? $section->featuredCourse()->published()->with(self::COURSE_RELATIONS)->first()
            : null;

        return $this->success('Batch section retrieved successfully', $this->payload($section, $course));
    }

    /** Admin: the section as configured, regardless of visibility or course status. */
    public function adminShow()
    {
        $section = BatchSection::current();
        $course = $section->featured_course_id
            ? $section->featuredCourse()->with(self::COURSE_RELATIONS)->first()
            : null;

        return $this->success('Batch section retrieved successfully', $this->payload($section, $course));
    }

    public function update(Request $request)
    {
        $this->validate($request, [
            'badge' => 'required|string|max:60',
            'heading' => 'required|string|max:160',
            'subheading' => 'nullable|string|max:160',
            'items' => 'nullable|array|max:6',
            'items.*.title' => 'required|string|max:80',
            'items.*.subtitle' => 'nullable|string|max:120',
            'items.*.icon' => 'nullable|in:book,book-open,award,video',
            'items.*.link' => 'nullable|string|max:255',
            'cta_label' => 'nullable|string|max:60',
            'cta_link' => 'nullable|string|max:255',
            'featured_course_id' => 'nullable|integer|exists:courses,id',
            'is_active' => 'boolean',
        ]);

        $section = BatchSection::current();
        $section->update([
            'badge' => $request->badge,
            'heading' => $request->heading,
            'subheading' => $request->subheading,
            'items' => collect($request->input('items', []))->map(fn ($i) => [
                'title' => $i['title'],
                'subtitle' => $i['subtitle'] ?? null,
                'icon' => $i['icon'] ?? 'book',
                'link' => $i['link'] ?? null,
            ])->values()->all(),
            'cta_label' => $request->cta_label,
            'cta_link' => $request->cta_link,
            'featured_course_id' => $request->featured_course_id,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->adminShow();
    }

    private function payload(BatchSection $section, $course): array
    {
        return array_merge($section->only([
            'id', 'badge', 'heading', 'subheading', 'items', 'cta_label', 'cta_link', 'featured_course_id', 'is_active',
        ]), ['featured_course' => $course]);
    }
}
