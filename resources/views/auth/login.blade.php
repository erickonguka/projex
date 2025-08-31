@extends('layouts.app')

@section('title', 'Login - Projex')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50">
    <div class="bg-white rounded-lg p-8 w-96 shadow-lg">
        <div class="text-center mb-6">
            <div class="w-16 h-16 mx-auto mb-4">
                <svg viewBox="0 0 64 64" class="w-full h-full">
                    <path d="M8 4h40l8 8v44a4 4 0 01-4 4H12a4 4 0 01-4-4V8a4 4 0 014-4z" fill="#6366f1"/>
                    <path d="M48 4l8 8h-8V4z" fill="#4f46e5"/>
                    <text x="32" y="40" text-anchor="middle" fill="white" font-family="Arial, sans-serif" font-size="24" font-weight="bold">P</text>
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-gray-900">Sign in to Projex</h3>
            <p class="text-gray-600 mt-2">Welcome back! Please sign in to your account.</p>
        </div>
        <form action="{{ route('login') }}" method="POST">
            @csrf
            <div class="mb-4">
                <input type="email" name="email" placeholder="Email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" value="{{ old('email') }}" required>
            </div>
            <div class="mb-4">
                <input type="password" name="password" placeholder="Password" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
            </div>
            <div class="mb-4">
                <label class="flex items-center">
                    <input type="checkbox" name="remember" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <span class="ml-2 text-sm text-gray-700">Remember me</span>
                </label>
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ route('register') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800">Sign up</a>
                <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Sign in</button>
            </div>
        </form>
    </div>
</div>
@endsection