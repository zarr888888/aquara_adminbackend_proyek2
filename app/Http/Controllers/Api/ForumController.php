<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ForumPostResource;
use App\Models\CommunityPost;
use App\Models\CommunityComment;
use App\Models\PostLike;
use App\Support\CloudinaryUrl;
use App\Support\InboxNotifications;
use App\Traits\UploadsToCloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ForumController extends Controller
{
    use UploadsToCloudinary;

    public function index(Request $request)
    {
        $currentUserId = $request->routeIs('visitor.*') ? null : $request->user()->id;
        abort_if($currentUserId === null && $request->boolean('mine'), 401);

        $request->validate(['page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:50']);
        $posts = CommunityPost::with(['user:id,name,foto_profil', 'comments' => fn ($query) => ForumCommentController::presentation($query, $request)->whereNull('parent_id')->limit(3)])
            ->when($request->boolean('mine'), fn ($query) => $query->where('user_id', $currentUserId))
            ->withCount(['likes', 'comments'])
            ->withCount(['comments as root_comments_count' => fn ($query) => $query->whereNull('parent_id')])
            ->when($currentUserId !== null, fn ($query) => $query->withExists(['likes as is_liked_by_me' => fn ($likes) => $likes->where('user_id', $currentUserId)]))
            ->latest()->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 20));

        return response()->json(['success' => true, 'data' => ForumPostResource::collection($posts->getCollection()), 'meta' => [
            'current_page' => $posts->currentPage(), 'per_page' => $posts->perPage(),
            'total' => $posts->total(), 'last_page' => $posts->lastPage(),
        ]]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'content' => 'required|string|max:5000',
            'image' => 'nullable|image|max:5120',
        ]);
        
        $imagePath = $request->file('image')
            ? $this->uploadFotoToCloudinary($request->file('image'), 'samudera/forum-images')
            : null;
        
        DB::transaction(function () use ($request, $imagePath) {
            $post = CommunityPost::create([
                'user_id' => $request->user()->id,
                'author_name' => $request->user()->name,
                'content' => $request->content,
                'image' => $imagePath,
            ]);
            InboxNotifications::publication($post);
        });

        return response()->json(['success' => true]);
    }

    public function updatePost(Request $request, $id)
    {
        return DB::transaction(fn () => $this->updateActivePost($request, $id));
    }

    private function updateActivePost(Request $request, $id)
    {
        $post = CommunityPost::lockForUpdate()->find($id);
        if (!$post) return response()->json(['success' => false, 'message' => 'Not found'], 404);
        abort_unless((int) $post->user_id === (int) $request->user()->id, 403);

        $request->validate(['content' => 'required', 'image' => 'nullable|image|max:10240']);
        
        $changes = ['content' => $request->content];
        $oldImage = $post->image;
        if ($request->hasFile('image')) {
            $newImage = $this->uploadFotoToCloudinary($request->file('image'), 'samudera/forum-images');
            abort_unless(CloudinaryUrl::isCloudinaryUrl($newImage) && CloudinaryUrl::extractPath($newImage) !== null,
                503, 'Foto Forum tidak dapat diunggah. Silakan coba kembali.');
            $changes['image'] = $newImage;
        }

        abort_unless($post->update($changes), 500);
        if ($oldImage && isset($newImage) && $oldImage !== $newImage) {
            DB::afterCommit(fn () => $this->removeReplacedImage($oldImage, $newImage));
        }

        return response()->json(['success' => true]);
    }

    private function removeReplacedImage(string $oldImage, string $newImage): void
    {
        if (CloudinaryUrl::isCloudinaryUrl($oldImage)) {
            // Different versioned URLs can identify the same stored asset.
            if (CloudinaryUrl::extractPath($oldImage) !== CloudinaryUrl::extractPath($newImage)) {
                $this->deleteFotoFromCloudinary($oldImage);
            }

            return;
        }

        try {
            if (! Storage::disk('public')->delete($oldImage)) {
                Log::warning('Replaced legacy Forum photo could not be removed.');
            }
        } catch (\Throwable $exception) {
            Log::warning('Replaced legacy Forum photo could not be removed.', ['exception_type' => $exception::class]);
        }
    }

    public function destroy(Request $request, $id)
    {
        return DB::transaction(fn () => $this->deleteActivePost($request, $id));
    }

    private function deleteActivePost(Request $request, $id)
    {
        $post = CommunityPost::lockForUpdate()->find($id);
        
        if ($post) { 
            abort_unless((int) $post->user_id === (int) $request->user()->id, 403);
            
            $post->delete(); 
            
            return response()->json(['success' => true]); 
        }
        
        return response()->json(['success' => false], 404);
    }

    public function toggleLike(Request $request, $id)
    {
        $userId = $request->user()->id;
        $post = CommunityPost::find($id);
        if (!$post) return response()->json(['success' => false], 404);

        $existingLike = PostLike::where('user_id', $userId)->where('community_post_id', $id)->first();

        if ($existingLike) {
            $existingLike->delete(); 
            $status = 'unliked';
        } else {
            PostLike::create(['user_id' => $userId, 'community_post_id' => $id]); 
            $status = 'liked';
        }

        return response()->json(['success' => true, 'status' => $status]);
    }

    public function storeComment(Request $request, $id)
    {
        return app(ForumCommentController::class)->store($request, $id);
    }

    public function destroyComment(Request $request, $id)
    {
        $comment = CommunityComment::whereHas('post')->find($id);
        if ($comment) {
            abort_unless((int) $comment->user_id === (int) $request->user()->id, 403);
            $comment->delete();
            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false], 404);
    }
}
