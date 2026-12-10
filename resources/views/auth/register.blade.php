@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="card" style="max-width:620px;margin:10px auto">
    <h1>Create your account</h1>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label>I am a</label>
        <label class="check"><input type="radio" name="role" value="job_seeker" @checked(old('role', 'job_seeker') === 'job_seeker') onchange="toggleRole()"> Job seeker (WCC-QC graduating student or alumni)</label>
        <label class="check"><input type="radio" name="role" value="employer" @checked(old('role') === 'employer') onchange="toggleRole()"> Employer</label>

        <label for="name" class="req">Full name</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="120" data-person-name
               pattern="{{ \App\Rules\PersonName::HTML_PATTERN }}" title="Letters and single spaces only — no numbers or symbols" @class(['is-invalid' => $errors->has('name')])>
        <div class="small muted">Letters and single spaces only — no numbers or symbols.</div>
        @include('partials.error', ['f' => 'name'])
        <label for="email" class="req">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" @class(['is-invalid' => $errors->has('email')])>
        @include('partials.error', ['f' => 'email'])

        <div id="seeker-fields">
            <label for="seeker_type">Status</label>
            <select id="seeker_type" name="seeker_type">
                @foreach (\App\Enums\SeekerType::cases() as $t)
                    <option value="{{ $t->value }}" @selected(old('seeker_type') === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
            <label for="academic_program" class="req">Academic program</label>
            <select id="academic_program" name="academic_program" @class(['is-invalid' => $errors->has('academic_program')])>
                <option value="">Select your program</option>
                @foreach ($programs as $p)<option @selected(old('academic_program') === $p)>{{ $p }}</option>@endforeach
            </select>
            @include('partials.error', ['f' => 'academic_program'])
        </div>
        <div id="employer-fields">
            <label for="company_name" class="req">Company name</label>
            <input id="company_name" type="text" name="company_name" maxlength="150" value="{{ old('company_name') }}" @class(['is-invalid' => $errors->has('company_name')])>
            @include('partials.error', ['f' => 'company_name'])
            <div class="small muted">After verifying your email you will set up your company profile.</div>
        </div>

        <label for="password" class="req">Password</label>
        <input id="password" type="password" name="password" required autocomplete="new-password" @class(['is-invalid' => $errors->has('password')])>
        <div class="small muted">At least 8 characters with letters and numbers.</div>
        @include('partials.error', ['f' => 'password'])
        <label for="password_confirmation" class="req">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

        <div @class(['alert alert-warn small', 'is-invalid' => $errors->has('privacy_consent')]) style="margin-top:16px">
            <label class="check" style="margin:0"><input type="checkbox" name="privacy_consent" value="1" @checked(old('privacy_consent')) required>
                I consent to JobMatchAI collecting and processing my personal data for job matching as described in the
                <a href="{{ route('privacy') }}" target="_blank">privacy notice</a>, in accordance with the Data Privacy Act of 2012 (RA 10173).</label>
        </div>
        <p><button class="btn" style="width:100%">Create account</button></p>
    </form>
</div>
@push('scripts')
<script>
function toggleRole() {
    const employer = document.querySelector('input[name=role]:checked').value === 'employer';
    document.getElementById('seeker-fields').style.display = employer ? 'none' : '';
    document.getElementById('employer-fields').style.display = employer ? '' : 'none';
}
toggleRole();
</script>
@endpush
@endsection
