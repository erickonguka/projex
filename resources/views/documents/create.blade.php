@extends('layouts.app')

@section('title', 'Create New Document - Projex')

@section('content')
<div class="min-h-screen bg-white flex items-center justify-center p-4">
    <div class="bg-white border border-gray-200 rounded-2xl shadow-lg p-8 w-full max-w-md">
        <div class="text-center mb-6">
            <h1 class="text-xl font-bold text-gray-800 mb-1">Create New Document</h1>
            <p class="text-sm text-gray-600">Start your collaborative whiteboard</p>
        </div>
        
        <form action="{{ route('documents.store') }}" method="POST" class="space-y-6">
            @csrf
            
            <div class="relative">
                <input type="text" 
                       id="title" 
                       name="title" 
                       value="{{ old('title', 'Untitled Whiteboard') }}"
                       class="peer w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-transparent"
                       placeholder="Document Title"
                       required>
                <label for="title" class="absolute left-3 top-2 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:top-2 peer-focus:text-xs peer-focus:text-blue-500">Document Title</label>
                @error('title')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            
            <div>
                <label class="flex items-center">
                    <input type="checkbox" 
                           name="is_public" 
                           value="1"
                           {{ old('is_public') ? 'checked' : '' }}
                           class="rounded text-blue-600 focus:ring-blue-500">
                    <span class="ml-2 text-sm text-gray-700">Make this document public</span>
                </label>
            </div>
            
            <div class="flex gap-3 pt-2">
                <button type="submit" 
                        class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg font-medium hover:bg-blue-700 transition-colors">
                    Create Document
                </button>
                
                <a href="{{ route('home') }}" 
                   class="flex-1 bg-gray-200 text-gray-700 py-2 px-4 rounded-lg font-medium text-center hover:bg-gray-300 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection