@extends('layouts.app')
@section('title', 'Portfolio')
@section('portal', '1')
@section('content')
<header class="page-header">
    <p class="eyebrow">My career</p>
    <h1>Portfolio</h1>
    <p>Show your projects, capstone, designs, publications and awards. Employers see your entries with personal details hidden while they screen applicants; your links are shown only after they shortlist you.</p>
</header>

<section class="card guide-section">
    <div class="workflow-list-heading"><h2>Your portfolio</h2><span class="workflow-chip">{{ $items->count() }}</span></div>
    @if ($items->isEmpty())
        <p>No entries yet. Add your first project below.</p>
    @else
        <ul class="jm-portfolio-list">
        @foreach ($items as $item)
            <li class="jm-portfolio-item">
                <div>
                    <span class="jm-portfolio-type">{{ $item->item_type }}{{ $item->year ? ' · '.$item->year : '' }}</span>
                    <h3>{{ $item->title }}</h3>
                    @if (trim((string) $item->description) !== '') <p class="preserve-lines">{{ $item->description }}</p> @endif
                    @if ($item->link_url && jm_web_link($item->link_url)) <a href="{{ $item->link_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $item->link_url }}</a> @endif
                </div>
                <form method="post" action="/portal/portfolio/{{ $item->id }}/delete">@csrf<button class="button outline" data-confirm-action="Remove this portfolio entry?">Remove</button></form>
            </li>
        @endforeach
        </ul>
    @endif
</section>

<section class="card guide-section" id="add">
    <h2>Add an entry</h2>
    <form method="post" action="/portal/portfolio" data-highlight-required novalidate>@csrf
        @include('partials.validation-summary')
        <div class="csharp-form-grid">
            <label>Title<input name="Title" value="{{ old('Title') }}" maxlength="120" required placeholder="e.g. JobMatch AI capstone"></label>
            <label>Type<select name="ItemType" required>@foreach (\App\Models\PortfolioItem::TYPES as $type) <option value="{{ $type }}" @selected(old('ItemType', 'Project') === $type)>{{ $type }}</option> @endforeach</select></label>
            <label>Year (optional)<input type="number" name="Year" value="{{ old('Year') }}" min="1990" max="{{ now()->year + 1 }}"></label>
            <label>Link (optional)<input type="url" name="LinkUrl" value="{{ old('LinkUrl') }}" maxlength="500" placeholder="https://github.com/you/project"></label>
        </div>
        <label>Description (optional)<textarea name="Description" rows="4" maxlength="1000">{{ old('Description') }}</textarea></label>
        <p class="jm-hint">Do not put your phone number, address or email in the title or description.</p>
        <div class="form-footer"><button class="button">Add to portfolio</button></div>
    </form>
</section>
@endsection
