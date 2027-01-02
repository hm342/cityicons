<?php

namespace App\Services;

use App\Mail\NewStoryPublishedMail;
use App\Models\Article;
use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class StoryNotificationService
{
    /**
     * Notify active subscribers when an article is published for the first time.
     */
    public function notifyForArticle(Article $article, bool $respectSetting = true, bool $explicitlyEnabled = true): int
    {
        if (!$explicitlyEnabled || $article->status !== 'published' || $article->notified_at !== null) {
            return 0;
        }

        if ($respectSetting && (string) Setting::get('notify_subscribers_on_publish', '1') !== '1') {
            return 0;
        }

        // Atomically claim notification before dispatching so concurrent publish requests cannot double-email
        $claimed = Article::whereKey($article->id)
            ->where('status', 'published')
            ->whereNull('notified_at')
            ->update(['notified_at' => now()]);

        if ($claimed === 0) {
            return 0;
        }

        $article->refresh()->loadMissing(['city', 'category']);

        $sentCount = 0;
        $attemptedCount = 0;

        Subscriber::query()
            ->where('is_active', true)
            ->where(function ($query) use ($article): void {
                $query->whereNull('city_id');
                if ($article->city_id) {
                    $query->orWhere('city_id', $article->city_id);
                }
            })
            ->orderBy('id')
            ->chunkById(100, function ($subscribers) use ($article, &$sentCount, &$attemptedCount): void {
                foreach ($subscribers as $subscriber) {
                    $attemptedCount++;
                    if (empty($subscriber->unsubscribe_token)) {
                        $subscriber->forceFill(['unsubscribe_token' => Str::random(48)])->saveQuietly();
                    }

                    try {
                        Mail::to($subscriber->email)->send(new NewStoryPublishedMail($article, $subscriber));
                        $sentCount++;
                    } catch (\Throwable $exception) {
                        Log::warning('Failed sending new story notification.', [
                            'article_id' => $article->id,
                            'subscriber_id' => $subscriber->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        if ($attemptedCount > 0 && $sentCount === 0) {
            Article::whereKey($article->id)->update(['notified_at' => null]);
        }

        return $sentCount;
    }
}
