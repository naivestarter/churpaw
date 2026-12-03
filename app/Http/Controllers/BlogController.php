<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'cat' => ['nullable', 'string', 'max:60'],
        ]);

        $posts = Post::published()->latestFirst()->search($data['q'] ?? null)->tagged($data['cat'] ?? null)->get();

        return view('pages.blog.index', [
            'posts' => $posts,
            'q' => $data['q'] ?? '',
            'cat' => $data['cat'] ?? '',
            'recent' => Post::published()->latestFirst()->take(3)->get(),
            'tags' => Post::published()->get()->flatMap->tags->countBy()->sortKeys(),
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless($post->is_published && $post->published_at->lte(now()), 404);

        return view('pages.blog.show', [
            'post' => $post,
            'recent' => Post::published()->where('id', '!=', $post->id)->latestFirst()->take(3)->get(),
            'similar' => $post->similar(),
            'newer' => $post->newer(),
            'older' => $post->older(),
        ]);
    }
}
