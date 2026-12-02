@extends('layouts.app')
@section('title', __('submission.queue'))
@section('content')
<section class="section"><div class="container project-flow">
    <a href="{{ route('submissions.queue', ['locale' => app()->getLocale()]) }}">{{ __('submission.queue') }}</a>
    <h1>{{ $project->data['title_fa'] }}</h1>
    <p>{{ __('submission.status.'.$project->status) }}</p>
    @if($project->review_note)<p>{{ $project->review_note }}</p>@endif
    @if($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif
    @include('submissions.summary')
    @if($project->status === 'submitted')
    <form class="content-card project-fields" method="post" action="{{ route('submissions.decide', ['locale' => app()->getLocale(), 'project' => $project]) }}">
        @csrf
        <label class="field"><span>{{ __('submission.review_note') }}</span><textarea name="note" rows="3">{{ is_string(old('note')) ? old('note') : '' }}</textarea></label>
        <p>{{ __('submission.publish_note') }}</p>
        <div class="project-actions">
            <button class="button button-secondary" name="decision" value="changes_requested">{{ __('submission.return') }}</button>
            <button class="button button-primary" name="decision" value="published">{{ __('submission.publish') }}</button>
        </div>
    </form>
    @endif
</div></section>
@endsection
