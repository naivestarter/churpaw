<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        foreach (json_decode(file_get_contents(__DIR__.'/data/posts.json'), true) as $row) {
            $row['published_at'] = $row['date'];
            $row['body'] = implode("\n", $row['body']);
            unset($row['date']);
            Post::updateOrCreate(['slug' => $row['slug']], $row);
        }
    }
}
