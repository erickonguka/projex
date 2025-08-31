@extends('layouts.app')

@section('title', 'Dashboard - Projex')

@section('content')
<div class="min-h-screen bg-gray-50 relative">
    <!-- Header -->
    <div class="bg-white border-b border-gray-200 relative z-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-3">
                    <a href="/" class="flex items-center gap-3">
                        <div class="w-8 h-8">
                            <svg viewBox="0 0 64 64" class="w-full h-full">
                                <path d="M8 4h40l8 8v44a4 4 0 01-4 4H12a4 4 0 01-4-4V8a4 4 0 014-4z" fill="#6366f1"/>
                                <path d="M48 4l8 8h-8V4z" fill="#4f46e5"/>
                                <text x="32" y="40" text-anchor="middle" fill="white" font-family="Arial, sans-serif" font-size="24" font-weight="bold">P</text>
                            </svg>
                        </div>
                        <span class="font-bold text-gray-800">Projex</span>
                    </a>
                    <h1 class="text-xl font-bold text-gray-900">Dashboard</h1>
                </div>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <button id="userMenuButton" class="flex items-center gap-2 px-3 py-2 hover:bg-gray-100 rounded-lg transition-colors">
                            @if(auth()->user()->avatar)
                                <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar" class="w-8 h-8 rounded-full object-cover">
                            @else
                                <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-full flex items-center justify-center text-sm font-semibold">
                                    {{ substr(auth()->user()->name, 0, 1) }}
                                </div>
                            @endif
                            <span class="text-sm font-medium text-gray-900">{{ auth()->user()->name }}</span>
                            <i class="fas fa-chevron-down text-gray-400 text-xs"></i>
                        </button>
                        <div id="userMenu" class="absolute right-0 top-full mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg hidden z-50">
                            <button id="openProfile" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 border-0 bg-transparent">Profile</button>
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 border-0 bg-transparent">Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 relative z-10">
    <div class="max-w-7xl mx-auto">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
            <p class="text-gray-600">Welcome back, {{ auth()->user()->name }}</p>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 mb-8">
            <div class="bg-white rounded-lg p-6 shadow-sm border">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">My Documents</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['total_documents'] }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg p-6 shadow-sm border">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Collaborations</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['collaborated_documents'] }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg p-6 shadow-sm border">
                <div class="flex items-center">
                    <div class="p-2 bg-purple-100 rounded-lg">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Blocks</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['total_blocks'] }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg p-6 shadow-sm border">
                <div class="flex items-center">
                    <div class="p-2 bg-orange-100 rounded-lg">
                        <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Comments</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['comments_count'] }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6">
            <!-- Quick Actions -->
            <div class="bg-white rounded-lg p-4 lg:p-6 shadow-sm border">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="{{ route('documents.create') }}" class="flex items-center p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                        <svg class="w-5 h-5 text-blue-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                        <span class="text-blue-700 font-medium text-sm lg:text-base">Create New Document</span>
                    </a>
                    <a href="{{ route('documents.index') }}" class="flex items-center p-3 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                        <svg class="w-5 h-5 text-green-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                        <span class="text-green-700 font-medium text-sm lg:text-base">Browse Documents</span>
                    </a>
                    <button id="openProfileFromActions" class="w-full flex items-center p-3 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                        <svg class="w-5 h-5 text-purple-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span class="text-purple-700 font-medium text-sm lg:text-base">Edit Profile</span>
                    </button>
                    <a href="{{ route('timeline') }}" class="w-full flex items-center p-3 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors">
                        <svg class="w-5 h-5 text-orange-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="text-orange-700 font-medium text-sm lg:text-base">Activity Timeline</span>
                    </a>
                </div>
            </div>

            <!-- Recent Documents -->
            <div class="lg:col-span-2 bg-white rounded-lg p-4 lg:p-6 shadow-sm border">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Recent Documents</h3>
                    <a href="{{ route('documents.index') }}" class="text-sm text-blue-600 hover:text-blue-800">View all</a>
                </div>
                @if($stats['recent_documents']->count() > 0)
                    <div class="space-y-3 max-h-80 overflow-y-auto">
                        @foreach($stats['recent_documents'] as $doc)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="flex items-center mb-2 sm:mb-0">
                                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900 truncate">{{ $doc->title }}</p>
                                        <p class="text-sm text-gray-500">{{ $doc->updated_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                                <a href="{{ route('documents.show', $doc->slug) }}" class="text-blue-600 hover:text-blue-800 font-medium text-sm whitespace-nowrap">Open</a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8">
                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <p class="text-gray-500">No documents yet</p>
                        <a href="{{ route('documents.create') }}" class="text-blue-600 hover:text-blue-800 font-medium">Create your first document</a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Storage Info -->
        <div class="mt-6 bg-white rounded-lg p-6 shadow-sm border">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Storage Usage</h3>
                    <p class="text-gray-600">{{ number_format($stats['storage_used'] / 1024, 2) }} KB used</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-500">{{ $stats['total_documents'] }} documents</p>
                    <p class="text-sm text-gray-500">{{ $stats['total_blocks'] }} blocks total</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Animated Background Waves -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none" style="z-index: -1;">
        <div class="absolute bottom-0 left-0 w-full h-96 overflow-hidden">
            <div class="absolute w-[300%] h-full" style="background: linear-gradient(90deg, transparent, #dbeafe 25%, #dbeafe 75%, transparent); clip-path: polygon(0 60%, 10% 50%, 20% 55%, 30% 45%, 40% 60%, 50% 40%, 60% 55%, 70% 35%, 80% 50%, 90% 30%, 100% 45%, 100% 100%, 0% 100%); animation: slideWave1 20s linear infinite;"></div>
            <div class="absolute w-[300%] h-full" style="background: linear-gradient(90deg, transparent, #bfdbfe 25%, #bfdbfe 75%, transparent); clip-path: polygon(0 70%, 15% 65%, 25% 75%, 35% 60%, 45% 80%, 55% 55%, 65% 75%, 75% 50%, 85% 70%, 95% 45%, 100% 60%, 100% 100%, 0% 100%); animation: slideWave2 15s linear infinite reverse;"></div>
            <div class="absolute w-[300%] h-full" style="background: linear-gradient(90deg, transparent, #93c5fd 25%, #93c5fd 75%, transparent); clip-path: polygon(0 80%, 12% 75%, 24% 85%, 36% 70%, 48% 90%, 60% 65%, 72% 85%, 84% 60%, 96% 80%, 100% 70%, 100% 100%, 0% 100%); animation: slideWave3 25s linear infinite;"></div>
        </div>
        
        <style>
            @keyframes slideWave1 {
                0% { transform: translateX(-66.67%); }
                100% { transform: translateX(0%); }
            }
            @keyframes slideWave2 {
                0% { transform: translateX(-66.67%); }
                100% { transform: translateX(0%); }
            }
            @keyframes slideWave3 {
                0% { transform: translateX(-66.67%); }
                100% { transform: translateX(0%); }
            }
        </style>
    </div>
</div>

@include('components.profile-modal')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/css/intlTelInput.css">
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/intlTelInput.min.js"></script>

<style>
#app-body { overflow: auto !important; }
</style>

<script>
// User menu toggle
document.getElementById('userMenuButton')?.addEventListener('click', () => {
    document.getElementById('userMenu').classList.toggle('hidden');
});

// Close menus when clicking outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('#userMenuButton')) {
        document.getElementById('userMenu').classList.add('hidden');
    }
});
</script>
@endsection