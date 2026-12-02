@extends('layouts.app')
@section('title', __('submission.'.($staff ? 'queue' : 'title')))
@section('content')
<section class="section"><div class="container project-flow">
    <h1>{{ __('submission.'.($staff ? 'queue' : 'title')) }}</h1>
    @unless($staff)
        <p>{{ __('submission.intro') }}</p>
        <form method="post" action="{{ route('submissions.store', ['locale' => app()->getLocale()]) }}">@csrf
            <button class="button button-primary">{{ __('submission.new') }}</button>
        </form>
    @endunless
    <div class="project-list">
        @forelse($projects as $project)
            <a class="content-card project-row" href="{{ $staff ? route('submissions.review', ['locale' => app()->getLocale(), 'project' => $project]) : route('submissions.step', ['locale' => app()->getLocale(), 'project' => $project, 'step' => 5]) }}">
                <strong>{{ $project->data['title_fa'] ?? __('submission.untitled').' #'.$project->id }}</strong>
                <span>{{ __('submission.status.'.$project->status) }}</span>
            </a>
        @empty
            <p>{{ __('submission.empty') }}</p>
        @endforelse
    </div>
    {{ $projects->links() }}
</div></section>
@endsection
