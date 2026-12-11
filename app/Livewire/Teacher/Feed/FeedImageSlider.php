<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Feed;

use App\Models\Post;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class FeedImageSlider
 *
 * Livewire port of the `<slider-image>` Vue component (Swiper carousel)
 * embedded per feed item in `teacher/feed/feed.blade.php` for posts with
 * multiple attachments, mirroring the attachments it read off
 * PostsController@showList (teacher/feed/feed.blade.php only mounts this
 * when `count($feed->attachment_file ?? []) > 0`; the single-attachment/no-
 * attachment case already renders a plain `<img>` directly in that Blade
 * file without any Vue component, so it's untouched here).
 */
class FeedImageSlider extends Component
{
    #[Locked]
    public int $postId;

    public int $index = 0;

    public function mount(int $id): void
    {
        $this->postId = $id;
    }

    protected function attachments(): array
    {
        $post = Post::where('id', $this->postId)
            ->where('school_id', Auth::user()->school_id)
            ->first();

        return $post ? ($post->AttachmentPath ?? []) : [];
    }

    public function prev(): void
    {
        $count = count($this->attachments());
        if ($count > 0) {
            $this->index = ($this->index - 1 + $count) % $count;
        }
    }

    public function next(): void
    {
        $count = count($this->attachments());
        if ($count > 0) {
            $this->index = ($this->index + 1) % $count;
        }
    }

    public function render()
    {
        return view('livewire.teacher.feed.feed-image-slider', [
            'attachments' => $this->attachments(),
        ]);
    }
}
