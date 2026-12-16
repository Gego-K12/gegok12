<div>
    @forelse ($posts as $post)
        <div class="bg-white border-b-8 border-gray-100 shadow-sm rounded-t-lg p-4 mb-px" wire:key="post-{{ $post['id'] }}">
            <div class="flex items-start justify-between gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-800" wire:ignore.self>{!! \Purify::clean($post['description']) !!}</p>
                </div>

                <div class="flex items-center gap-4 shrink-0">
                    <span class="text-xs text-gray-500 flex items-center gap-1 whitespace-nowrap">
                        <svg class="w-4 h-4 fill-current text-gray-400" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><path d="M30,0C13.458,0,0,13.458,0,30s13.458,30,30,30s30-13.458,30-30S46.542,0,30,0z M30,58C14.561,58,2,45.439,2,30 S14.561,2,30,2s28,12.561,28,28S45.439,58,30,58z"></path><path d="M30,6c-0.552,0-1,0.447-1,1v23H14c-0.552,0-1,0.447-1,1s0.448,1,1,1h16c0.552,0,1-0.447,1-1V7C31,6.447,30.552,6,30,6z"></path></svg>
                        {{ $post['post_created_at'] }}
                    </span>

                    <span class="text-xs text-gray-500 flex items-center gap-1 whitespace-nowrap">
                        <svg class="w-4 h-4 fill-current text-yellow-500" viewBox="0 0 511.992 511.992" xmlns="http://www.w3.org/2000/svg"><path d="M510.096,249.937c-4.032-5.867-100.928-143.275-254.101-143.275C124.56,106.662,7.44,243.281,2.512,249.105 c-3.349,3.968-3.349,9.792,0,13.781C7.44,268.71,124.56,405.329,255.995,405.329S504.549,268.71,509.477,262.886 C512.571,259.217,512.848,253.905,510.096,249.937z M255.995,383.996c-105.365,0-205.547-100.48-230.997-128 c25.408-27.541,125.483-128,230.997-128c123.285,0,210.304,100.331,231.552,127.424 C463.013,282.065,362.256,383.996,255.995,383.996z"></path><path d="M255.995,170.662c-47.061,0-85.333,38.272-85.333,85.333s38.272,85.333,85.333,85.333s85.333-38.272,85.333-85.333 S303.056,170.662,255.995,170.662z M255.995,319.996c-35.285,0-64-28.715-64-64s28.715-64,64-64s64,28.715,64,64 S291.28,319.996,255.995,319.996z"></path></svg>
                        {{ $post['visibility'] }}
                    </span>

                    <div class="relative">
                        <button type="button" wire:click="toggleMenu({{ $post['id'] }})" class="w-7 h-7 rounded-full hover:bg-gray-100 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 fill-current text-gray-500" viewBox="0 0 515.555 515.555" xmlns="http://www.w3.org/2000/svg"><path d="m303.347 18.875c25.167 25.167 25.167 65.971 0 91.138s-65.971 25.167-91.138 0-25.167-65.971 0-91.138c25.166-25.167 65.97-25.167 91.138 0"></path><path d="m303.347 212.209c25.167 25.167 25.167 65.971 0 91.138s-65.971 25.167-91.138 0-25.167-65.971 0-91.138c25.166-25.167 65.97-25.167 91.138 0"></path><path d="m303.347 405.541c25.167 25.167 25.167 65.971 0 91.138s-65.971 25.167-91.138 0-25.167-65.971 0-91.138c25.166-25.167 65.97-25.167 91.138 0"></path></svg>
                        </button>
                        @if ($openMenuPostId === $post['id'])
                            <button type="button" wire:click="toggleMenu({{ $post['id'] }})" class="fixed inset-0 z-10 cursor-default" tabindex="-1" aria-label="Close menu"></button>
                            <div class="absolute right-0 top-8 bg-white shadow-lg border border-gray-100 rounded-lg py-1 w-28 z-20 text-xs">
                                <a href="{{ url('/teacher/classwall/post/show/'.$post['id']) }}" class="block px-3 py-1.5 text-gray-700 hover:bg-gray-50">View</a>
                                @if ($post['created_by'] == auth()->id())
                                    <a href="{{ url('/teacher/classwall/post/edit/'.$post['id']) }}" class="block px-3 py-1.5 text-gray-700 hover:bg-gray-50">Edit</a>
                                    <a href="#" wire:click.prevent="deletePost({{ $post['id'] }})" wire:confirm="Do you want to delete this post?" class="block px-3 py-1.5 text-gray-700 hover:bg-gray-50">Delete</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @if ($post['attachments'])
                <div class="flex flex-wrap gap-2 mt-2">
                    @foreach ($post['attachments'] as $attachment)
                        <img src="{{ $attachment['path'] }}" class="w-40 h-40 object-cover rounded-lg border border-gray-100">
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="bg-white border border-gray-100 shadow-sm rounded-lg p-8 text-center text-sm text-gray-400">
            No Records Found
        </div>
    @endforelse
</div>
