<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroSlide;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HeroSlideController extends Controller
{
    use Concerns;

    public function index()
    {
        return view('admin.slides.index', ['slides' => HeroSlide::ordered()->get()]);
    }

    public function create()
    {
        return view('admin.slides.form', ['slide' => new HeroSlide(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->payload($request, true);
        $data['image'] = ImageStore::store($request->file('image'), 'slides');
        $data['sort'] = (HeroSlide::max('sort') ?? -1) + 1;
        $slide = HeroSlide::create($data);

        return redirect()->route('admin.slides.edit', $slide)->with('status', 'Slide created.');
    }

    public function edit(HeroSlide $slide)
    {
        return view('admin.slides.form', ['slide' => $slide]);
    }

    public function update(Request $request, HeroSlide $slide): RedirectResponse
    {
        $data = $this->payload($request, false);
        $data['image'] = ImageStore::sync($request->file('image'), false, $slide->image, 'slides', $slide->image);
        $slide->update($data);

        return back()->with('status', 'Changes saved.');
    }

    public function destroy(HeroSlide $slide): RedirectResponse
    {
        ImageStore::forget($slide->image);
        $slide->delete();

        return redirect()->route('admin.slides.index')->with('status', 'Slide deleted.');
    }

    public function toggle(Request $request, HeroSlide $slide): JsonResponse|RedirectResponse
    {
        $slide->update(['is_active' => ! $slide->is_active]);
        $msg = $slide->is_active ? 'Slide is live on the home page.' : 'Slide hidden from the home page.';

        return $request->expectsJson() ? response()->json(['message' => $msg, 'value' => $slide->is_active]) : back()->with('status', $msg);
    }

    public function move(Request $request, HeroSlide $slide): RedirectResponse
    {
        $this->reorder($slide, $request->validate(['dir' => ['required', 'in:up,down']])['dir']);

        return back();
    }

    private function payload(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'text' => ['nullable', 'string', 'max:300'],
            'button_label' => ['nullable', 'string', 'max:40', 'required_with:button_url'],
            'button_url' => ['nullable', 'string', 'max:255', 'regex:~^(/|https?://)~i', 'required_with:button_label'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], [
            'button_url.regex' => 'Start with / for a page on this site (e.g. /shop) or https:// for another site.',
            'button_label.required_with' => 'Give the button a label, or clear the link.',
            'button_url.required_with' => 'Add the page the button should open, or clear the label.',
        ]);

        return [
            'title' => $data['title'],
            'text' => $data['text'] ?? null,
            'button_label' => $data['button_label'] ?? null,
            'button_url' => $data['button_url'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
