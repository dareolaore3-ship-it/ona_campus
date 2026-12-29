<?php

namespace App\Http\Controllers\Campus;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\GalleryImage;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Public website content an institution publishes: news, campus life stories and a photo gallery. */
class ContentController extends Controller
{
    use ActsForInstitution;

    public function index()
    {
        return view('campus.content.index', [
            'posts' => Post::with('author')->latest()->paginate(20),
            'gallery' => GalleryImage::orderBy('sort_order')->latest()->get(),
            'institution' => $this->institution(),
        ]);
    }

    public function edit(Post $post)
    {
        return view('campus.content.edit', ['post' => $post]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePost($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['author_id'] = $request->user()->id;
        $data['image_path'] = $request->file('image')?->store('posts/' . $this->institutionId(), 'public');
        $data['published_at'] = $request->boolean('publish') ? now() : null;
        unset($data['image'], $data['publish']);
        $post = Post::create($data);
        ActivityLog::log('content.post_created', "Post \"{$post->title}\" created", ['entity_type' => Post::class, 'entity_id' => $post->id]);

        return redirect()->route('content.index')->with('success', $post->published_at ? 'Published on your public site.' : 'Saved as a draft.');
    }

    public function update(Request $request, Post $post)
    {
        $data = $this->validatePost($request);
        if ($request->hasFile('image')) {
            if ($post->image_path && ! str_starts_with($post->image_path, 'images/')) {
                Storage::disk('public')->delete($post->image_path);
            }
            $data['image_path'] = $request->file('image')->store('posts/' . $this->institutionId(), 'public');
        }
        $data['published_at'] = $request->boolean('publish') ? ($post->published_at ?? now()) : null;
        unset($data['image'], $data['publish']);
        $post->update($data);

        return redirect()->route('content.index')->with('success', 'Post updated.');
    }

    public function destroy(Post $post)
    {
        if ($post->image_path && ! str_starts_with($post->image_path, 'images/')) {
            Storage::disk('public')->delete($post->image_path);
        }
        $post->delete();

        return back()->with('success', 'Post deleted.');
    }

    public function storeImage(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'caption' => 'nullable|string|max:300',
            'credit' => 'nullable|string|max:150',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        GalleryImage::create([
            'title' => $data['title'], 'caption' => $data['caption'] ?? null, 'credit' => $data['credit'] ?? null,
            'image_path' => $request->file('image')->store('gallery/' . $this->institutionId(), 'public'),
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Photo added to the gallery.');
    }

    public function destroyImage(GalleryImage $image)
    {
        if (! str_starts_with($image->image_path, 'images/')) {
            Storage::disk('public')->delete($image->image_path);
        }
        $image->delete();

        return back()->with('success', 'Photo removed.');
    }

    private function validatePost(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(Post::TYPES))],
            'title' => 'required|string|max:200',
            'excerpt' => 'nullable|string|max:300',
            'body' => 'required|string|max:50000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'image_credit' => 'nullable|string|max:150',
            'publish' => 'nullable|boolean',
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $i = 2;
        while (Post::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
