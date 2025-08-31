@extends('layouts.app')

@section('title', 'Timeline - Projex')

@section('content')
    <div class="min-h-screen bg-gray-50 relative">
        <!-- Animated Background -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none" style="z-index: -1;">
            <div class="absolute bottom-0 left-0 w-full h-96 overflow-hidden">
                <div class="absolute w-[300%] h-full"
                    style="background: linear-gradient(90deg, transparent, #dbeafe 25%, #dbeafe 75%, transparent); clip-path: polygon(0 60%, 10% 50%, 20% 55%, 30% 45%, 40% 60%, 50% 40%, 60% 55%, 70% 35%, 80% 50%, 90% 30%, 100% 45%, 100% 100%, 0% 100%); animation: slideWave1 20s linear infinite;">
                </div>
            </div>
        </div>

        <!-- Header -->
        <div class="bg-white border-b border-gray-200 relative z-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center gap-3">
                        <a href="/" class="flex items-center gap-3">
                            <div class="w-8 h-8">
                                <svg viewBox="0 0 64 64" class="w-full h-full">
                                    <path d="M8 4h40l8 8v44a4 4 0 01-4 4H12a4 4 0 01-4-4V8a4 4 0 014-4z" fill="#6366f1" />
                                    <path d="M48 4l8 8h-8V4z" fill="#4f46e5" />
                                    <text x="32" y="40" text-anchor="middle" fill="white" font-family="Arial, sans-serif"
                                        font-size="24" font-weight="bold">P</text>
                                </svg>
                            </div>
                            <span class="font-bold text-gray-800">Projex</span>
                        </a>
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-clock text-orange-600"></i>
                            </div>
                            <h1 class="text-xl font-bold text-gray-900">Activity Timeline</h1>
                        </div>
                    </div>
                    <a href="{{ route('home') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                        ← Back to Dashboard
                    </a>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 py-8 relative z-10">
            @if ($activities->count() > 0)
                <div class="relative">
                    <!-- Timeline Line -->
                    <div class="absolute left-6 sm:left-8 top-0 bottom-0 w-0.5 bg-gray-200"></div>

                    <div class="space-y-6">
                        @foreach ($activities as $activity)
                            <div class="relative flex items-start gap-4 sm:gap-6">
                                <!-- Timeline Dot -->
                                <div
                                    class="relative z-10 w-12 h-12 sm:w-16 sm:h-16 rounded-full flex items-center justify-center flex-shrink-0
                                @switch($activity->action)
                                    @case('document_created')
                                        bg-green-100 text-green-600
                                        @break
                                    @case('document_updated')
                                        bg-blue-100 text-blue-600
                                        @break
                                    @case('document_deleted')
                                        bg-red-100 text-red-600
                                        @break
                                    @case('major_content_change')
                                        bg-purple-100 text-purple-600
                                        @break
                                    @default
                                        bg-gray-100 text-gray-600
                                @endswitch">
                                    @switch($activity->action)
                                        @case('document_created')
                                            <i class="fas fa-plus text-lg"></i>
                                        @break

                                        @case('document_updated')
                                            <i class="fas fa-edit text-lg"></i>
                                        @break

                                        @case('document_deleted')
                                            <i class="fas fa-trash text-lg"></i>
                                        @break

                                        @case('major_content_change')
                                            <i class="fas fa-magic text-lg"></i>
                                        @break

                                        @default
                                            <i class="fas fa-circle text-lg"></i>
                                    @endswitch
                                </div>

                                <!-- Activity Card -->
                                <div
                                    class="flex-1 bg-white rounded-xl border border-gray-200 p-4 sm:p-6 shadow-sm hover:shadow-md transition-shadow">
                                    <div class="flex items-start justify-between mb-3">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-full flex items-center justify-center text-sm font-semibold">
                                                {{ substr($activity->user->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $activity->user->name }}</p>
                                                <p class="text-sm text-gray-500">
                                                    {{ $activity->created_at->diffForHumans() }}</p>
                                            </div>
                                        </div>
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        @switch($activity->action)
                                            @case('document_created')
                                                bg-green-100 text-green-800
                                                @break
                                            @case('document_updated')
                                                bg-blue-100 text-blue-800
                                                @break
                                            @case('document_deleted')
                                                bg-red-100 text-red-800
                                                @break
                                            @case('major_content_change')
                                                bg-purple-100 text-purple-800
                                                @break
                                            @default
                                                bg-gray-100 text-gray-800
                                        @endswitch">
                                            {{ ucwords(str_replace('_', ' ', $activity->action)) }}
                                        </span>
                                    </div>

                                    <p class="text-gray-700 mb-3">{{ $activity->description }}</p>

                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                        <a href="{{ route('documents.show', $activity->document->slug) }}"
                                            class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-medium text-sm truncate">
                                            <i class="fas fa-external-link-alt text-xs flex-shrink-0"></i>
                                            <span class="truncate">{{ $activity->document->title }}</span>
                                        </a>

                                        @if ($activity->metadata)
                                            <div class="flex flex-wrap items-center gap-2 sm:gap-4 text-xs text-gray-500">
                                                @if (isset($activity->metadata['blocks_count']))
                                                    <span class="flex items-center gap-1 whitespace-nowrap">
                                                        <i class="fas fa-cube"></i>
                                                        {{ $activity->metadata['blocks_count'] }} blocks
                                                    </span>
                                                @endif
                                                <span
                                                    class="text-gray-400">{{ $activity->created_at->format('M j, Y g:i A') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-8">
                    {{ $activities->links() }}
                </div>
            @else
                <div class="bg-white rounded-xl border border-gray-200 p-12 text-center">
                    <div class="w-20 h-20 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-clock text-orange-600 text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">No Activity Yet</h3>
                    <p class="text-gray-600 mb-6">Start creating and editing documents to see your activity timeline.</p>
                    <a href="{{ route('documents.create') }}"
                        class="inline-flex items-center gap-2 bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium">
                        <i class="fas fa-plus"></i>
                        Create Your First Document
                    </a>
                </div>
            @endif
        </div>
    </div>

    <style>
        @keyframes slideWave1 {
            0% {
                transform: translateX(-66.67%);
            }

            100% {
                transform: translateX(0%);
            }
        }
    </style>
<style>
#app-body { overflow: auto !important; }
</style>
@endsection
