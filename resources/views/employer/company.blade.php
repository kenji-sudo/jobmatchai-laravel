@extends('layouts.app')
@section('title', 'Company profile')
@section('content')
<div class="card" style="max-width:820px">
    <h1>{{ $company ? 'Company profile' : 'Set up your company profile' }}</h1>
    @unless ($company)<p class="muted">This is required before you can post vacancies. Fields marked <span style="color:var(--bad)">*</span> are required.</p>@endunless
    <form method="POST" action="{{ route('employer.company') }}" novalidate>
        @csrf @method('PUT')
        <div class="grid g2">
            <div><label for="company_name" class="req">Company name</label>
                <input id="company_name" type="text" name="company_name" maxlength="150" value="{{ old('company_name', $user->company_name) }}" @class(['is-invalid' => $errors->has('company_name')])>
                @include('partials.error', ['f' => 'company_name'])</div>
            <div><label for="industry" class="req">Industry</label>
                <select id="industry" name="industry" @class(['is-invalid' => $errors->has('industry')])>
                    <option value="">Select industry</option>
                    @foreach ($industries as $i)<option @selected(old('industry', $company?->industry) === $i)>{{ $i }}</option>@endforeach
                </select>
                @include('partials.error', ['f' => 'industry'])</div>
            <div><label for="contact_person" class="req">Contact person</label>
                <input id="contact_person" type="text" name="contact_person" data-person-name maxlength="120" value="{{ old('contact_person', $company?->contact_person ?? $user->name) }}" @class(['is-invalid' => $errors->has('contact_person')])>
                @include('partials.error', ['f' => 'contact_person'])</div>
            <div><label for="contact_number" class="req">Contact number</label>
                <input id="contact_number" type="text" name="contact_number" inputmode="tel" placeholder="09171234567" value="{{ old('contact_number', $company?->contact_number) }}" @class(['is-invalid' => $errors->has('contact_number')])>
                @include('partials.error', ['f' => 'contact_number'])</div>
            <div><label for="address" class="req">Office address</label>
                <input id="address" type="text" name="address" value="{{ old('address', $company?->address) }}" @class(['is-invalid' => $errors->has('address')])>
                @include('partials.error', ['f' => 'address'])</div>
            <div><label for="website">Website</label>
                <input id="website" type="text" name="website" placeholder="https://" value="{{ old('website', $company?->website) }}" @class(['is-invalid' => $errors->has('website')])>
                @include('partials.error', ['f' => 'website'])</div>
        </div>
        <label for="description" class="req">About the company</label>
        <textarea id="description" name="description" @class(['is-invalid' => $errors->has('description')])>{{ old('description', $company?->description) }}</textarea>
        @include('partials.error', ['f' => 'description'])
        <p><button class="btn btn-gold">{{ $company ? 'Save company profile' : 'Save and continue' }}</button></p>
    </form>
</div>
@endsection
