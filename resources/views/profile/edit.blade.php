<x-app-layout title="My Profile">
    <x-slot name="header">My Profile</x-slot>
    <x-slot name="subheader">Update your name, email and password.</x-slot>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="card p-6">
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
