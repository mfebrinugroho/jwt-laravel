<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Database\Eloquent\Collection;

class PostService
{
  public function getAllPosts(): Collection
  {
    return Post::with('author')
      ->latest()
      ->get();
  }

  public function getPostById(int $id): Post
  {
    return Post::with('author')
      ->findOrFail($id);
  }

  public function createPost(array $data): Post
  {
    $post = Post::create($data);

    return $post->load('author');
  }

  public function updatePost(int $id, array $data): Post
  {
    $post = Post::findOrFail($id);

    $post->update($data);

    return $post->load('author');
  }

  public function deletePost(int $id): bool
  {
    $post = Post::findOrFail($id);

    return $post->delete();
  }
}
