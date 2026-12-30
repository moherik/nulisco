<?php

namespace App\Http\Controllers;

use App\Http\Requests\Post\StorePostImageRequest;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\Posts\MediaService;
use App\Services\Posts\PostService;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function __construct(
        protected PostService $posts,
        protected MediaService $media,
    ) {}

    /**
     * Display a post or an article with its reply thread.
     */
    public function show(Request $request, Post $post): Response
    {
        abort_unless(Gate::allows('view', $post), 404);

        $viewer = $request->user();
        $relations = ['author', 'media', 'category', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'quotedPost.tags', 'tags'];

        $root = $post;

        if ($post->isReply()) {
            $root = Post::query()
                ->with($relations)
                ->withViewerState($viewer)
                ->find($post->root_id ?? $post->parent_id);

            abort_if($root === null || ! Gate::allows('view', $root), 404);
        } else {
            $root->loadMissing($relations);
            $root = Post::query()
                ->with($relations)
                ->withViewerState($viewer)
                ->find($root->id);
        }

        $replies = Post::query()
            ->where('root_id', $root->id)
            ->published()
            ->visibleTo($viewer)
            ->with($relations)
            ->withViewerState($viewer)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return Inertia::render('PostShow', [
            'post' => PostResource::make($root)->resolve($request),
            'focus_id' => $post->id,
            'replies' => $this->buildTree($replies, $root->id, $request),
            'can_reply' => $request->user()?->can('create', Post::class) ?? false,
            'seo' => Seo::forPost($root),
        ]);
    }

    /**
     * Upload an image inserted directly into the article editor.
     */
    public function storeImage(StorePostImageRequest $request): JsonResponse
    {
        $file = $request->file('image');

        abort_unless($file instanceof UploadedFile, 422);

        return response()->json($this->media->storeInline($file), 201);
    }

    /**
     * Display the standalone composer page.
     */
    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('create', Post::class) ?? false, 403);

        $quotedPost = null;

        if ($quoteId = $request->integer('quote')) {
            $quoted = Post::query()
                ->with(['author', 'media', 'category'])
                ->find($quoteId);

            if ($quoted !== null && Gate::allows('view', $quoted)) {
                $quotedPost = PostResource::make($quoted)->resolve($request);
            }
        }

        return Inertia::render('PostComposer', [
            'quoted_post' => $quotedPost,
        ]);
    }

    /**
     * Store a newly created post, article, or reply.
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $parent = null;

        if (! empty($data['parent_id'])) {
            $parent = Post::findOrFail($data['parent_id']);
            abort_unless(Gate::allows('view', $parent), 404);
        }

        if (! empty($data['quoted_post_id'])) {
            $quoted = Post::find($data['quoted_post_id']);
            abort_if($quoted === null, 404);
            abort_unless(Gate::allows('view', $quoted), 404);
        }

        $cover = $request->file('cover');

        $post = $this->posts->create(
            $request->user(),
            $data,
            array_values(array_filter((array) $request->file('media', []))),
            $parent,
            $cover instanceof UploadedFile ? $cover : null,
        );

        if ($parent !== null) {
            return redirect()
                ->back()
                ->with('success', 'Balasan terkirim.');
        }

        return redirect()
            ->route('posts.show', $post->slug ?? $post->id)
            ->with('success', 'Artikel berhasil diterbitkan.');
    }

    /**
     * Show the form for editing the given post.
     */
    public function edit(Request $request, Post $post): Response
    {
        abort_unless($request->user()?->can('update', $post) ?? false, 403);

        $post->loadMissing(['author', 'media', 'category', 'tags']);

        return Inertia::render('PostEdit', [
            'post' => PostResource::make($post)->resolve($request),
        ]);
    }

    /**
     * Update the given post.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $data = $request->validated();

        $cover = $request->file('cover');

        $post = $this->posts->update(
            $post,
            $data,
            array_values(array_filter((array) $request->file('media', []))),
            array_values(array_map('intval', (array) ($data['remove_media'] ?? []))),
            $cover instanceof UploadedFile ? $cover : null,
            (bool) ($data['remove_cover'] ?? false),
        );

        return redirect()
            ->route('posts.show', $post->slug ?? $post->id)
            ->with('success', 'Perubahan berhasil disimpan.');
    }

    /**
     * Remove the given post.
     */
    public function destroy(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()?->can('delete', $post) ?? false, 403);

        $rootId = $post->root_id ?? $post->parent_id;

        $this->posts->delete($post);

        if ($rootId !== null) {
            return redirect()
                ->route('posts.show', $rootId)
                ->with('success', 'Balasan berhasil dihapus.');
        }

        return redirect()
            ->route('feed')
            ->with('success', 'Postingan berhasil dihapus.');
    }

    /**
     * Assemble a flat reply collection into a nested tree.
     *
     * @param  Collection<int, Post>  $replies
     * @return array<int, array<string, mixed>>
     */
    protected function buildTree(Collection $replies, int $rootId, Request $request): array
    {
        $grouped = $replies->groupBy('parent_id');

        $build = function (int $parentId) use (&$build, $grouped, $request): array {
            return $grouped->get($parentId, collect())
                ->map(fn (Post $reply): array => [
                    ...PostResource::make($reply)->resolve($request),
                    'replies' => $build($reply->id),
                ])
                ->values()
                ->all();
        };

        return $build($rootId);
    }
}
