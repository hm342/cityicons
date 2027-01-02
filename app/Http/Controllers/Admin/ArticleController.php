<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Services\AdminAuditLogger;
use App\Services\StoryNotificationService;
use App\Support\HtmlSanitizer;
use App\Support\SlugGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
            $s = addcslashes((string) $request->search, '\\%_');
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
        $cities = $this->accessibleCities();
        $allowedCityIds = $this->allowedCityIds();
        $categories = Category::where('is_active', true)
            ->when($allowedCityIds !== null, fn ($q) => $q->where(fn ($cq) => $cq->whereNull('city_id')->orWhereIn('city_id', $allowedCityIds)))
            ->orderByRaw("CASE WHEN type = 'article' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $tags = Tag::orderBy('name')->get();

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
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'type' => ['nullable', 'in:article,story,in-city,the-list'],
            'section' => ['nullable', 'in:icons,rising,voices,general'],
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

        $validated['type'] = $validated['type'] ?? 'article';
        $categoryIds = $request->has('category_ids')
            ? array_values(array_unique(array_filter(array_map('intval', $request->input('category_ids', [])))))
            : (!empty($validated['category_id']) ? [(int) $validated['category_id']] : []);
        $categoryIds = $this->filterAllowedCategoryIds($categoryIds);
        $validated['category_id'] = $categoryIds[0] ?? null;

        if ($request->filled('tags')) {
            $request->merge(['tags' => $this->filterAllowedTagIds(array_map('intval', $request->input('tags', [])))]);
        }

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null, $request->has('city_id'));
        $validated['section'] = $validated['section'] ?? 'general';
        $canPublish = Auth::user()->hasPermission('articles.publish');

        if (!$canPublish) {
            $validated['status'] = 'draft';
        }

        $validated['slug'] = SlugGenerator::unique(
            Article::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['title']
        );
        if (isset($validated['body'])) {
            $validated['body'] = HtmlSanitizer::clean($validated['body']);
        }

        $validated['is_cover'] = $canPublish && $request->boolean('is_cover');
        $validated['is_featured'] = $canPublish && $request->boolean('is_featured');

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

        unset($validated['cover_image_file'], $validated['pdf_file'], $validated['author_avatar_file'], $validated['gallery_images_files'], $validated['tags'], $validated['category_ids']);

        $article = DB::transaction(function () use ($validated, $categoryIds, $request): Article {
            $created = Article::create($validated);
            $created->categories()->sync($categoryIds);

            if ($request->filled('tags')) {
                $created->tags()->sync($request->tags);
            }

            return $created;
        });

        $shouldNotify = $canPublish && $request->boolean('notify_subscribers');
        $notified = $this->notificationService->notifyForArticle($article, true, $shouldNotify);

        AdminAuditLogger::record('article.created', 'article', $article->id, $article->city_id ? (int) $article->city_id : null, [
            'title' => $article->title,
            'status' => $article->status,
            'notified' => $notified,
        ]);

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
        $article = Article::with(['categories', 'tags'])->findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);

        $selectedCityId = $this->effectiveAdminCityId() ?: $article->city_id;
        $allowedCityIds = $this->allowedCityIds();
        $categories = Category::where('is_active', true)
            ->when($allowedCityIds !== null, fn ($q) => $q->where(fn ($cq) => $cq->whereNull('city_id')->orWhereIn('city_id', $allowedCityIds)))
            ->orderByRaw("CASE WHEN type = 'article' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $cities = $this->accessibleCities();
        $tags = Tag::orderBy('name')->get();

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
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'type' => ['nullable', 'in:article,story,in-city,the-list'],
            'section' => ['nullable', 'in:icons,rising,voices,general'],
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
            'remove_gallery_images' => ['nullable', 'array'],
            'remove_gallery_images.*' => ['string', 'max:500'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
        ]);

        $validated['type'] = $validated['type'] ?? $article->type ?? 'article';
        $categoryIds = ($request->has('category_ids') || $request->boolean('category_ids_present'))
            ? array_values(array_unique(array_filter(array_map('intval', $request->input('category_ids', [])))))
            : ($request->has('category_id')
                ? (!empty($validated['category_id']) ? [(int) $validated['category_id']] : [])
                : $article->categories()->pluck('categories.id')->all());
        $categoryIds = $this->filterAllowedCategoryIds($categoryIds);
        $validated['category_id'] = $categoryIds[0] ?? null;

        if ($request->filled('tags')) {
            $request->merge(['tags' => $this->filterAllowedTagIds(array_map('intval', $request->input('tags', [])))]);
        }

        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $article->city_id, $request->has('city_id'));
        $validated['section'] = $validated['section'] ?? $article->section ?? 'general';
        $canPublish = Auth::user()->hasPermission('articles.publish');

        if (!$canPublish) {
            $validated['status'] = $article->status === 'published' ? 'published' : 'draft';
        }

        $validated['slug'] = SlugGenerator::unique(
            Article::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['title'],
            $article->id
        );
        if (isset($validated['body'])) {
            $validated['body'] = HtmlSanitizer::clean($validated['body']);
        }
        $validated['is_cover'] = $canPublish ? $request->boolean('is_cover') : (bool) $article->is_cover;
        $validated['is_featured'] = $canPublish ? $request->boolean('is_featured') : (bool) $article->is_featured;

        $filesToDelete = [];

        if ($request->hasFile('cover_image_file')) {
            $filesToDelete[] = $article->cover_image;
            $path = $request->file('cover_image_file')->store('articles', 'public');
            $validated['cover_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_cover_image_file')) {
            $filesToDelete[] = $article->cover_image;
            $validated['cover_image'] = null;
        }
        if ($request->hasFile('pdf_file')) {
            $filesToDelete[] = $article->pdf_path;
            $pdfPath = $request->file('pdf_file')->store('articles/pdfs', 'public');
            $validated['pdf_path'] = '/storage/' . $pdfPath;
        } elseif ($request->boolean('remove_pdf_file')) {
            $filesToDelete[] = $article->pdf_path;
            $validated['pdf_path'] = null;
        }
        if ($request->hasFile('author_avatar_file')) {
            $filesToDelete[] = $article->author_avatar;
            $path = $request->file('author_avatar_file')->store('articles/avatars', 'public');
            $validated['author_avatar'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_author_avatar_file')) {
            $filesToDelete[] = $article->author_avatar;
            $validated['author_avatar'] = null;
        }

        $gallery = is_array($article->gallery_images) ? $article->gallery_images : [];
        if ($request->filled('remove_gallery_images')) {
            $removeList = (array) $request->input('remove_gallery_images', []);
            foreach (array_intersect($gallery, $removeList) as $removedImg) {
                $filesToDelete[] = $removedImg;
            }
            $gallery = array_values(array_filter($gallery, fn ($img) => !in_array($img, $removeList, true)));
        }
        if ($request->hasFile('gallery_images_files')) {
            foreach ($request->file('gallery_images_files') as $gFile) {
                $gallery[] = '/storage/' . $gFile->store('articles/gallery', 'public');
            }
        }
        if ($request->hasFile('gallery_images_files') || $request->filled('remove_gallery_images')) {
            $validated['gallery_images'] = $gallery;
        }

        if ($validated['status'] === 'published' && !$article->published_at) {
            $validated['published_at'] = now();
        }

        unset($validated['cover_image_file'], $validated['pdf_file'], $validated['author_avatar_file'], $validated['gallery_images_files'], $validated['remove_gallery_images'], $validated['tags'], $validated['category_ids']);

        DB::transaction(function () use ($article, $validated, $categoryIds, $request): void {
            $article->update($validated);
            $article->categories()->sync($categoryIds);

            if ($request->has('tags') || $request->boolean('tags_present')) {
                $article->tags()->sync($request->input('tags', []));
            }
        });

        \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));

        $shouldNotify = $canPublish && $request->boolean('notify_subscribers');
        $notified = $this->notificationService->notifyForArticle($article->fresh(), true, $shouldNotify);

        AdminAuditLogger::record('article.updated', 'article', $article->id, $article->city_id ? (int) $article->city_id : null, [
            'title' => $article->title,
            'status' => $validated['status'],
        ]);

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
        AdminAuditLogger::record('article.trashed', 'article', $article->id, $article->city_id ? (int) $article->city_id : null, [
            'title' => $article->title,
        ]);

        return redirect()->route('admin.articles.index')->with('success', 'Article moved to trash.');
    }

    public function restore($id)
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);
        $article->restore();
        AdminAuditLogger::record('article.restored', 'article', $article->id, $article->city_id ? (int) $article->city_id : null, [
            'title' => $article->title,
        ]);

        return redirect()->route('admin.articles.index', ['trashed' => 1])->with('success', 'Article restored.');
    }

    public function forceDestroy($id)
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);
        $gallery = is_array($article->gallery_images) ? $article->gallery_images : [];
        $filesToDelete = array_filter([
            $article->cover_image,
            $article->pdf_path,
            $article->author_avatar,
            ...$gallery,
        ]);

        DB::transaction(function () use ($article): void {
            AdminAuditLogger::record('article.force_deleted', 'article', $article->id, $article->city_id ? (int) $article->city_id : null, [
                'title' => $article->title,
            ]);
            $article->tags()->detach();
            $article->categories()->detach();
            $article->forceDelete();
        });

        \App\Support\UploadedFileCleaner::deleteStoredPath(...$filesToDelete);

        return redirect()->route('admin.articles.index', ['trashed' => 1])->with('success', 'Article permanently deleted.');
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:publish,draft,archive,delete,restore,force_delete'],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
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
        $filesToDelete = [];
        $publishedIds = [];

        DB::transaction(function () use ($action, $ids, $allowed, &$count, &$filesToDelete, &$publishedIds): void {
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
                    $gallery = is_array($item->gallery_images) ? $item->gallery_images : [];
                    array_push($filesToDelete, $item->cover_image, $item->pdf_path, $item->author_avatar, ...$gallery);
                    $item->tags()->detach();
                    $item->categories()->detach();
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
                        $publishedIds[] = $item->id;
                    }
                    $count++;
                }
            }
        });

        if (!empty($filesToDelete)) {
            \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));
        }

        if (!empty($publishedIds)) {
            foreach (Article::whereIn('id', $publishedIds)->get() as $publishedArticle) {
                $this->notificationService->notifyForArticle($publishedArticle);
            }
        }

        AdminAuditLogger::record('article.bulk_' . $action, 'article', null, $this->effectiveAdminCityId(), [
            'count' => $count,
            'ids' => array_slice($ids, 0, 50),
        ]);

        return back()->with('success', "Bulk action applied to {$count} article(s).");
    }
}
