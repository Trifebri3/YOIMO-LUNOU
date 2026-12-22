<?php

namespace App\Console\Commands;

use App\Mail\ConnectNotificationMail;
use App\Models\UserLinkedinPost;
use App\Services\LinkedInService;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PublishScheduledLinkedInPosts extends Command
{
    protected $signature = 'linkedin:publish-scheduled';

    protected $description = 'Publish scheduled LinkedIn posts that are due or notify user for quick-share posts';

    public function handle(LinkedInService $linkedIn): int
    {
        $duePosts = UserLinkedinPost::with('user')
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        $processed = 0;

        foreach ($duePosts as $post) {
            $user = $post->user;
            if (! $user) {
                continue;
            }

            if ($post->mode === 'direct_api') {
                $linkedIn->publishExistingPost($post);
                $processed++;

                continue;
            }

            // For quick_share scheduled posts, send WA & Email reminder with ready-to-share link
            $shareUrl = $linkedIn->buildQuickShareUrl($post->content, $post->share_url);
            $msg = "💼 *PENGINGAT JADWAL POST LINKEDIN*\n\nHalo {$user->name}, postingan terjadwal Anda sudah waktunya tayang!\n\n"
                .'Kategori: '.($post->category ?: 'Umum')."\n"
                .'Ringkasan: '.mb_substr($post->content, 0, 180)."...\n\n"
                ."Klik untuk langsung posting di LinkedIn:\n{$shareUrl}";

            if (! empty($user->phone)) {
                WhatsAppService::send($user->phone, $msg);
            }
            if (! empty($user->email)) {
                try {
                    Mail::to($user->email)->send(new ConnectNotificationMail(
                        subjectLine: '[Yoimo] Jadwal Postingan LinkedIn Anda Siap Tayang',
                        bodyText: strip_tags(str_replace('*', '', $msg)),
                    ));
                } catch (\Throwable $e) {
                    Log::error('Scheduled LinkedIn reminder email failed: '.$e->getMessage());
                }
            }

            $post->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            $processed++;
        }

        $this->info("Scheduled LinkedIn posts processed: {$processed}");

        return self::SUCCESS;
    }
}
