<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\Tag;
use App\Services\StoryNotificationService;
use App\Support\HtmlSanitizer;
use App\Support\SlugGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ArticleController extends Controller
{
    use ScopesToAllowedCities;

    public function __construct(private readonly StoryNotificationService $notificationService)
    {
    }

    public function index(Request $request)
    {
        $showTrashed = $request->boolean('trashed') && Auth::user()->hasPermission('articles.delete');
        $query = ($showTrashed ? Article::onlyTrashed() : Article::query())
            ->with(['category', 'city', 'tags'])
            ->latest();

        $this->applyCityReadScope($query);

        if ($request->filled('search')) {
            $s = addcslashes((string) $request->search, '%_');
            $query->where(function ($q) use ($s): void {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('author_name', 'like', "%{$s}%")
                    ->orWhere('excerpt', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $activeCityId = $this->effectiveAdminCityId();
        $allowedCityIds = $this->allowedCityIds();
        if (!$activeCityId && $request->filled('city_id')) {
            $requestedCity = (int) $request->city_id;
            if ($allowedCityIds === null || in_array($requestedCity, $allowedCityIds, true)) {
                $query->where('city_id', $requestedCity);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $articles = $query->paginate(15)->withQueryString();
        $categories = Category::forCity($activeCityId)->orderBy('name')->get();
        $cities = $this->accessibleCities();
        $trashedCount = $this->applyCityReadScope(Article::onlyTrashed())->count();

        return view('admin.articles.index', compact('articles', 'categories', 'cities', 'activeCityId', 'showTrashed', 'trashedCount'));
    }

    public function create()
    {
        $selectedCityId = $this->effectiveAdminCityId();
        $categories = Category::forCity($selectedCityId)->orderBy('name')->get();
        $cities = $this->accessibleCities();
        $tags = Tag::forCity($selectedCityId)->orderBy('name')->get();

        return view('admin.articles.create', compact('categories', 'cities', 'tags', 'selectedCityId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:articles,slug'],
            'excerpt' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'author_bio' => ['nullable', 'string'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'type' => ['required', 'in:article,story,in-city,the-list'],
            'section' => ['required', 'in:icons,rising,voices,general'],
            'status' => ['required', 'in:draft,published,archived'],
            'is_cover' => ['boolean'],
            'is_featured' => ['boolean'],
            'read_time' => ['nullable', 'string', 'max:50'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            'author_avatar_file' => ['nullable', 'image', 'max:2048'],
            'gallery_images_files' => ['nullable', 'array'],
            'gallery_images_files.*' => ['image', 'max:5120'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
        ]);

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null);

        if (!Auth::user()->hasPermission('articles.publish') && $validated['status'] === 'published') {
            $validated['status'] = 'draft';
        }

        $validated['slug'] = SlugGenerator::unique(
            Article::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['title']
        );
        if (isset($validated['body'])) {
            $validated['body'] = HtmlSanitizer::clean($validated['body']);
        }

        $validated['is_cover'] = $request->boolean('is_cover');
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('cover_image_file')) {
            $path = $request->file('cover_image_file')->store('articles', 'public');
            $validated['cover_image'] = '/storage/' . $path;
        }
        if ($request->hasFile('pdf_file')) {
            $pdfPath = $request->file('pdf_file')->store('articles/pdfs', 'public');
            $validated['pdf_path'] = '/storage/' . $pdfPath;
        }
        if ($request->hasFile('author_avatar_file')) {
            $path = $request->file('author_avatar_file')->store('articles/avatars', 'public');
            $validated['author_avatar'] = '/storage/' . $path;
        }
        if ($request->hasFile('gallery_images_files')) {
            $gallery = [];
            foreach ($request->file('gallery_images_files') as $gFile) {
                $gallery[] = '/storage/' . $gFile->store('articles/gallery', 'public');
            }
            $validated['gallery_images'] = $gallery;
        }

        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        unset($validated['cover_image_file'], $validated['pdf_file'], $validated['author_avatar_file'], $validated['gallery_images_files'], $validated['tags']);

        $article = Article::create($validated);

        if ($request->filled('tags')) {
            $article->tags()->sync($request->tags);
        }

        $notified = $this->notificationService->notifyForArticle($article, !$request->boolean('notify_subscribers'));

        $msg = 'Article created successfully.';
        if ($notified > 0) {
            $msg .= " Notification sent to {$notified} subscriber(s).";
        }

        return redirect()->route('admin.articles.index')->with('success', $msg);
    }

    public function show($id)
    {
        return redirect()->route('admin.articles.edit', $id);
    }

    public function edit($id)
    {
        $article = Article::with('tags')->findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);

        $selectedCityId = $this->effectiveAdminCityId() ?: $article->city_id;
        $categories = Category::forCity($selectedCityId)->orderBy('name')->get();
        $cities = $this->accessibleCities();
        $tags = Tag::forCity($selectedCityId)->orderBy('name')->get();

        return view('admin.articles.edit', compact('article', 'categories', 'cities', 'tags', 'selectedCityId'));
    }

    public function update(Request $request, $id)
    {
        $article = Article::findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:articles,slug,' . $article->id],
            'excerpt' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'author_bio' => ['nullable', 'string'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'type' => ['required', 'in:article,story,in-city,the-list'],
            'section' => ['required', 'in:icons,rising,voices,general'],
            'status' => ['required', 'in:draft,published,archived'],
            'is_cover' => ['boolean'],
            'is_featured' => ['boolean'],
            'read_time' => ['nullable', 'string', 'max:50'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            'author_avatar_file' => ['nullable', 'image', 'max:2048'],
            'gallery_images_files' => ['nullable', 'array'],
            'gallery_images_files.*' => ['image', 'max:5120'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
        ]);

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $article->city_id);

        if (!Auth::user()->hasPermission('articles.publish') && $validated['status'] === 'published' && $article->status !== 'published') {
            $validated['status'] = $article->status ?: 'draft';
        }

        $validated['slug'] = SlugGenerator::unique(
            Article::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['title'],
            $article->id
        );
        if (isset($validated['body'])) {
            $validated['body'] = HtmlSanitizer::clean($validated['body']);
        }
        $validated['is_cover'] = $request->boolean('is_cover');
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('cover_image_file')) {
            $path = $request->file('cover_image_file')->store('articles', 'public');
            $validated['cover_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_cover_image_file')) {
            $validated['cover_image'] = null;
        }
        if ($request->hasFile('pdf_file')) {
            $pdfPath = $request->file('pdf_file')->store('articles/pdfs', 'public');
            $validated['pdf_path'] = '/storage/' . $pdfPath;
        } elseif ($request->boolean('remove_pdf_file')) {
            $validated['pdf_path'] = null;
        }
        if ($request->hasFile('author_avatar_file')) {
            $path = $request->file('author_avatar_file')->store('articles/avatars', 'public');
            $validated['author_avatar'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_author_avatar_file')) {
            $validated['author_avatar'] = null;
        }
        if ($request->hasFile('gallery_images_files')) {
            $gallery = is_array($article->gallery_images) ? $article->gallery_images : [];
            foreach ($request->file('gallery_images_files') as $gFile) {
                $gallery[] = '/storage/' . $gFile->store('articles/gallery', 'public');
            }
            $validated['gallery_images'] = $gallery;
        }

        if ($validated['status'] === 'published' && !$article->published_at) {
            $validated['published_at'] = now();
        }

        unset($validated['cover_image_file'], $validated['pdf_file'], $validated['author_avatar_file'], $validated['gallery_images_files'], $validated['tags']);

        $article->update($validated);

        if ($request->has('tags')) {
            $article->tags()->sync($request->tags ?? []);
        }

        $notified = $this->notificationService->notifyForArticle($article->fresh(), !$request->boolean('notify_subscribers'));

        $msg = 'Article updated successfully.';
        if ($notified > 0) {
            $msg .= " Notification sent to {$notified} subscriber(s).";
        }

        return redirect()->route('admin.articles.index')->with('success', $msg);
    }

    public function destroy($id)
    {
        $article = Article::findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);
        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', 'Article moved to trash.');
    }

    public function restore($id)
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);
        $article->restore();

        return redirect()->route('admin.articles.index', ['trashed' => 1])->with('success', 'Article restored.');
    }

    public function forceDestroy($id)
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);
        $article->tags()->detach();
        $article->forceDelete();

        return redirect()->route('admin.articles.index', ['trashed' => 1])->with('success', 'Article permanently deleted.');
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:publish,draft,archive,delete,restore,force_delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $action = $validated['action'];
        $user = Auth::user();

        if (in_array($action, ['delete', 'restore', 'force_delete'], true) && !$user->hasPermission('articles.delete')) {
            abort(403, 'You do not have permission to delete or restore articles.');
        }

        if (in_array($action, ['publish', 'draft', 'archive'], true) && !$user->hasPermission('articles.publish')) {
            abort(403, 'You do not have permission to publish or change status in bulk.');
        }

        $ids = $validated['ids'];
        $allowed = $this->allowedCityIds();
        $count = 0;

        if ($action === 'restore') {
            $query = Article::onlyTrashed()->whereIn('id', $ids);
            if ($allowed !== null) {
                $query->whereIn('city_id', $allowed);
            }
            $count = $query->restore();
        } elseif ($action === 'force_delete') {
            $query = Article::onlyTrashed()->whereIn('id', $ids);
            if ($allowed !== null) {
                $query->whereIn('city_id', $allowed);
            }
            foreach ($query->get() as $item) {
                $item->tags()->detach();
                $item->forceDelete();
                $count++;
            }
        } elseif ($action === 'delete') {
            $query = Article::whereIn('id', $ids);
            if ($allowed !== null) {
                $query->whereIn('city_id', $allowed);
            }
            $count = $query->delete();
        } else {
            $statusMap = ['publish' => 'published', 'draft' => 'draft', 'archive' => 'archived'];
            $newStatus = $statusMap[$action];
            $query = Article::whereIn('id', $ids);
            if ($allowed !== null) {
                $query->whereIn('city_id', $allowed);
            }

            foreach ($query->get() as $item) {
                $updates = ['status' => $newStatus];
                if ($newStatus === 'published' && !$item->published_at) {
                    $updates['published_at'] = now();
                }
                $item->update($updates);
                if ($newStatus === 'published') {
                    $this->notificationService->notifyForArticle($item->fresh());
                }
                $count++;
            }
        }

        return back()->with('success', "Bulk action applied to {$count} article(s).");
    }
}
