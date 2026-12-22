<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\FacebookPost;
use App\Models\GalleryAlbum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class FacebookSyncController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $query = FacebookPost::query()->latest('facebook_created_at');

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        $posts = $query->paginate(15)->withQueryString();

        return view('admin.facebook-sync.index', [
            'posts' => $posts,
            'status' => $status,
            'pendingCount' => FacebookPost::where('status', 'pending')->count(),
            'lastSyncAt' => Cache::get('facebook_page_sync_last_at'),
            'lastError' => Cache::get('facebook_page_sync_last_error'),
            'lastResult' => Cache::get('facebook_page_sync_last_result'),
            'configured' => (bool) (config('services.facebook.page_id') && config('services.facebook.page_access_token')),
        ]);
    }

    public function sync()
    {
        Artisan::call('facebook:sync');
        $exitCode = Artisan::output();

        return back()->with(
            Cache::has('facebook_page_sync_last_error') ? 'error' : 'success',
            trim($exitCode) ?: 'Synchronisation Facebook terminée.'
        );
    }

    public function approve(Request $request, FacebookPost $facebookPost)
    {
        abort_unless($facebookPost->status === 'pending', 409);

        $data = $request->validate([
            'destination' => 'required|in:announcement,event,gallery',
            'title' => 'required|string|max:255',
            'content' => 'nullable|string|max:20000',
            'event_date' => 'required_if:destination,event|nullable|date',
            'category' => 'nullable|string|max:100',
        ]);

        try {
            if ($data['destination'] === 'event') {
                Event::create([
                    'title' => $data['title'],
                    'description' => $data['content'] ?? $facebookPost->message,
                    'event_date' => $data['event_date'],
                    'event_time' => [],
                    'is_published' => true,
                ]);
                Cache::forget('public_events_all');
            } elseif ($data['destination'] === 'gallery') {
                $album = GalleryAlbum::create([
                    'title' => $data['title'],
                    'description' => $data['content'] ?? $facebookPost->message,
                    'is_published' => true,
                ]);
                $this->importMedia($facebookPost, $album);
                Cache::forget('gallery_public_index_v2');
                Cache::forget('gallery_latest_items');
            } else {
                Announcement::create([
                    'title' => $data['title'],
                    'content' => strip_tags($data['content'] ?? $facebookPost->message ?? ''),
                    'category' => $data['category'] ?: 'Parish Life',
                    'is_published' => true,
                    'published_at' => now(),
                    'created_by' => $request->user()->id,
                ]);
                Cache::forget('home_announcements');
                Cache::forget('announcement_category_counts');
            }

            $facebookPost->update([
                'status' => 'approved',
                'reviewed_at' => now(),
                'reviewed_by' => $request->user()->id,
            ]);

            return back()->with('success', 'Publication Facebook validée et ajoutée au site.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error', 'La publication n’a pas pu être intégrée : '.$exception->getMessage());
        }
    }

    public function reject(Request $request, FacebookPost $facebookPost)
    {
        abort_unless($facebookPost->status === 'pending', 409);

        $facebookPost->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Publication écartée.');
    }

    private function importMedia(FacebookPost $post, GalleryAlbum $album): void
    {
        foreach (array_slice($post->media_urls ?? [], 0, 10) as $url) {
            $response = Http::timeout(20)->get($url);
            if (! $response->successful()) {
                continue;
            }

            $mime = strtolower((string) $response->header('Content-Type'));
            $extension = match (true) {
                str_contains($mime, 'png') => 'png',
                str_contains($mime, 'gif') => 'gif',
                str_contains($mime, 'webp') => 'webp',
                default => 'jpg',
            };
            $filename = Str::uuid().'.'.$extension;
            $stored = Storage::put('gallery/'.$filename, $response->body());

            if ($stored) {
                $album->images()->create([
                    'title' => $post->title,
                    'caption' => $post->title,
                    'storage_path' => $filename,
                    'type' => 'image',
                    'is_published' => true,
                ]);
            }
        }
    }
}
