<x-filament-widgets::widget>
    <div class="studio-dashboard">
        <header class="studio-welcome">
            <div><p class="studio-eyebrow">FAIZ STUDIO / WORKSPACE</p><h2>Welcome back, {{ $adminName }}.</h2><p class="studio-muted">Manage, organize, and publish your work.</p></div>
            <a class="studio-button studio-primary" href="{{ route('portfolio.home') }}" target="_blank" rel="noopener noreferrer"><x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="studio-icon" /> View website</a>
        </header>
        <div class="studio-stats">
            @foreach (['Projects'=>'heroicon-o-folder','Experiences'=>'heroicon-o-briefcase','Achievements'=>'heroicon-o-trophy','Certifications'=>'heroicon-o-academic-cap'] as $label=>$icon)
                @php($stat = $inventory[$label])
                <article class="studio-card studio-stat"><div class="studio-stat-head"><span>{{ $label }}</span><span class="studio-iconbox"><x-filament::icon :icon="$icon" class="studio-icon" /></span></div><strong>{{ number_format($stat['total']) }}</strong><p class="studio-muted">{{ $stat['published'] }} published · {{ $stat['draft'] }} draft @if($stat['other']) · {{ $stat['other'] }} pending @endif</p></article>
            @endforeach
        </div>
        <div class="studio-columns">
            <div class="studio-stack">
                <section class="studio-card"><div class="studio-heading"><h3>Quick actions</h3><span class="studio-muted">Workspace</span></div>
                    <div class="studio-quickgrid">
                        <a class="studio-quick" href="{{ route('portfolio.home') }}" target="_blank" rel="noopener noreferrer"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-eye" class="studio-icon" /></span><span><b>View website</b><small>Open the public portfolio</small></span></a>
                        <a class="studio-quick" href="{{ route('portfolio.projects.index') }}" target="_blank" rel="noopener noreferrer"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-folder" class="studio-icon" /></span><span><b>Project catalogue</b><small>Browse published work</small></span></a>
                        <a class="studio-quick" href="{{ \App\Filament\Resources\Project\ProjectResource::getUrl('create') }}"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-plus" class="studio-icon" /></span><span><b>Create project</b><small>Save a new draft</small></span></a>
                        <a class="studio-quick" href="{{ \App\Filament\Resources\Profile\ProfileResource::getUrl('edit', ['record'=>1]) }}"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-pencil-square" class="studio-icon" /></span><span><b>Edit profile</b><small>Update public profile text</small></span></a>
                        <a class="studio-quick" href="{{ \App\Filament\Resources\Media\MediaResource::getUrl('create') }}"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-photo" class="studio-icon" /></span><span><b>Upload media</b><small>Add images or PDF files</small></span></a>
                        <a class="studio-quick" href="{{ \App\Filament\Resources\Resume\ResumeResource::getUrl('index') }}"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-document-text" class="studio-icon" /></span><span><b>Update CV</b><small>Manage CV versions</small></span></a>
                        <a class="studio-quick" href="{{ \App\Filament\Resources\SiteSetting\SiteSettingResource::getUrl('edit', ['record'=>1]) }}"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-cog-6-tooth" class="studio-icon" /></span><span><b>Site settings</b><small>Manage branding, SEO and theme</small></span></a>
                        <a class="studio-quick" href="{{ \App\Filament\Resources\Section\SectionResource::getUrl('index') }}"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-rectangle-group" class="studio-icon" /></span><span><b>Manage sections</b><small>Order, headings and visibility</small></span></a>
                    </div>
                </section>
                <section class="studio-card"><div class="studio-heading"><h3>Landing page preview</h3><a class="studio-textlink" href="{{ route('portfolio.home') }}" target="_blank" rel="noopener noreferrer">Open full site</a></div>
                    <div class="studio-preview"><div class="studio-preview-copy"><p class="studio-eyebrow">{{ $preview['eyebrow'] }}</p><h4>{{ $preview['headline'] }}</h4><p class="studio-editorial">{{ $preview['editorial'] }}</p><p class="studio-muted">{{ $preview['description'] }}</p></div><div class="studio-portrait">
                        @if($preview['photo'])<img src="{{ $preview['photo'] }}" alt="Profile photo" loading="lazy">@else<div class="studio-placeholder"><x-filament::icon icon="heroicon-o-user" class="studio-icon" /><small>PROFILE PHOTO</small></div>@endif
                        <div class="studio-portrait-name"><b>{{ $preview['name'] }}</b><small>{{ $preview['role'] }}</small></div></div></div><p class="studio-caption">Live profile text · preview only. Use Edit profile to change the text.</p>
                </section>
                <section id="studio-content" class="studio-card studio-anchor"><div class="studio-heading"><h3>Content overview</h3><span class="studio-muted">{{ $totals['total'] }} records</span></div>
                    <div class="studio-tablewrap"><table class="studio-table"><thead><tr><th scope="col">Content</th><th scope="col">Total</th><th scope="col">Published</th><th scope="col">Draft</th><th scope="col">Pending</th></tr></thead><tbody>
                    @foreach($inventory as $label=>$stat)<tr><th scope="row">{{ $label }}</th><td>{{ $stat['total'] }}</td><td>{{ $stat['published'] }}</td><td>{{ $stat['draft'] }}</td><td>{{ $stat['other'] }}</td></tr>@endforeach
                    </tbody></table></div>
                    <p class="studio-caption">Excludes deleted records and category records. Published counts respect publication dates and category eligibility; hidden Home sections are listed separately.</p>
                </section>
            </div>
            <div class="studio-stack">
                <section class="studio-card"><div class="studio-heading"><h3>Publication overview</h3><x-filament::icon icon="heroicon-o-eye" class="studio-icon" /></div><div class="studio-pub"><strong>{{ $totals['published'] }}</strong><span>of {{ $totals['total'] }} records published</span></div><div class="studio-track" role="progressbar" aria-label="Publication completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $totals['percent'] }}"><span style="width:{{ $totals['percent'] }}%"></span></div><div class="studio-pills"><span class="studio-pill studio-good">{{ $totals['published'] }} Published</span><span class="studio-pill">{{ $totals['draft'] }} Draft</span>@if($totals['other'])<span class="studio-pill studio-warn">{{ $totals['other'] }} Pending</span>@endif</div></section>
                <section class="studio-card"><div class="studio-heading"><h3>Content checklist</h3><span class="studio-muted">{{ $ready }}/{{ $applicable }} ready</span></div>
                    @foreach($checklist as $item)<div class="studio-check"><x-filament::icon :icon="$item['state']==='ready' ? 'heroicon-o-check-circle' : 'heroicon-o-information-circle'" :class="'studio-icon '.($item['state']==='ready'?'studio-success':'studio-muted')" /><span>{{ $item['label'] }}</span><small>{{ $item['state']==='empty'?'No records':$item['ready'].'/'.$item['total'] }}</small></div>@endforeach
                    <p class="studio-caption">Checks local file availability, not full publication validation or certificate authenticity.</p>
                </section>
                <section class="studio-card"><div class="studio-heading"><h3>Section visibility</h3><span class="studio-muted">Home</span></div>@forelse($sections as $section)<div class="studio-check"><span>{{ $section->heading ?: ucfirst($section->key) }}</span><span class="studio-pill {{ $section->key==='home'||$section->is_visible?'studio-good':'' }}">{{ $section->key==='home'||$section->is_visible?'Visible':'Hidden' }}</span></div>@empty<p class="studio-muted">No section settings available.</p>@endforelse</section>
                <section id="studio-activity" class="studio-card studio-anchor"><div class="studio-heading"><h3>Recent activity</h3><span class="studio-muted">Latest 8</span></div>@forelse($activity as $event)<div class="studio-event"><span class="studio-iconbox"><x-filament::icon icon="heroicon-o-clock" class="studio-icon" /></span><div><b>{{ $event['action'] }}</b><small>{{ $event['subject'] }} · {{ $event['actor'] }}</small><small>{{ $event['time'] }}</small></div></div>@empty<p class="studio-muted">No administrator activity recorded yet.</p>@endforelse</section>
                <section class="studio-card"><div class="studio-heading"><h3>Workspace</h3><span class="studio-pill">V0.7</span></div><p class="studio-muted">{{ $mediaCount }} media records. Manage content, media, CV and public website configuration.</p></section>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
