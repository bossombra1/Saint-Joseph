<?php

namespace App\Services;

use App\Models\FacebookPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class FacebookPageSyncService
{
    public function sync(): array
    {
        $pageId = config('services.facebook.page_id');
        $token = config('services.facebook.page_access_token');

        if (! $pageId || ! $token) {
            throw new RuntimeException('FACEBOOK_PAGE_ID et FACEBOOK_PAGE_ACCESS_TOKEN doivent être configurés.');
        }

        $response = Http::timeout(25)->retry(2, 500)->get(
            'https://graph.facebook.com/v21.0/'.rawurlencode($pageId).'/posts',
            [
                'fields' => 'id,message,story,created_time,permalink_url,full_picture,attachments{media_type,url,media,subattachments}',
                'limit' => 50,
                'access_token' => $token,
            ]
        );

        if (! $response->successful()) {
            Log::error('Facebook Page sync failed', ['status' => $response->status(), 'response' => $response->json()]);
            throw new RuntimeException('Facebook Graph API a refusé la synchronisation (HTTP '.$response->status().').');
        }

        $created = 0;
        $updated = 0;

        foreach ($response->json('data', []) as $item) {
            if (empty($item['id'])) {
                continue;
            }

            $message = trim((string) ($item['message'] ?? $item['story'] ?? ''));
            $mediaUrls = $this->extractMediaUrls($item);
            $title = Str::limit(trim(strtok($message ?: 'Publication Facebook', "\n")), 250, '');

            $post = FacebookPost::firstOrNew(['facebook_post_id' => $item['id']]);
            $isNew = ! $post->exists;

            // Do not overwrite a decision or edited content made by the Community Manager.
            if ($isNew || $post->status === 'pending') {
                $post->fill([
                    'title' => $title ?: 'Publication Facebook',
                    'message' => $message,
                    'permalink_url' => $item['permalink_url'] ?? null,
                    'media_urls' => $mediaUrls,
                    'raw_payload' => $item,
                    'suggested_type' => $this->classify($message, $mediaUrls),
                    'facebook_created_at' => isset($item['created_time']) ? now()->parse($item['created_time']) : null,
                ]);
                $post->save();
                $isNew ? $created++ : $updated++;
            }
        }

        return ['created' => $created, 'updated' => $updated, 'checked' => count($response->json('data', []))];
    }

    private function classify(string $message, array $mediaUrls): string
    {
        $text = Str::lower(Str::ascii($message));

        if (preg_match('/\b(formation|atelier|apprentissage|session de formation|inscription.*formation)\b/', $text)) {
            return 'formation';
        }

        if (preg_match('/\b(messe|celebration|célébration|concert|conference|conférence|rencontre|fete|fête|evenement|événement|programme)\b/', $text)) {
            return 'event';
        }

        if ($mediaUrls) {
            return 'gallery';
        }

        return 'announcement';
    }

    private function extractMediaUrls(array $item): array
    {
        $urls = [];
        if (! empty($item['full_picture'])) {
            $urls[] = $item['full_picture'];
        }

        $walk = function (array $attachments) use (&$walk, &$urls): void {
            foreach ($attachments as $attachment) {
                $url = $attachment['media']['image']['src'] ?? $attachment['url'] ?? null;
                if ($url && filter_var($url, FILTER_VALIDATE_URL)) {
                    $urls[] = $url;
                }
                if (! empty($attachment['subattachments']['data'])) {
                    $walk($attachment['subattachments']['data']);
                }
            }
        };

        $walk($item['attachments']['data'] ?? []);

        return array_values(array_unique(array_filter($urls, fn ($url) => str_starts_with($url, 'https://'))));
    }
}
