@extends('layouts.app')

@section('title', 'Unsubscribed - Projex')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8 text-center">
        <div class="mb-6">
            <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">Unsubscribed</h1>
            <p class="text-gray-600">You have been unsubscribed from collaboration notifications for this document.</p>
        </div>
        
        <div class="space-y-3">
            <a href="/" class="block w-full bg-blue-500 text-white py-2 px-4 rounded-lg hover:bg-blue-600 transition-colors">
                Return to Projex
            </a>
            <p class="text-sm text-gray-500">
                You can re-enable notifications by visiting the document and updating your preferences.
            </p>
        </div>
    </div>
</div>
@endsection