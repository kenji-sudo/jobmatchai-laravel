@extends('layouts.app')
@section('title', 'Profile')
@section('content')
<div class="card" style="max-width:820px">
    <h1>My profile</h1>
    <p><a class="btn btn-sm btn-ghost" href="{{ route('seeker.portfolio') }}">Manage my portfolio</a></p>
    <p class="small muted">Your name, contact number and address are masked for employers until you approve an interview request. Fields marked <span style="color:var(--bad)">*</span> are required.</p>
    <form method="POST" action="{{ route('seeker.profile') }}" novalidate>
        @csrf @method('PUT')
        <div class="grid g2">
            <div><label for="full_name" class="req">Full name</label>
                <input id="full_name" type="text" name="full_name" maxlength="120" data-person-name pattern="{{ \App\Rules\PersonName::HTML_PATTERN }}"
                       title="Letters and single spaces only — no numbers or symbols" value="{{ old('full_name', $profile->full_name) }}" @class(['is-invalid' => $errors->has('full_name')])>
                <div class="small muted">Letters and single spaces only — no numbers or symbols.</div>
                @include('partials.error', ['f' => 'full_name'])</div>
            <div><label for="seeker_type" class="req">Status</label>
                <select id="seeker_type" name="seeker_type" @class(['is-invalid' => $errors->has('seeker_type')])>@foreach (\App\Enums\SeekerType::cases() as $t)<option value="{{ $t->value }}" @selected(old('seeker_type', $profile->seeker_type->value) === $t->value)>{{ $t->label() }}</option>@endforeach</select>
                @include('partials.error', ['f' => 'seeker_type'])</div>
            <div><label for="phone_number">Phone number</label>
                <input id="phone_number" type="text" name="phone_number" inputmode="tel" value="{{ old('phone_number', $profile->phone_number) }}" @class(['is-invalid' => $errors->has('phone_number')])>
                @include('partials.error', ['f' => 'phone_number'])</div>
            <div><label for="home_address">Home address</label>
                <input id="home_address" type="text" name="home_address" value="{{ old('home_address', $profile->home_address) }}" @class(['is-invalid' => $errors->has('home_address')])>
                @include('partials.error', ['f' => 'home_address'])</div>
            <div><label for="academic_program" class="req">Academic program</label>
                <select id="academic_program" name="academic_program" @class(['is-invalid' => $errors->has('academic_program')])>@foreach ($programs as $p)<option @selected(old('academic_program', $profile->academic_program) === $p)>{{ $p }}</option>@endforeach</select>
                @include('partials.error', ['f' => 'academic_program'])</div>
            <div><label for="graduation_year">Graduation year</label>
                <input id="graduation_year" type="number" name="graduation_year" value="{{ old('graduation_year', $profile->graduation_year) }}" @class(['is-invalid' => $errors->has('graduation_year')])>
                @include('partials.error', ['f' => 'graduation_year'])</div>
            <div><label for="years_of_experience">Years of relevant work experience</label>
                <input id="years_of_experience" type="number" step="0.5" min="0" name="years_of_experience" value="{{ old('years_of_experience', $profile->years_of_experience) }}" @class(['is-invalid' => $errors->has('years_of_experience')])>
                @include('partials.error', ['f' => 'years_of_experience'])</div>
        </div>
        <label for="qualifications_summary">Qualifications summary</label>
        <textarea id="qualifications_summary" name="qualifications_summary" @class(['is-invalid' => $errors->has('qualifications_summary')])>{{ old('qualifications_summary', $profile->qualifications_summary) }}</textarea>
        @include('partials.error', ['f' => 'qualifications_summary'])
        <p><button class="btn">Save profile</button></p>
    </form>
</div>
@endsection
