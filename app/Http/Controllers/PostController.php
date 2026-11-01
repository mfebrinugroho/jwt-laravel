<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostRequest;
use App\Http\Resources\PostResource;
use App\Services\PostService;

class PostController extends Controller
{
    public function __construct(
        private PostService $postService,
    ) {}

    public function index()
    {
        $posts = $this->postService->getAllPosts();

        return response()->json([
            'success' => true,
            'message' => 'Posts retrieved successfully',
            'data' => PostResource::collection($posts),
        ], 200);
    }

    public function store(PostRequest $request)
    {
        $validatedData = $request->validated();

        $validatedData['author_id'] = $request->user()->id;

        $post = $this->postService->createPost($validatedData);

        return response()->json([
            'success' => true,
            'message' => 'Post created successfully',
            'data' => new PostResource($post),
        ], 201);
    }

    public function show(string $id)
    {
        $post = $this->postService->getPostById($id);

        return response()->json([
            'success' => true,
            'message' => 'Post retrieved successfully',
            'data' => new PostResource($post),
        ], 200);
    }

    public function update(PostRequest $request, int $id)
    {
        $validatedData = $request->validated();

        $validatedData['author_id'] = $request->user()->id;

        $post = $this->postService->updatePost($id, $validatedData);

        return response()->json([
            'success' => true,
            'message' => 'Post updated successfully',
            'data' => new PostResource($post),
        ], 200);
    }

    public function destroy(int $id)
    {
        $this->postService->deletePost($id);

        return response()->json([
            'success' => true,
            'message' => 'Post deleted successfully',
        ], 200);
    }
}
