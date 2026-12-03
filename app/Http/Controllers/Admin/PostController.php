<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\HtmlSanitizer;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    use Concerns;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['published', 'draft'], true) ? $request->query('status') : 'all';

        $posts = Post::latestFirst()->search($q)
            ->when($status === 'published', fn ($w) => $w->where('is_published', true))
            ->when($status === 'draft', fn ($w) => $w->where('is_published', false))
            ->paginate(12)->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts, 'q' => $q, 'status' => $status,
            'counts' => ['all' => Post::count(), 'published' => Post::where('is_published', true)->count(), 'draft' => Post::where('is_published', false)->count()],
        ]);
    }

    public function create()
    {
        return view('admin.posts.form', ['post' => new Post(['is_published' => false, 'published_at' => now(), 'tags' => []]), 'suggestions' => $this->suggestions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->payload($request);
        $data['slug'] = $this->uniqueSlug(Post::class, $data['slug'] ?? null, $data['title']);
        $data['image'] = ImageStore::sync($request->file('image'), false, null, 'posts', 'img/page-hero.jpg');
        $post = Post::create($data);

        return redirect()->route('admin.posts.edit', $post)->with('status', $post->is_published ? 'Post published.' : 'Draft saved.');
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', ['post' => $post, 'suggestions' => $this->suggestions()]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $this->payload($request);
        $data['slug'] = $this->uniqueSlug(Post::class, $data['slug'] ?? null, $data['title'], $post->id);
        $data['image'] = ImageStore::sync($request->file('image'), $request->boolean('remove_image'), $post->image, 'posts', 'img/page-hero.jpg');
        $post->update($data);

        return back()->with('status', 'Changes saved.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        ImageStore::forget($post->image);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('status', "“{$post->title}” was deleted.");
    }

    public function toggle(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        $post->update(['is_published' => ! $post->is_published]);
        $msg = $post->is_published ? 'Post published.' : 'Post moved back to drafts.';

        return $request->expectsJson() ? response()->json(['message' => $msg, 'value' => $post->is_published]) : back()->with('status', $msg);
    }

    /** Shows the post exactly as visitors will see it, even while it is still a draft. */
    public function preview(Post $post)
    {
        return view('pages.blog.show', [
            'post' => $post,
            'recent' => Post::published()->where('id', '!=', $post->id)->latestFirst()->take(3)->get(),
            'similar' => $post->similar(),
            'newer' => $post->newer(),
            'older' => $post->older(),
            'preview' => true,
        ]);
    }

    private function payload(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'published_at' => ['required', 'date'],
            'tags' => ['required', 'string'],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:200000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ], [
            'tags.required' => 'Add at least one tag.',
            'excerpt.required' => 'Write a short summary (shown on the blog list).',
            'slug.regex' => 'Use lowercase letters, numbers and dashes only.',
        ]);

        $body = HtmlSanitizer::clean($data['body']);
        if (HtmlSanitizer::text($body) === '') {
            throw ValidationException::withMessages(['body' => 'The post body cannot be empty.']);
        }

        return [
            'title' => $data['title'],
            'slug' => $data['slug'] ?? null,
            'published_at' => $data['published_at'],
            'tags' => $this->splitList($data['tags'], 6),
            'excerpt' => $data['excerpt'],
            'body' => $body,
            'is_published' => $request->boolean('is_published'),
        ];
    }

    private function suggestions(): array
    {
        return Post::pluck('tags')->flatten()->unique()->sort()->values()->all();
    }
}
