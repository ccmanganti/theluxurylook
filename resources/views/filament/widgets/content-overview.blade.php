<x-filament-widgets::widget>
    <div class="tll-studio-home">
        <section class="tll-studio-welcome">
            <div><span class="tll-eyebrow">THE LUXURY LOOK / STUDIO</span>
                <h2>What would you like to work on?</h2>
                <p>Manage the website without changing its design or code.</p>
                <span class="tll-release-label">Compact workspace · {{ \App\Support\StudioRelease::VERSION }}</span></div>
            <a class="tll-visit-site" href="{{ route('home') }}" target="_blank" rel="noopener">View website ↗</a>
        </section>
        <div class="tll-studio-counts" aria-label="Content at a glance">
            @foreach([[$projects,'Projects',$links['projects']],[$articles,'Articles',$links['articles']],[$drafts,'Hidden projects',$links['projects']],[$inquiries,'New inquiries',$links['inquiries']]] as [$value,$label,$url])
                <a href="{{ $url }}"><strong>{{ $value }}</strong><span>{{ $label }}</span></a>
            @endforeach
        </div>
        <h3 class="tll-studio-heading">Common tasks</h3>
        <div class="tll-studio-tasks">
            @foreach([
                ['heroicon-o-photo','Portfolio projects','Manage photos, covers and project information.',$links['projects'],'Open portfolio',$links['newProject'],'Add project'],
                ['heroicon-o-document-text','Case studies','Write the design story and document transformations.',$links['studies'],'Manage case studies',null,null],
                ['heroicon-o-book-open','Journal articles','Write stories and update existing articles.',$links['articles'],'Open Journal',$links['newArticle'],'Write article'],
            ] as [$icon,$title,$description,$url,$action,$newUrl,$newLabel])
                <article class="tll-studio-task">
                    <div class="tll-task-icon"><x-filament::icon :icon="$icon" /></div>
                    <h4>{{ $title }}</h4><p>{{ $description }}</p>
                    <div class="tll-task-links"><a class="tll-task-primary" href="{{ $url }}">{{ $action }}</a>
                        @if($newUrl)<a href="{{ $newUrl }}">{{ $newLabel }}</a>@endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="tll-studio-bottom">
            <section class="tll-studio-card">
                <div class="tll-studio-card-head"><h3>Recently updated projects</h3><a href="{{ $links['projects'] }}">All projects</a></div>
                @forelse($recent as $project)
                    <div class="tll-recent-row">
                        <a href="{{ $project['url'] }}"><strong>{{ $project['title'] }}</strong><small>{{ $project['status'] }}</small></a>
                        <a href="{{ $project['photos'] }}" aria-label="Manage photos for {{ $project['title'] }}">Photos</a>
                    </div>
                @empty<p>No projects yet.</p>@endforelse
            </section>
            <section class="tll-studio-card">
                <div class="tll-studio-card-head"><h3>Other website content</h3></div>
                @foreach([['Portfolio categories',$links['categories']],['Website pages',$links['pages']],['Services',$links['services']],['Client inquiries',$links['inquiries']]] as [$label,$url])
                    <a class="tll-studio-other" href="{{ $url }}">{{ $label }} <span aria-hidden="true">›</span></a>
                @endforeach
            </section>
        </div>
        <p class="tll-studio-hint">Tip: use Preview to review saved changes. Use Publishing to control what appears on the website.</p>
    </div>
</x-filament-widgets::widget>
