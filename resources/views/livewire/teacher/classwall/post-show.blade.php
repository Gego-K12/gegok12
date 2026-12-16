<div>
    <div class="my-2">
        <div class="bg-white shadow border-b-8 border-gray-100 p-5 py-4">
            <div class="flex items-start justify-between gap-3 relative">
                <div class="flex items-center gap-4 ml-auto">
                    <span class="text-xs text-gray-500 flex items-center gap-1 whitespace-nowrap">
                        <svg class="w-4 h-4 fill-current text-gray-400" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><path d="M30,0C13.458,0,0,13.458,0,30s13.458,30,30,30s30-13.458,30-30S46.542,0,30,0z M30,58C14.561,58,2,45.439,2,30 S14.561,2,30,2s28,12.561,28,28S45.439,58,30,58z"></path><path d="M30,6c-0.552,0-1,0.447-1,1v23H14c-0.552,0-1,0.447-1,1s0.448,1,1,1h16c0.552,0,1-0.447,1-1V7C31,6.447,30.552,6,30,6z"></path></svg>
                        {{ $post->post_created_at?->diffForHumans() }}
                    </span>

                    <span class="text-xs text-gray-500 flex items-center gap-1 whitespace-nowrap">
                        <svg class="w-5 h-5 fill-current text-yellow-500" viewBox="0 0 511.992 511.992" xmlns="http://www.w3.org/2000/svg"><path d="M510.096,249.937c-4.032-5.867-100.928-143.275-254.101-143.275C124.56,106.662,7.44,243.281,2.512,249.105 c-3.349,3.968-3.349,9.792,0,13.781C7.44,268.71,124.56,405.329,255.995,405.329S504.549,268.71,509.477,262.886 C512.571,259.217,512.848,253.905,510.096,249.937z M255.995,383.996c-105.365,0-205.547-100.48-230.997-128 c25.408-27.541,125.483-128,230.997-128c123.285,0,210.304,100.331,231.552,127.424 C463.013,282.065,362.256,383.996,255.995,383.996z"></path><path d="M255.995,170.662c-47.061,0-85.333,38.272-85.333,85.333s38.272,85.333,85.333,85.333s85.333-38.272,85.333-85.333 S303.056,170.662,255.995,170.662z M255.995,319.996c-35.285,0-64-28.715-64-64s28.715-64,64-64s64,28.715,64,64 S291.28,319.996,255.995,319.996z"></path></svg>
                        {{ $visibility }}
                    </span>

                    @if ($post->created_by == auth()->id())
                        <button type="button" wire:click="toggleMenu" class="w-7 h-7 rounded-full hover:bg-gray-100 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 fill-current text-gray-500" viewBox="0 0 515.555 515.555" xmlns="http://www.w3.org/2000/svg"><path d="m303.347 18.875c25.167 25.167 25.167 65.971 0 91.138s-65.971 25.167-91.138 0-25.167-65.971 0-91.138c25.166-25.167 65.97-25.167 91.138 0"></path><path d="m303.347 212.209c25.167 25.167 25.167 65.971 0 91.138s-65.971 25.167-91.138 0-25.167-65.971 0-91.138c25.166-25.167 65.97-25.167 91.138 0"></path><path d="m303.347 405.541c25.167 25.167 25.167 65.971 0 91.138s-65.971 25.167-91.138 0-25.167-65.971 0-91.138c25.166-25.167 65.97-25.167 91.138 0"></path></svg>
                        </button>
                        @if ($menuOpen)
                            <button type="button" wire:click="toggleMenu" class="fixed inset-0 z-10 cursor-default" tabindex="-1" aria-label="Close menu"></button>
                            <div class="absolute right-0 top-8 bg-white shadow-lg border border-gray-100 rounded-lg py-1 w-28 z-20 text-xs">
                                <a href="{{ url('/teacher/classwall/post/edit/'.$post->id) }}" class="block px-3 py-1.5 text-gray-700 hover:bg-gray-50">Edit</a>
                                <a href="#" wire:click.prevent="deletePost" wire:confirm="Do you want to delete this post?" class="block px-3 py-1.5 text-gray-700 hover:bg-gray-50">Delete</a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <div class="flex text-xs justify-between flex-col lg:flex-row w-4/5">
                <div class="my-2 lg:my-0">
                    <p class="text-gray-800 text-sm">{!! \Purify::clean($post->description) !!}</p>
                </div>
            </div>

            @if ($post->AttachmentPath)
                <div class="flex my-3 flex-wrap gap-2">
                    @foreach ($post->AttachmentPath as $attachment)
                        <img src="{{ $attachment['path'] }}" class="w-20 h-20 object-cover rounded border border-gray-100">
                    @endforeach
                </div>
            @endif

            <ul class="list-reset leading-loose my-2 text-xs">
                <li class="flex py-1 items-center">
                    <div class="mr-6 flex items-center gap-2">
                        @if (! $liked)
                            <a href="#" wire:click.prevent="like(1)" title="Like">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
                            </a>
                        @else
                            <a href="#" wire:click.prevent="like(0)" title="Liked">
                                <svg class="w-4 h-4 fill-current text-indigo-600" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
                            </a>
                        @endif
                        @if ($likeCount > 0)
                            <span class="font-semibold text-gray-600">{{ $likeCount }}</span>
                        @endif
                    </div>

                    <div class="mr-6 flex items-center gap-2">
                        @if (! $disliked)
                            <a href="#" wire:click.prevent="dislike(1)" title="Dislike">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zM17 2h3a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-3"></path></svg>
                            </a>
                        @else
                            <a href="#" wire:click.prevent="dislike(0)" title="Disliked">
                                <svg class="w-4 h-4 fill-current text-red-500" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zM17 2h3a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-3"></path></svg>
                            </a>
                        @endif
                        @if ($unlikeCount > 0)
                            <span class="font-semibold text-gray-600">{{ $unlikeCount }}</span>
                        @endif
                    </div>

                    <div class="mr-6">
                        @if (! $saved)
                            <a href="#" wire:click.prevent="toggleSave(1)" title="Save">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
                            </a>
                        @else
                            <a href="#" wire:click.prevent="toggleSave(0)" title="Unsave">
                                <svg class="w-5 h-5 fill-current text-amber-500" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
                            </a>
                        @endif
                    </div>
                </li>
            </ul>
        </div>
    </div>

    <comment-list url="{{ url('/') }}" mode="teacher" id="{{ $post->id }}" type="showPost" auth_id="{{ auth()->id() }}"></comment-list>
</div>
