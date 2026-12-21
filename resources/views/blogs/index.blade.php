<x-layouts.app title="Health blog" description="Health guides and clinic news from the doctors at CareNest.">

    <!-- Blog Index Container -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <!-- Hero Header -->
        <div class="text-center mb-16 relative">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200 text-xs font-semibold text-navy-700 mb-6">
                CareNest Wellness Journal
            </div>
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-900 mb-6 leading-tight font-display">
                Insights From Our <br class="hidden sm:inline" />
                <span class="text-navy-700">Medical Specialists</span>
            </h1>
            <p class="max-w-2xl mx-auto text-base sm:text-lg text-slate-600 leading-relaxed ">
                Stay updated with the latest clinic news and health guides written by our clinic team.
            </p>
        </div>

        @if($blogs->isEmpty())
            <!-- Empty State -->
            <div class="rounded-2xl p-12 text-center bg-white border border-slate-200 shadow-sm max-w-lg mx-auto">
                <div class="w-16 h-16 rounded-2xl bg-navy-50 border border-navy-200 flex items-center justify-center text-navy-700 mx-auto mb-6">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-8 h-8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h15m-15-3h15m-15-3h15m-15-3h15m-15 12h15m-15-3h15" />
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-slate-900 mb-2 font-display">No articles yet</h2>
                <p class="text-sm text-slate-600 mb-6 ">Please check back soon.</p>
                <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-6 py-2.5 text-sm font-semibold rounded-xl text-white bg-navy-700 hover:bg-navy-600 transition-colors">
                    Return Home
                </a>
            </div>
        @else
            <!-- Grid of Blogs -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($blogs as $blog)
                    <article class="flex flex-col h-full rounded-2xl bg-white border border-slate-200 hover:border-navy-300 hover:bg-white shadow-sm transition-all duration-300 overflow-hidden group">
                        <!-- Cover Image / Gradient Placeholder -->
                        <a href="{{ route('blogs.show', $blog->slug) }}" class="block overflow-hidden relative aspect-video" tabindex="-1" aria-hidden="true">
                            @if($blog->image)
                                <img src="{{ asset('storage/' . $blog->image) }}" alt="{{ $blog->title }}" class="object-cover w-full h-full group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="w-full h-full bg-navy-50 flex items-center justify-center relative">
                                    @svg('heroicon-o-book-open', 'w-10 h-10 text-navy-300', ['aria-hidden' => 'true'])
                                </div>
                            @endif
                        </a>

                        <!-- Card Body -->
                        <div class="flex flex-col flex-grow p-6 sm:p-8">
                            <!-- Category/Meta -->
                            <div class="flex items-center gap-2 mb-4">
                                <span class="px-2.5 py-0.5 rounded-lg bg-navy-50 text-[10px] font-bold text-navy-700 uppercase tracking-wider">Health Insights</span>
                                <span class="text-xs text-slate-600">&bull;</span>
                                <time class="text-xs text-slate-600" datetime="{{ $blog->created_at->toIso8601String() }}">
                                    {{ $blog->created_at->format('M d, Y') }}
                                </time>
                            </div>

                            <!-- Title -->
                            <h2 class="text-xl font-bold text-slate-900 hover:text-navy-700 leading-snug mb-3 font-display transition-colors line-clamp-2">
                                <a href="{{ route('blogs.show', $blog->slug) }}">{{ $blog->title }}</a>
                            </h2>

                            <!-- Excerpt -->
                            <p class="text-sm text-slate-600  leading-relaxed mb-6 line-clamp-3">
                                {{ $blog->excerpt(120) }}
                            </p>

                            <!-- Author & Action -->
                            <div class="flex items-center justify-between mt-auto pt-4 border-t border-slate-200">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-navy-100 flex items-center justify-center text-navy-800 font-extrabold text-xs">
                                        {{ mb_substr($blog->author_name, 0, 1) }}
                                    </div>
                                    <span class="text-xs font-semibold text-slate-700">{{ $blog->author_name }}</span>
                                </div>

                                <a href="{{ route('blogs.show', $blog->slug) }}" aria-label="Read {{ $blog->title }}" class="inline-flex items-center gap-1 py-1 text-xs font-bold text-navy-700 underline underline-offset-4 hover:text-navy-500 transition-colors group/btn">
                                    Read More
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5 group-hover/btn:translate-x-0.5 transition-transform">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($blogs->hasPages())
                <div class="mt-16">{{ $blogs->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
