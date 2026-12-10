<div>
    <div class="flex flex-wrap -mx-2">
        @forelse ($pages as $page)
            <div class="w-full lg:w-1/4 md:w-1/2 px-2 my-2" wire:key="page-{{ $page->id }}">
                <div class="bg-white shadow border border-gray-200 rounded-lg px-5 py-3 h-full flex flex-col">
                    <div class="flex items-center justify-between mb-2">
                        <a href="{{ url('/teacher/classwall/page/show/'.$page->id) }}" class="text-lg font-semibold text-gray-800 hover:text-indigo-600 truncate">{{ $page->page_name }}</a>
                    </div>

                    <a href="{{ url('/teacher/classwall/page/show/'.$page->id) }}">
                        <img src="{{ $page->cover_image }}" class="w-full h-40 object-cover rounded">
                    </a>

                    <p class="text-sm text-gray-700 py-2 flex-1">{{ $page->description }}</p>

                    <ul class="text-xs my-2">
                        <li class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="mr-6 flex items-center gap-1.5">
                                    @if (! $page->liked)
                                        <a href="#" wire:click.prevent="like({{ $page->id }}, 1)" title="Like">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
                                        </a>
                                    @else
                                        <a href="#" wire:click.prevent="like({{ $page->id }}, 0)" title="Liked">
                                            <svg class="w-4 h-4 fill-current text-indigo-600" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
                                        </a>
                                    @endif
                                    @if ($page->like_count > 0)
                                        <span class="font-semibold text-gray-600">{{ $page->like_count }}</span>
                                    @endif
                                </div>

                                <div class="mr-6 flex items-center gap-1.5">
                                    @if (! $page->disliked)
                                        <a href="#" wire:click.prevent="dislike({{ $page->id }}, 1)" title="Dislike">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zM17 2h3a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-3"></path></svg>
                                        </a>
                                    @else
                                        <a href="#" wire:click.prevent="dislike({{ $page->id }}, 0)" title="Disliked">
                                            <svg class="w-4 h-4 fill-current text-red-500" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zM17 2h3a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-3"></path></svg>
                                        </a>
                                    @endif
                                    @if ($page->unlike_count > 0)
                                        <span class="font-semibold text-gray-600">{{ $page->unlike_count }}</span>
                                    @endif
                                </div>
                            </div>

                            <div>
                                @if (! $page->following)
                                    <a href="#" wire:click.prevent="toggleFollow({{ $page->id }}, 1)" title="Follow" class="inline-flex items-center px-4 py-1 rounded text-white bg-red-600 hover:bg-red-700">Follow</a>
                                @else
                                    <a href="#" wire:click.prevent="toggleFollow({{ $page->id }}, 0)" title="Following" class="inline-flex items-center px-4 py-1 rounded text-white bg-green-600 hover:bg-green-700">Following</a>
                                @endif
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        @empty
            <div class="bg-white shadow border-b-8 border-gray-100 p-4 w-full">
                <p class="flex items-center text-sm text-gray-400">No Records Found</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $pages->links() }}
    </div>
</div>
