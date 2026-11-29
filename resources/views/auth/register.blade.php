@extends('layouts.app')

@section('title', 'Create Account | GradeGenius')

@section('content')
<main class="gg-auth">
    <a href="{{ route('dashboard.landing') }}" class="gg-brand brand-wrapper">
        <div class="app-icon-badge">
            <img src="{{ asset('images/gradegenius_logo.png') }}" alt="GradeGenius Logo" class="logo-icon">
        </div>
        <div class="logo-text">Grade<span>Genius</span></div>
        <span class="logo-reports-badge">Reports</span>
    </a>
    <div class="gg-auth-corner-toggle">
        @include('partials.theme-toggle')
    </div>
    <div class="gg-auth-card">
        <div class="gg-auth-icon">@include('partials.icon', ['name' => 'users', 'size' => 28])</div>
        <h1>Create your account</h1>
        <p>Choose your role and start using GradeGenius Reports.</p>
        @if ($errors->any())
            <div class="gg-auth-error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus>
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            <label for="role">I am registering as</label>
            <select id="role" name="role" required onchange="handleRoleChange(this.value)">
                <option value="">Select a role</option>
                <option value="student" @selected(old('role') === 'student')>Learner</option>
                <option value="parent" @selected(old('role') === 'parent')>Parent</option>
                <option value="teacher" @selected(old('role') === 'teacher')>Teacher</option>
            </select>
            <div id="teacher_code_group" style="{{ old('role') === 'teacher' ? '' : 'display: none;' }}">
                <label for="teacher_code">School staff invite code (teachers only)</label>
                <input id="teacher_code" name="teacher_code" type="text" value="{{ old('teacher_code') }}" placeholder="Staff invite code" autocomplete="off">
                <p class="text-xs text-muted">Provided by your school administrator to verify educator credentials.</p>
            </div>
            <div id="parent_email_group" style="{{ old('role', 'student') === 'student' ? '' : 'display: none;' }}">
                <label for="parent_email">Verified parent email (students only, optional)</label>
                <input id="parent_email" name="parent_email" type="email" value="{{ old('parent_email') }}" autocomplete="email">
                <p class="text-xs text-muted">If provided, this must be an existing verified parent account. That guardian can view this student’s recorded dashboard and report visits.</p>
            </div>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <button class="gg-button gg-button-primary" type="submit">Create account @include('partials.icon', ['name' => 'arrow-right', 'size' => 16])</button>
        </form>
        <p class="gg-auth-footer">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
</main>
<script>
    function handleRoleChange(role) {
        var teacherGroup = document.getElementById('teacher_code_group');
        var parentGroup = document.getElementById('parent_email_group');
        if (teacherGroup) {
            teacherGroup.style.display = role === 'teacher' ? '' : 'none';
        }
        if (parentGroup) {
            parentGroup.style.display = role === 'student' ? '' : 'none';
        }
    }
</script>
@endsection
