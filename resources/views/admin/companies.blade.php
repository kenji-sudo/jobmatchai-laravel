@extends('layouts.app')
@section('title', 'Companies')
@section('content')
<h1>Companies</h1>
<p class="muted">The Career Center can encode vacancies for partner companies that do not use the system themselves.</p>
<details class="card" @if ($errors->any()) open @endif>
    <summary><strong>Add a company</strong></summary>
    <form method="POST" action="{{ route('admin.companies.store') }}" novalidate>
        @csrf
        <div class="grid g2">
            <div><label for="company_name" class="req">Company name</label><input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}" @class(['is-invalid' => $errors->has('company_name')])>@include('partials.error', ['f' => 'company_name'])</div>
            <div><label for="industry" class="req">Industry</label><select id="industry" name="industry" @class(['is-invalid' => $errors->has('industry')])><option value="">Select industry</option>@foreach ($industries as $i)<option @selected(old('industry') === $i)>{{ $i }}</option>@endforeach</select>@include('partials.error', ['f' => 'industry'])</div>
            <div><label for="email" class="req">Company email</label><input id="email" type="email" name="email" value="{{ old('email') }}" @class(['is-invalid' => $errors->has('email')])>@include('partials.error', ['f' => 'email'])</div>
            <div><label for="contact_person" class="req">Contact person</label><input id="contact_person" type="text" name="contact_person" data-person-name value="{{ old('contact_person') }}" @class(['is-invalid' => $errors->has('contact_person')])>@include('partials.error', ['f' => 'contact_person'])</div>
            <div><label for="contact_number" class="req">Contact number</label><input id="contact_number" type="text" name="contact_number" placeholder="09171234567" value="{{ old('contact_number') }}" @class(['is-invalid' => $errors->has('contact_number')])>@include('partials.error', ['f' => 'contact_number'])</div>
            <div><label for="address" class="req">Office address</label><input id="address" type="text" name="address" value="{{ old('address') }}" @class(['is-invalid' => $errors->has('address')])>@include('partials.error', ['f' => 'address'])</div>
            <div><label for="website">Website</label><input id="website" type="text" name="website" value="{{ old('website') }}" @class(['is-invalid' => $errors->has('website')])>@include('partials.error', ['f' => 'website'])</div>
        </div>
        <label for="description" class="req">About the company</label><textarea id="description" name="description" @class(['is-invalid' => $errors->has('description')])>{{ old('description') }}</textarea>@include('partials.error', ['f' => 'description'])
        <p><button class="btn btn-gold">Add company and encode a vacancy</button></p>
    </form>
</details>
<form class="card" style="display:flex;gap:10px"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search companies"><button class="btn">Search</button></form>
<div class="card">
<table>
    <thead><tr><th>Company</th><th>Industry</th><th>Contact</th><th>Vacancies</th><th></th></tr></thead>
    <tbody>
    @forelse ($companies as $c)
        <tr>
            <td><strong>{{ $c->company_name }}</strong>@if ($c->companyProfile?->managed_by_career_center)<div><span class="badge b-gold">Encoded by Career Center</span></div>@endif</td>
            <td class="small">{{ $c->companyProfile?->industry ?? 'Profile not set up' }}</td>
            <td class="small">{{ $c->companyProfile?->contact_person }}<div class="muted">{{ $c->email }}</div></td>
            <td>{{ $c->job_postings_count }}</td>
            <td><a class="btn btn-sm" href="{{ route('employer.jobs.create', ['company' => $c->id]) }}">Encode vacancy</a></td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No companies yet.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $companies->links('partials.pager') }}
</div>
@endsection
