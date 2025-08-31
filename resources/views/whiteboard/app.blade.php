@extends('layouts.app')

@section('title', $document->title . ' - Projex')

@section('content')
    <div id="whiteboardApp" class="h-screen overflow-hidden bg-white">
        @if (isset($isDemoMode) && $isDemoMode)
            <!-- Demo Warning Banner -->
            <div
                class="fixed top-0 left-0 right-0 bg-gradient-to-r from-orange-500 to-red-500 text-white z-[60] px-4 py-2 text-center text-sm font-medium shadow-lg pointer-events-none">
                <div class="flex items-center justify-center gap-4">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle animate-pulse"></i>
                        <span>Demo Mode: 1/1 Documents Used</span>
                    </div>
                    <span class="hidden sm:inline">•</span>
                    <span class="hidden sm:inline">Changes saved locally only!</span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('register') }}"
                            class="underline hover:no-underline font-semibold pointer-events-auto">Sign up</a>
                        <span>for unlimited documents</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Top Navigation -->
        <div
            class="fixed {{ isset($isDemoMode) && $isDemoMode ? 'top-10' : 'top-0' }} left-0 right-0 bg-white border-b border-gray-200 z-50 flex items-center justify-between px-2 sm:px-4 py-2">
            <div class="flex items-center gap-2 sm:gap-4">
                <a href="/documents" class="flex items-center gap-3 hover:opacity-80 transition-opacity">
                    <div class="w-8 h-8">
                        <svg viewBox="0 0 64 64" class="w-full h-full">
                            <path d="M8 4h40l8 8v44a4 4 0 01-4 4H12a4 4 0 01-4-4V8a4 4 0 014-4z" fill="#6366f1" />
                            <path d="M48 4l8 8h-8V4z" fill="#4f46e5" />
                            <text x="32" y="40" text-anchor="middle" fill="white" font-family="Arial, sans-serif"
                                font-size="24" font-weight="bold">P</text>
                        </svg>
                    </div>
                    <span class="font-bold text-gray-800 hidden sm:block">Projex</span>
                </a>
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    <input type="text" value="{{ $document->title }}"
                        class="text-sm sm:text-lg font-bold text-gray-800 bg-transparent border-none focus:outline-none focus:bg-gray-50 px-1 sm:px-2 py-1 rounded w-full min-w-0 max-w-xs sm:max-w-md"
                        id="documentTitle">
                    <button id="confirmTitleBtn"
                        class="hidden px-2 py-1 text-xs bg-blue-500 text-white rounded hover:bg-blue-600 transition-colors flex-shrink-0">
                        ✓
                    </button>
                </div>

                <!-- Mode Switcher -->
                <div class="mode-switcher bg-gray-100 border border-gray-200 rounded-full p-1 hidden sm:flex">
                    <button class="mode-button active" data-mode="design">Design</button>
                    <button class="mode-button" data-mode="view">View</button>
                    <button class="mode-button" data-mode="comment">Comment</button>
                </div>
                <!-- Mobile Mode Switcher -->
                <div class="mode-switcher bg-gray-100 border border-gray-200 rounded-full p-1 flex sm:hidden">
                    <button class="mode-button active text-xs px-2" data-mode="design">D</button>
                    <button class="mode-button text-xs px-2" data-mode="view">V</button>
                    <button class="mode-button text-xs px-2" data-mode="comment">C</button>
                </div>
            </div>

            <div class="flex items-center gap-1 sm:gap-3">
                <div class="flex items-center gap-1 sm:gap-2">
                    <div id="collaborationAvatars" class="collaboration-avatars flex -space-x-2">
                        <!-- Collaborator avatars will be populated by JavaScript -->
                    </div>
                    <div class="relative">
                        <button id="userMenuButton"
                            class="flex items-center gap-1 sm:gap-2 px-1 sm:px-2 py-1 hover:bg-gray-100 rounded-lg transition-colors">
                            @if (auth()->user() && auth()->user()->avatar)
                                <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar"
                                    class="w-8 h-8 rounded-full object-cover shadow-sm">
                            @else
                                <div
                                    class="w-8 h-8 bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-full flex items-center justify-center text-sm font-semibold shadow-sm">
                                    {{ substr(auth()->user()->name ?? 'Demo', 0, 1) }}
                                </div>
                            @endif
                            <div class="hidden sm:block text-left">
                                <div class="text-sm font-medium text-gray-900">{{ auth()->user()->name ?? 'Demo User' }}
                                </div>
                            </div>
                            <i class="fas fa-chevron-down text-gray-400 text-xs hidden sm:block"></i>
                        </button>
                        <div id="userMenu"
                            class="absolute right-0 top-full mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg hidden z-[1003]">
                            @auth
                                <button id="openProfile"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</button>
                                <button class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                    id="inviteCollaborator">Invite Collaborator</button>
                                <button id="openSettings"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Settings</button>
                                <button id="showTimeline"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Timeline
                                    Preview</button>
                                <hr class="my-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Logout</button>
                                </form>
                            @else
                                @if (isset($isDemoMode) && $isDemoMode)
                                    <button id="openSettings"
                                        class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Settings</button>
                                    <hr class="my-1">
                                @endif
                                <a href="{{ route('login') }}"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 block">Login to
                                    Save</a>
                                <a href="{{ route('register') }}"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 block">Sign Up</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>



        <!-- Left Sidebar with Tools -->
        <div
            class="fixed left-0 {{ isset($isDemoMode) && $isDemoMode ? 'top-24' : 'top-16' }} bottom-0 w-16 sm:w-20 bg-white border-r border-gray-200 z-40 flex flex-col items-center py-2 sm:py-4 gap-1 sm:gap-2 overflow-y-auto shadow-sm">
            <!-- Design Tools -->
            <div id="designTools" class="flex flex-col gap-1">
                <button class="tool-button" onclick="window.toggleDocuments()" title="Documents">
                    <i class="fas fa-folder"></i>
                </button>
                <button class="tool-button" onclick="toggleSettings()" title="Settings">
                    <i class="fas fa-cog"></i>
                </button>
                <div class="w-12 h-px bg-gray-300 my-2"></div>
                <button class="tool-button active" data-tool="select" title="Select">
                    <i class="fas fa-mouse-pointer"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('text')" title="Text">
                    <i class="fas fa-font"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('heading')" title="Heading">
                    <i class="fas fa-heading"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('paragraph')" title="Paragraph">
                    <i class="fas fa-paragraph"></i>
                </button>
                <button class="tool-button" data-tool="connector" title="Connect Blocks (Ctrl+Shift+C)" onclick="window.app?.setTool('connector')">
                    <i class="fas fa-project-diagram"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('table')" title="Table">
                    <i class="fas fa-table"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('image')" title="Image">
                    <i class="fas fa-image"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('list')" title="List">
                    <i class="fas fa-list"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('link')" title="Link">
                    <i class="fas fa-link"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('video')" title="Video">
                    <i class="fas fa-video"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('document')" title="Document">
                    <i class="fas fa-file-alt"></i>
                </button>
                <button class="tool-button" onclick="window.app?.addBlock('recording')" title="Recording">
                    <i class="fas fa-microphone"></i>
                </button>
                <button class="tool-button" onclick="window.app?.groupSelectedBlocks()" title="Group Selected">
                    <i class="fas fa-object-group"></i>
                </button>
                <button class="tool-button" onclick="window.app?.clearBoard()" title="Clear Board">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>

            <!-- View Tools -->
            <div id="viewTools" class="hidden flex-col gap-1">
                <button class="tool-button" onclick="window.toggleDocuments()" title="Documents">
                    <i class="fas fa-folder"></i>
                </button>
                <button class="tool-button" onclick="toggleSettings()" title="Settings">
                    <i class="fas fa-cog"></i>
                </button>
                <div class="w-12 h-px bg-gray-300 my-2"></div>
                <button class="tool-button" onclick="window.app?.canvas?.fitToContent()" title="Fit to Content">
                    <i class="fas fa-expand-arrows-alt"></i>
                </button>
                @if (!isset($isDemoMode) || !$isDemoMode)
                    <button class="tool-button" onclick="window.app?.exportDocument('png')" title="Export PNG">
                        <i class="fas fa-image"></i>
                    </button>
                    <button class="tool-button" onclick="window.app?.exportDocument('pdf')" title="Export PDF">
                        <i class="fas fa-file-pdf"></i>
                    </button>
                    <button class="tool-button" onclick="window.app?.exportDocument('json')" title="Export JSON">
                        <i class="fas fa-download"></i>
                    </button>
                @endif
            </div>

            <!-- Comment Tools -->
            <div id="commentTools" class="hidden flex-col gap-1">
                <button class="tool-button" onclick="window.toggleDocuments()" title="Documents">
                    <i class="fas fa-folder"></i>
                </button>
                <button class="tool-button" onclick="toggleSettings()" title="Settings">
                    <i class="fas fa-cog"></i>
                </button>
                <div class="w-12 h-px bg-gray-300 my-2"></div>
                <button class="tool-button active" data-tool="comment" title="Add Comment">
                    <i class="fas fa-comment"></i>
                </button>
                <button class="tool-button" onclick="window.app?.resolveAllComments()" title="Resolve All">
                    <i class="fas fa-check-circle"></i>
                </button>
            </div>
        </div>

        <!-- Zoom Controls -->
        <div
            class="fixed bottom-4 left-20 sm:left-24 bg-white/95 backdrop-blur-lg rounded-full p-1 shadow-lg z-[999] flex gap-1">
            <button
                class="w-8 h-8 rounded-full bg-white hover:bg-gray-100 flex items-center justify-center text-gray-600 hover:text-blue-600 transition-colors text-sm"
                id="zoomOut" title="Zoom Out">
                <i class="fas fa-minus"></i>
            </button>
            <span id="zoomLevel" class="px-2 py-1 text-xs font-medium text-gray-700 min-w-[40px] text-center">50%</span>
            <button
                class="w-8 h-8 rounded-full bg-white hover:bg-gray-100 flex items-center justify-center text-gray-600 hover:text-blue-600 transition-colors text-sm"
                id="zoomIn" title="Zoom In">
                <i class="fas fa-plus"></i>
            </button>
            <button
                class="w-8 h-8 rounded-full bg-white hover:bg-gray-100 flex items-center justify-center text-gray-600 hover:text-blue-600 transition-colors text-xs"
                id="fitToContent" title="Fit to Content">
                <i class="fas fa-expand-arrows-alt"></i>
            </button>
        </div>

        <!-- Status Indicator -->
        <div
            class="fixed bottom-4 right-4 bg-white/95 backdrop-blur-lg rounded-full px-5 py-2 shadow-lg z-[999] flex items-center gap-2">
            <span id="statusText"
                class="text-sm text-gray-600">{{ isset($isDemoMode) && $isDemoMode ? 'Demo Mode - 1/1 Documents Used' : 'Ready to create' }}</span>
            <span id="documentSize" class="text-xs text-gray-500">{{ $document->formatted_size ?? '0 B' }}</span>
            <div
                class="w-2 h-2 {{ isset($isDemoMode) && $isDemoMode ? 'bg-orange-500' : 'bg-green-500' }} rounded-full animate-pulse">
            </div>
        </div>

        <!-- Main Canvas -->
        <div id="canvasContainer" class="fixed overflow-hidden"
            style="{{ isset($isDemoMode) && $isDemoMode ? 'top: 100px' : 'top: 60px' }}; left: 64px; right: 0; bottom: 0;">
            <style>
                @media (min-width: 640px) {
                    #canvasContainer {
                        left: 80px !important;
                    }
                }
            </style>
            <div id="canvasBoard" class="absolute bg-white"
                style="width: 999999px; height: 999999px; background-image: radial-gradient(circle, #e5e7eb 1px, transparent 1px); background-size: 20px 20px; transform-origin: 0 0;">
                <svg id="connectionSvg" class="absolute inset-0"
                    style="width: 100%; height: 100%; z-index: 5; pointer-events: auto;">
                </svg>
                <div id="canvasBlocks" class="absolute inset-0" style="z-index: 10; pointer-events: auto;"></div>
                <div id="groupsLayer" class="absolute inset-0 pointer-events-none" style="z-index: 15;"></div>
                <div id="commentsLayer" class="absolute inset-0 pointer-events-none" style="z-index: 20;"></div>
                <canvas id="drawingCanvas" class="absolute inset-0"
                    style="width: 100%; height: 100%; pointer-events: none; z-index: 25;"></canvas>
            </div>
        </div>

        <!-- Context Menu -->
        <div id="contextMenu" class="context-menu fixed hidden z-50">
            <div class="context-menu-item" data-action="add-text">
                <i class="fas fa-font"></i>
                <span>Add Text</span>
            </div>
            <div class="context-menu-item" data-action="add-heading">
                <i class="fas fa-heading"></i>
                <span>Add Heading</span>
            </div>
            <div class="context-menu-item" data-action="add-paragraph">
                <i class="fas fa-paragraph"></i>
                <span>Add Paragraph</span>
            </div>
            <div class="context-menu-item" data-action="add-table">
                <i class="fas fa-table"></i>
                <span>Add Table</span>
            </div>
            <div class="context-menu-item" data-action="add-list">
                <i class="fas fa-list"></i>
                <span>Add List</span>
            </div>
            <div class="context-menu-item" data-action="add-image">
                <i class="fas fa-image"></i>
                <span>Add Image</span>
            </div>
            <div class="context-menu-item" data-action="add-link">
                <i class="fas fa-link"></i>
                <span>Add Link</span>
            </div>
            <div class="context-menu-item" data-action="add-code">
                <i class="fas fa-code"></i>
                <span>Add Code</span>
            </div>
            <div class="context-menu-item" data-action="add-audio">
                <i class="fas fa-music"></i>
                <span>Add Audio</span>
            </div>
            <div class="context-menu-item" data-action="add-video">
                <i class="fas fa-video"></i>
                <span>Add Video</span>
            </div>
        </div>

        <!-- Documents Panel -->
        <div id="documentsPanel"
            class="fixed top-0 left-0 w-80 h-full bg-white border-r border-gray-200 transform -translate-x-full transition-transform z-[1002]">
            <div class="h-full bg-white border-r border-gray-200">
                <div class="h-full flex flex-col p-4">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Documents</h2>
                        <button id="closeDocuments" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    @auth
                        <button onclick="createNewDocument()"
                            class="w-full mb-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>New Document
                        </button>
                    @else
                        <div class="mb-4">
                            <button onclick="createNewDocument()"
                                class="w-full mb-3 px-4 py-2 bg-gray-400 text-white rounded-lg cursor-not-allowed opacity-60"
                                disabled>
                                <i class="fas fa-plus mr-2"></i>New Document (1/1 Used)
                            </button>
                            <div class="p-3 bg-orange-50 border border-orange-200 rounded-lg text-center">
                                <div class="text-orange-800 font-medium mb-2">
                                    <i class="fas fa-info-circle mr-1"></i>Demo Limit Reached
                                </div>
                                <div class="text-sm text-orange-700 mb-3">
                                    Demo users can create only 1 document. Sign up for unlimited documents!
                                </div>
                                <div class="flex gap-2">
                                    <a href="{{ route('register') }}"
                                        class="flex-1 bg-orange-500 text-white px-3 py-2 rounded text-sm font-medium hover:bg-orange-600 transition-colors">
                                        Sign Up
                                    </a>
                                    <a href="{{ route('login') }}"
                                        class="flex-1 bg-white text-orange-500 border border-orange-300 px-3 py-2 rounded text-sm font-medium hover:bg-orange-50 transition-colors">
                                        Login
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endauth

                    <!-- Search Bar -->
                    <div class="mb-4 search-container relative">
                        <div class="relative">
                            <input type="text" id="documentSearch"
                                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                                placeholder="Search documents...">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400 text-sm"></i>
                        </div>
                        <div id="searchResults"
                            class="absolute top-full left-0 right-0 bg-white border border-gray-200 rounded-lg shadow-lg hidden z-50 max-h-60 overflow-y-auto mt-1">
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto">
                        @auth
                            @php
                                $allDocs = $documents->merge($collaboratedDocuments ?? collect());
                                $groupedDocs = $allDocs
                                    ->groupBy(function ($doc) {
                                        return $doc->created_at->format('Y-m-d');
                                    })
                                    ->sortKeysDesc();
                            @endphp

                            @foreach ($groupedDocs as $date => $docs)
                                <div class="mb-4">
                                    <h3 class="text-sm font-medium text-gray-600 mb-2">
                                        {{ \Carbon\Carbon::parse($date)->isToday() ? 'Today' : (\Carbon\Carbon::parse($date)->isYesterday() ? 'Yesterday' : \Carbon\Carbon::parse($date)->format('M j, Y')) }}
                                    </h3>
                                    <div class="space-y-2">
                                        @foreach ($docs as $doc)
                                            <div class="doc-item p-3 rounded-lg cursor-pointer transition-all hover:bg-gray-100 {{ $doc->id === $document->id ? 'bg-blue-50 border border-blue-200' : '' }} group doc-item-{{ $doc->id }}"
                                                onclick="window.location.href='/d/{{ $doc->slug }}'">
                                                <div class="flex items-center justify-between">
                                                    <div class="flex-1 min-w-0">
                                                        <div class="flex items-center gap-2">
                                                            <div class="font-medium text-gray-800 truncate">{{ $doc->title }}</div>
                                                            @if (isset($doc->is_shared) && $doc->is_shared)
                                                                <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded">Shared</span>
                                                            @endif
                                                        </div>
                                                        <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                                                            <span>{{ $doc->created_at->format('g:i A') }}</span>
                                                            @if ($doc->updated_at->gt($doc->created_at))
                                                                <span class="text-blue-500">• Edited
                                                                    {{ $doc->updated_at->diffForHumans() }}</span>
                                                            @endif
                                                            <span class="text-gray-400">• {{ $doc->formatted_size }}</span>
                                                        </div>
                                                    </div>
                                                    @if (!isset($doc->is_shared) || !$doc->is_shared)
                                                        <button
                                                            onclick="event.stopPropagation(); deleteDocument({{ $doc->id }})"
                                                            class="opacity-0 group-hover:opacity-100 text-red-400 hover:text-red-600 p-1 transition-opacity"
                                                            title="Delete document">
                                                            <i class="fas fa-trash text-xs"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            @if ($documents->count() > 10)
                                <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-200">
                                    <button class="text-sm text-gray-500 hover:text-gray-700"
                                        onclick="loadPreviousDocuments()">
                                        <i class="fas fa-chevron-left mr-1"></i>Previous
                                    </button>
                                    <span class="text-xs text-gray-400">Page 1 of {{ ceil($documents->count() / 10) }}</span>
                                    <button class="text-sm text-gray-500 hover:text-gray-700" onclick="loadNextDocuments()">
                                        Next<i class="fas fa-chevron-right ml-1"></i>
                                    </button>
                                </div>
                            @endif
                        @else
                            @if (isset($isDemoMode) && $isDemoMode)
                                <!-- Demo document list -->
                                <div class="mb-4">
                                    <h3 class="text-sm font-medium text-gray-600 mb-2">Your Demo Document</h3>
                                    <div class="space-y-2">
                                        <div class="doc-item p-3 rounded-lg bg-blue-50 border border-blue-200 group">
                                            <div class="flex items-center justify-between">
                                                <div class="flex-1 min-w-0">
                                                    <div class="font-medium text-gray-800 truncate demo-title">
                                                        {{ $document->title }}</div>
                                                    <div class="text-xs text-gray-500 mt-1">Demo Mode - Changes saved locally
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="text-xs bg-orange-100 text-orange-800 px-2 py-1 rounded">Demo</span>
                                                    <span
                                                        class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">Current</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-center py-6 border-t border-gray-200">
                                    <div class="text-gray-400 mb-3">
                                        <i class="fas fa-lock text-2xl"></i>
                                    </div>
                                    <div class="text-gray-600 font-medium mb-2">Demo Limit: 1/1 Documents</div>
                                    <div class="text-sm text-gray-500 mb-4">Sign up to create unlimited documents and save your
                                        work permanently</div>
                                    <div class="flex gap-2">
                                        <a href="{{ route('register') }}"
                                            class="flex-1 bg-blue-500 text-white px-3 py-2 rounded-lg text-sm font-medium hover:bg-blue-600 transition-colors">
                                            Sign Up Free
                                        </a>
                                        <a href="{{ route('login') }}"
                                            class="flex-1 bg-white text-blue-500 border border-blue-300 px-3 py-2 rounded-lg text-sm font-medium hover:bg-blue-50 transition-colors">
                                            Login
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-8">
                                    <div class="text-gray-400 mb-4">
                                        <i class="fas fa-folder-open text-4xl"></i>
                                    </div>
                                    <div class="text-gray-600 font-medium mb-2">No Saved Documents</div>
                                    <div class="text-sm text-gray-500 mb-4">Sign up to save and manage your whiteboards</div>
                                    <a href="{{ route('register') }}"
                                        class="inline-block bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-600 transition-colors">
                                        Get Started
                                    </a>
                                </div>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        <!-- Settings Panel -->
        <div id="settingsPanel"
            class="fixed top-0 right-0 w-80 h-full bg-white border-l border-gray-200 transform translate-x-full transition-transform duration-300 z-[1002]"
            style="transform: translateX(100%);">
            <div class="h-full flex flex-col p-4">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">Settings</h2>
                    <button id="closeSettings" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="space-y-6">
                    <div class="relative">
                        <select id="canvasTheme"
                            class="w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none bg-white">
                            <option value="white">White Paper</option>
                            <option value="grid">Grid</option>
                            <option value="dots">Dots</option>
                        </select>
                        <label for="canvasTheme" class="absolute left-3 top-2 text-xs text-gray-500">Canvas
                            Background</label>
                        <div class="absolute right-3 top-4 pointer-events-none">
                            <i class="fas fa-chevron-down text-gray-400 text-sm"></i>
                        </div>
                    </div>

                    <div class="relative">
                        <input type="color" id="canvasColor" value="#ffffff"
                            class="w-full h-12 border border-gray-300 rounded-lg cursor-pointer">
                        <label for="canvasColor" class="absolute left-3 -top-2 bg-white px-1 text-xs text-gray-500">Canvas
                            Color</label>
                    </div>

                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" id="autoSave" checked class="rounded">
                            <span class="ml-2 text-sm text-gray-700">Auto-save changes</span>
                        </label>
                    </div>

                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" id="showGrid" class="rounded">
                            <span class="ml-2 text-sm text-gray-700">Show grid</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
        @include('components.profile-modal')

        <!-- Invite Collaborator Modal -->
        <div id="inviteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg p-8 w-96 shadow-lg">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 mx-auto mb-4">
                        <svg viewBox="0 0 64 64" class="w-full h-full">
                            <path d="M8 4h40l8 8v44a4 4 0 01-4 4H12a4 4 0 01-4-4V8a4 4 0 014-4z" fill="#6366f1"/>
                            <path d="M48 4l8 8h-8V4z" fill="#4f46e5"/>
                            <text x="32" y="40" text-anchor="middle" fill="white" font-family="Arial, sans-serif" font-size="24" font-weight="bold">P</text>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900">Invite Collaborator</h3>
                    <p class="text-gray-600 mt-2">Share this document with a team member.</p>
                </div>
                <form id="inviteForm">
                    <div class="mb-4">
                        <input type="email" id="inviteEmail" name="email" placeholder="Email address" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <select id="invitePermission" name="permission" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="view">View Only</option>
                            <option value="edit" selected>Can Edit</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" id="cancelInvite" class="px-4 py-2 text-gray-600 hover:text-gray-800">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Send Invite</button>
                    </div>
                </form>

                <div class="mt-6">
                    <h3 class="text-sm font-medium text-gray-700 mb-2">Share Link</h3>
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 mb-4">
                        <div class="flex items-center gap-2 mb-2">
                            <input type="checkbox" id="publicAccess" class="rounded">
                            <span class="text-sm text-gray-700">Anyone with link can view</span>
                        </div>
                        <div class="flex gap-2">
                            <input type="text" id="shareLink" readonly
                                class="flex-1 text-xs bg-white border border-gray-300 rounded px-2 py-1"
                                value="{{ url('/d/' . $document->slug) }}">
                            <button id="copyLink"
                                class="px-3 py-1 bg-blue-500 text-white text-xs rounded hover:bg-blue-600">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    <h3 class="text-sm font-medium text-gray-700 mb-2">Current Collaborators</h3>
                    <div id="collaboratorsList" class="space-y-2 max-h-40 overflow-y-auto">
                        <!-- Collaborators will be loaded here -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline Preview Modal -->
        <div id="timelineModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-5xl h-[90vh] flex flex-col">
                <div class="flex items-center justify-between p-6 border-b border-gray-200">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-route text-blue-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Document Timeline</h2>
                            <p class="text-sm text-gray-500">Visual flow of your document blocks</p>
                        </div>
                    </div>
                    <button id="closeTimeline" class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="flex-1 overflow-hidden">
                    <div id="timelineContent" class="h-full overflow-y-auto p-6">
                        <!-- Timeline items will be loaded here -->
                    </div>
                </div>
            </div>
        </div>

    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/blocks.css') }}">
        <style>
            /* Connector Tool Styles */
            @keyframes pulse {
                0% {
                    transform: translateY(-50%) scale(1);
                    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
                }
                50% {
                    transform: translateY(-50%) scale(1.1);
                    box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
                }
                100% {
                    transform: translateY(-50%) scale(1);
                    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
                }
            }

            @keyframes pulseX {
                0% {
                    transform: translateX(-50%) scale(1);
                    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
                }
                50% {
                    transform: translateX(-50%) scale(1.1);
                    box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
                }
                100% {
                    transform: translateX(-50%) scale(1);
                    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
                }
            }

            .connector-point {
                transition: all 0.2s ease;
                will-change: transform, opacity;
                z-index: 1000;
            }

            .connector-point:hover {
                background: #4f46e5 !important;
                box-shadow: 0 4px 12px rgba(0,0,0,0.4) !important;
                transform: scale(1.2) !important;
            }

            .connector-point.connector-top:hover,
            .connector-point.connector-bottom:hover {
                transform: translateX(-50%) scale(1.2) !important;
            }

            .connector-point.connector-left:hover,
            .connector-point.connector-right:hover {
                transform: translateY(-50%) scale(1.2) !important;
            }

            /* Connection lines */
            .connector-line {
                pointer-events: auto;
                cursor: pointer;
            }

            .connector-line:hover {
                filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
            }

            /* Tool button active state for connector */
            .tool-button[data-tool="connector"].active {
                background: linear-gradient(135deg, #6366f1, #4f46e5) !important;
                color: white !important;
                box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4) !important;
                transform: translateY(-1px) !important;
            }

            .tool-button[data-tool="connector"].active i {
                animation: pulse 2s infinite;
            }

            /* Connection creation feedback */
            .connection-preview {
                stroke: #6366f1;
                stroke-width: 3;
                stroke-dasharray: 8,4;
                animation: dash 1s linear infinite;
                pointer-events: none;
                opacity: 0.8;
            }

            @keyframes dash {
                to {
                    stroke-dashoffset: -12;
                }
            }
            
            /* Block highlighting during connection */
            .block-floating.connecting-source {
                box-shadow: 0 0 20px #6366f1 !important;
                border: 2px solid #6366f1 !important;
            }
            
            .block-floating.connecting-target:hover {
                box-shadow: 0 0 15px #4f46e5 !important;
                border: 2px solid #4f46e5 !important;
            }
        </style>
    @endpush

    @push('scripts')
        <!-- External Libraries -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.5.3/jspdf.min.js"></script>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/css/intlTelInput.css">
        <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/intlTelInput.min.js"></script>

        <!-- Media Handler -->
        <script src="{{ asset('js/media-handler.js') }}"></script>
        
        <!-- Error Handler (load first) -->
        <script src="{{ asset('js/error-handler.js') }}"></script>
        
        <!-- Livewire Manager -->
        <script src="{{ asset('js/livewire-manager.js') }}"></script>
        
        <!-- Document Title Handler -->
        <script src="{{ asset('js/document-title-handler.js') }}"></script>
        
        <!-- Slug Change Handler -->
        <script src="{{ asset('js/slug-change-handler.js') }}"></script>
        
        <!-- Modular JS Files -->
        <script src="{{ asset('js/utils/constants.js') }}"></script>
        <script src="{{ asset('js/utils/helpers.js') }}"></script>
        <script src="{{ asset('js/utils/events.js') }}"></script>
        <script src="{{ asset('js/utils/websocket.js') }}"></script>
        <script src="{{ asset('js/utils/search.js') }}"></script>
        <script src="{{ asset('js/utils/filePreview.js') }}"></script>
        <script src="{{ asset('js/components/canvas.js') }}"></script>
        <script src="{{ asset('js/components/blocks.js') }}"></script>
        <!-- WebSocket Collaboration Scripts -->
        @livewire('whiteboard-collaboration', ['documentId' => $document->id])
    
    <script>
        // Simple Livewire collaboration with activity tracking
        window.broadcastDocumentUpdate = function(action = 'updated document', lastBlockId = null) {
            if (window.app && window.app.currentDocument && window.updateLivewireDocument) {
                window.updateLivewireDocument(window.app.currentDocument, lastBlockId);
            }
        };
    </script>
        
        <!-- Fallback Collaboration Scripts -->
        <script src="{{ asset('js/collaboration.js') }}"></script>
        <script src="{{ asset('js/app.js') }}"></script>
        <script src="{{ asset('js/collaboration-test.js') }}"></script>

        <script>
            // Define toggleDocuments immediately
            window.toggleDocuments = function() {
                const panel = document.getElementById('documentsPanel');
                panel.classList.toggle('-translate-x-full');
            };

            // Define toggleSettings immediately
            window.toggleSettings = function() {
                const settingsPanel = document.getElementById('settingsPanel');
                if (settingsPanel) {
                    if (settingsPanel.classList.contains('translate-x-full')) {
                        settingsPanel.classList.remove('translate-x-full');
                        settingsPanel.style.transform = 'translateX(0)';
                    } else {
                        settingsPanel.classList.add('translate-x-full');
                        settingsPanel.style.transform = 'translateX(100%)';
                    }
                }
            };

            // Global application state
            window.documentData = @json($document->data);
            window.documentId = {{ $document->id === 'demo' ? '"demo"' : $document->id }};
            window.userId = {{ auth()->id() ?? 'null' }};
            window.canEdit = @json($canEdit);
            window.canComment = @json(isset($canComment) ? $canComment : true);
            window.canInvite = @json(isset($canInvite) ? $canInvite : true);
            window.documentSlug = '{{ $document->slug }}';
            window.userName = '{{ auth()->user()->name ?? 'Demo User' }}';
            window.isDemoMode = @json(isset($isDemoMode) && $isDemoMode);

            // Load demo title from localStorage if available
            if (window.isDemoMode) {
                const savedTitle = localStorage.getItem('demo_document_title');
                if (savedTitle) {
                    document.getElementById('documentTitle').value = savedTitle;
                    document.title = savedTitle + ' - Projex';
                    // Update sidebar title
                    setTimeout(() => {
                        const sidebarTitle = document.querySelector('.demo-title');
                        if (sidebarTitle) sidebarTitle.textContent = savedTitle;
                    }, 100);
                }
            }

            // Document management functions
            function createNewDocument() {
                if (window.isDemoMode) {
                    showDocumentLimitAlert();
                    return;
                }
                if (window.canEdit) {
                    window.location.href = '/documents/create';
                }
            }

            function showDemoAlert(message) {
                const alert = document.createElement('div');
                alert.className =
                    'fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-orange-500 text-white px-6 py-4 rounded-lg shadow-xl z-[9999] max-w-md text-center';
                alert.innerHTML = `
                    <div class="flex items-center gap-3">
                        <i class="fas fa-exclamation-triangle text-xl"></i>
                        <div>
                            <div class="font-semibold mb-1">Demo Limitation</div>
                            <div class="text-sm">${message}</div>
                            <div class="mt-3 flex gap-2 justify-center">
                                <a href="/register" class="bg-white text-orange-500 px-3 py-1 rounded text-sm font-medium hover:bg-gray-100">Sign Up Free</a>
                                <button onclick="this.closest('.fixed').remove()" class="bg-orange-600 text-white px-3 py-1 rounded text-sm hover:bg-orange-700">Continue Demo</button>
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(alert);

                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 8000);
            }

            function showDocumentLimitAlert() {
                showDemoAlert(
                    'Demo users can create only 1 document. You are currently viewing your demo document. Sign up to create unlimited documents and save your work permanently!'
                    );
            }

            function deleteDocument(documentId) {
                if (window.isDemoMode) {
                    showDemoAlert(
                        'Demo documents cannot be deleted. This is your only demo document! Sign up to create and manage multiple documents.'
                        );
                    return;
                }
                if (window.app) {
                    window.app.showConfirmModal(
                        'Delete Document',
                        'Are you sure you want to delete this document? This cannot be undone.',
                        () => {
                            fetch(`/documents/${documentId}`, {
                                    method: 'DELETE',
                                    headers: {
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                            'content')
                                    }
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        showStatus(data.message || 'Document deleted successfully', 'success');

                                        // Remove document from sidebar if not current document
                                        if (documentId != window.documentId) {
                                            const docElement = document.querySelector(`[onclick*="${documentId}"]`);
                                            if (docElement) {
                                                docElement.style.transition = 'all 0.3s ease';
                                                docElement.style.opacity = '0';
                                                docElement.style.transform = 'scale(0.95)';
                                                setTimeout(() => docElement.remove(), 300);
                                            }
                                        } else {
                                            // If deleting current document, redirect to documents page
                                            setTimeout(() => {
                                                window.location.href = data.redirect || '/documents';
                                            }, 1000);
                                        }
                                    } else {
                                        showStatus(data.error || 'Failed to delete document', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Delete error:', error);
                                    showStatus('Failed to delete document', 'error');
                                });
                        }
                    );
                }
            }

            function loadPreviousDocuments() {
                // TODO: Implement pagination
                showStatus('Previous documents loading...', 'info');
            }

            function loadNextDocuments() {
                // TODO: Implement pagination
                showStatus('Next documents loading...', 'info');
            }

            // Panel management functions are defined above

            function toggleSettings() {
                const panel = document.getElementById('settingsPanel');
                if (panel.classList.contains('translate-x-full')) {
                    panel.classList.remove('translate-x-full');
                } else {
                    panel.classList.add('translate-x-full');
                }
            }

            // Event listeners for UI controls
            document.addEventListener('DOMContentLoaded', function() {
                // Initialize UI state with delay to ensure canvas is ready
                setTimeout(() => {
                    if (window.app?.canvas) {
                        window.app.canvas.zoom = 0.5;
                        window.app.canvas.updateTransform();
                        window.app.canvas.updateZoomDisplay();
                    }
                }, 200);

                // Documents panel
                document.getElementById('closeDocuments')?.addEventListener('click', window.toggleDocuments);

                // Settings panel toggle
                document.getElementById('openSettings')?.addEventListener('click', () => {
                    const settingsPanel = document.getElementById('settingsPanel');
                    const userMenu = document.getElementById('userMenu');
                    if (settingsPanel) {
                        settingsPanel.classList.remove('translate-x-full');
                        settingsPanel.style.transform = 'translateX(0)';
                    }
                    if (userMenu) {
                        userMenu.classList.add('hidden');
                    }
                });



                // Profile modal
                document.getElementById('openProfile')?.addEventListener('click', () => {
                    document.getElementById('profileModal').classList.remove('hidden');
                    document.getElementById('userMenu').classList.add('hidden');
                });

                document.getElementById('closeProfile')?.addEventListener('click', () => {
                    document.getElementById('profileModal').classList.add('hidden');
                });

                document.getElementById('cancelProfile')?.addEventListener('click', () => {
                    document.getElementById('profileModal').classList.add('hidden');
                });

                // Invite collaborator modal
                document.getElementById('inviteCollaborator')?.addEventListener('click', () => {
                    if (window.isDemoMode) {
                        showDemoAlert(
                            'Collaboration features are not available in demo mode. Sign up to invite team members and work together!'
                            );
                        document.getElementById('userMenu').classList.add('hidden');
                        return;
                    }
                    document.getElementById('inviteModal').classList.remove('hidden');
                    document.getElementById('userMenu').classList.add('hidden');
                    loadCollaborators();
                });

                // Copy link functionality
                document.getElementById('copyLink')?.addEventListener('click', () => {
                    const linkInput = document.getElementById('shareLink');
                    linkInput.select();
                    navigator.clipboard.writeText(linkInput.value).then(() => {
                        showStatus('Link copied to clipboard', 'success');
                    });
                });

                // Public access toggle
                document.getElementById('publicAccess')?.addEventListener('change', (e) => {
                    const isPublic = e.target.checked;
                    fetch(`/documents/${window.documentId}/public`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                    .getAttribute('content')
                            },
                            body: JSON.stringify({
                                public: isPublic
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showStatus(isPublic ? 'Document is now public' : 'Document is now private',
                                    'success');
                            }
                        })
                        .catch(() => {
                            e.target.checked = !isPublic;
                            showStatus('Failed to update access', 'error');
                        });
                });

                document.getElementById('closeInvite')?.addEventListener('click', () => {
                    document.getElementById('inviteModal').classList.add('hidden');
                });

                document.getElementById('cancelInvite')?.addEventListener('click', () => {
                    document.getElementById('inviteModal').classList.add('hidden');
                });

                // Timeline preview modal
                document.getElementById('showTimeline')?.addEventListener('click', () => {
                    if (window.isDemoMode) {
                        showDemoAlert(
                            'Timeline and activity tracking features are not available in demo mode. Sign up to track all document activities and collaborate with your team!'
                            );
                        document.getElementById('userMenu').classList.add('hidden');
                        return;
                    }
                    document.getElementById('timelineModal').classList.remove('hidden');
                    document.getElementById('userMenu').classList.add('hidden');
                    loadTimeline();
                });

                document.getElementById('closeTimeline')?.addEventListener('click', () => {
                    document.getElementById('timelineModal').classList.add('hidden');
                });

                // User menu toggle
                document.getElementById('userMenuButton')?.addEventListener('click', () => {
                    document.getElementById('userMenu').classList.toggle('hidden');
                });

                // Document title editing is now handled by DocumentTitleHandler

                // Settings panel close
                document.getElementById('closeSettings')?.addEventListener('click', () => {
                    const settingsPanel = document.getElementById('settingsPanel');
                    if (settingsPanel) {
                        settingsPanel.classList.add('translate-x-full');
                        settingsPanel.style.transform = 'translateX(100%)';
                    }
                });

                // Zoom controls with immediate response
                const zoomInBtn = document.getElementById('zoomIn');
                const zoomOutBtn = document.getElementById('zoomOut');
                const fitBtn = document.getElementById('fitToContent');

                if (zoomInBtn) {
                    zoomInBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        if (window.app?.canvas) {
                            window.app.canvas.zoomIn();
                        }
                    });
                }

                if (zoomOutBtn) {
                    zoomOutBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        if (window.app?.canvas) {
                            window.app.canvas.zoomOut();
                        }
                    });
                }

                if (fitBtn) {
                    fitBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        if (window.app?.canvas) {
                            window.app.canvas.fitToContent();
                        }
                    });
                }

                // Canvas theme change
                document.getElementById('canvasTheme')?.addEventListener('change', (e) => {
                    if (window.app?.canvas) {
                        window.app.canvas.changeTheme(e.target.value);
                    }
                });

                // Canvas color change
                document.getElementById('canvasColor')?.addEventListener('change', (e) => {
                    const board = document.getElementById('canvasBoard');
                    if (board) {
                        board.style.backgroundColor = e.target.value;
                    }
                });

                // Show grid toggle
                document.getElementById('showGrid')?.addEventListener('change', (e) => {
                    if (window.app?.canvas) {
                        window.app.canvas.toggleGrid(e.target.checked);
                    }
                });

                // Auto-save toggle
                document.getElementById('autoSave')?.addEventListener('change', (e) => {
                    if (window.app) {
                        window.app.autoSaveEnabled = e.target.checked;
                        showStatus(e.target.checked ? 'Auto-save enabled' : 'Auto-save disabled');
                    }
                });

                // Share document
                document.getElementById('shareDocument')?.addEventListener('click', () => {
                    if (navigator.share) {
                        navigator.share({
                            title: '{{ $document->title }}',
                            url: window.location.href
                        });
                    } else {
                        navigator.clipboard.writeText(window.location.href).then(() => {
                            showStatus('Link copied to clipboard', 'success');
                        });
                    }
                });

                // Hide modals when clicking outside
                document.addEventListener('click', (e) => {
                    if (e.target.id === 'profileModal') {
                        document.getElementById('profileModal').classList.add('hidden');
                    }
                    if (e.target.id === 'inviteModal') {
                        document.getElementById('inviteModal').classList.add('hidden');
                    }
                    if (e.target.id === 'timelineModal') {
                        document.getElementById('timelineModal').classList.add('hidden');
                    }
                    if (!e.target.closest('#userMenuButton') && !e.target.closest('#userMenu')) {
                        document.getElementById('userMenu').classList.add('hidden');
                    }
                });
            });

            // Additional event handlers for legacy compatibility
            function showStatus(message, type = 'info') {
                if (window.app) {
                    window.app.showStatus(message, type);
                }
            }

            // Real collaboration status based on actual collaborators
            function initCollaboration() {
                if (window.isDemoMode) {
                    // Show demo-specific status occasionally
                    setInterval(() => {
                        if (Math.random() < 0.05) {
                            showStatus('Demo Mode - Sign up to collaborate with others!', 'info');
                        }
                    }, 30000);
                    return;
                }
                
                // Load actual collaborators and show real activity
                loadCollaborators();
                
                // Check for real collaboration activity every 10 seconds
                setInterval(() => {
                    checkCollaborationActivity();
                }, 10000);
            }
            
            function checkCollaborationActivity() {
                // Only show activity if there are actual collaborators
                fetch(`/documents/${window.documentId}/collaborators`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.collaborators && data.collaborators.length > 0) {
                            // Show real collaboration status based on actual users
                            const activeCollabs = data.collaborators.filter(c => c.last_seen_at && 
                                new Date(c.last_seen_at) > new Date(Date.now() - 300000)); // 5 minutes
                            
                            if (activeCollabs.length > 0) {
                                const randomCollab = activeCollabs[Math.floor(Math.random() * activeCollabs.length)];
                                showStatus(`${randomCollab.name} is collaborating`, 'info');
                            }
                        }
                    })
                    .catch(() => {});
            }

            // Start collaboration when app loads
            document.addEventListener('DOMContentLoaded', initCollaboration);

            // Legacy function compatibility
            function selectAllBlocks() {
                if (window.app) {
                    window.app.selectAllBlocks();
                }
            }

            function deleteSelectedBlocks() {
                if (window.app) {
                    window.app.deleteSelectedBlocks();
                }
            }

            // Comments functionality
            function loadComments() {
                $.get(`/documents/${documentId}/comments`)
                    .done(function(comments) {
                        renderComments(comments);
                    })
                    .fail(function() {
                        showStatus('Failed to load comments', 'error');
                    });
            }

            function renderComments(comments) {
                const container = $('#commentsList');
                container.empty();

                if (comments.length === 0) {
                    container.html('<p class="text-gray-500 text-sm">No comments yet</p>');
                    return;
                }

                comments.forEach(comment => {
                    const commentHtml = `
            <div class="comment p-3 bg-gray-50 rounded-lg" data-id="${comment.id}">
                <div class="flex items-start justify-between mb-2">
                    <div class="font-medium text-sm">${comment.user.name}</div>
                    <div class="text-xs text-gray-500">${new Date(comment.created_at).toLocaleDateString()}</div>
                </div>
                <div class="text-sm text-gray-700">${comment.content}</div>
            </div>
        `;
                    container.append(commentHtml);
                });
            }

            $('#addCommentForm').on('submit', function(e) {
                e.preventDefault();
                const content = $('#commentContent').val().trim();

                if (!content) return;

                $.post('/comments', {
                        document_id: documentId,
                        content: content,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    })
                    .done(function() {
                        $('#commentContent').val('');
                        loadComments();
                        showStatus('Comment added', 'success');
                    })
                    .fail(function() {
                        showStatus('Failed to add comment', 'error');
                    });
            });

            // File upload functionality
            function loadFiles() {
                $.get(`/documents/${documentId}/files`)
                    .done(function(files) {
                        renderFiles(files);
                    })
                    .fail(function() {
                        showStatus('Failed to load files', 'error');
                    });
            }

            function renderFiles(files) {
                const container = $('#filesList');
                container.empty();

                if (files.length === 0) {
                    container.html('<p class="text-gray-500 text-sm">No files uploaded</p>');
                    return;
                }

                files.forEach(file => {
                    const fileHtml = `
            <div class="file-item p-3 bg-gray-50 rounded-lg" data-id="${file.id}">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-${getFileIcon(file.file_type)} text-gray-600"></i>
                        <div>
                            <div class="text-sm font-medium">${file.original_name}</div>
                            <div class="text-xs text-gray-500">${formatFileSize(file.file_size)} • ${file.uploaded_at}</div>
                        </div>
                    </div>
                    <div class="flex gap-1">
                        <a href="${file.url}" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
            </div>
        `;
                    container.append(fileHtml);
                });
            }

            function getFileIcon(fileType) {
                switch (fileType) {
                    case 'image':
                        return 'image';
                    case 'video':
                        return 'video';
                    case 'pdf':
                        return 'file-pdf';
                    default:
                        return 'file';
                }
            }

            function formatFileSize(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }

            // File upload handlers
            $('#imageUpload').on('change', function() {
                uploadFile(this.files[0], 'image', '/upload/image');
            });

            $('#videoUpload').on('change', function() {
                uploadFile(this.files[0], 'video', '/upload/video');
            });

            $('#pdfUpload').on('change', function() {
                uploadFile(this.files[0], 'pdf', '/upload/pdf');
            });

            function uploadFile(file, type, endpoint) {
                if (!file) return;

                const maxSizes = {
                    image: 3 * 1024 * 1024, // 3MB
                    video: 100 * 1024 * 1024, // 100MB
                    pdf: 100 * 1024 * 1024 // 100MB
                };

                if (file.size > maxSizes[type]) {
                    showStatus(`File too large. Maximum size for ${type} is ${maxSizes[type] / (1024 * 1024)}MB`, 'error');
                    return;
                }

                const formData = new FormData();
                formData.append(type, file);
                formData.append('document_id', documentId);
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

                showStatus('Uploading file...', 'info');

                $.ajax({
                    url: endpoint,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        showStatus('File uploaded successfully', 'success');
                        loadFiles();
                        $(`#${type}Upload`).val('');
                    },
                    error: function() {
                        showStatus('Failed to upload file', 'error');
                    }
                });
            }

            // Profile form submission is now handled by the global profile modal component

            // Invite form submission
            document.getElementById('inviteForm')?.addEventListener('submit', (e) => {
                e.preventDefault();

                if (window.isDemoMode || !window.canInvite) {
                    showDemoAlert('Sign up to invite collaborators and share your work!');
                    document.getElementById('inviteModal').classList.add('hidden');
                    return;
                }

                const email = document.getElementById('inviteEmail').value;
                const permission = document.getElementById('invitePermission').value;
                const submitBtn = e.target.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;
                
                submitBtn.disabled = true;
                submitBtn.textContent = 'Sending...';

                fetch(`/documents/${window.documentId}/invite`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ email, permission })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showStatus(`Invitation sent to ${email}`, 'success');
                            document.getElementById('inviteEmail').value = '';
                            document.getElementById('inviteModal').classList.add('hidden');
                            loadCollaborators();
                        } else {
                            showStatus(data.error || 'Failed to send invitation', 'error');
                        }
                    })
                    .catch(error => {
                        showStatus('Failed to send invitation', 'error');
                    })
                    .finally(() => {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    });
            });

            // Load collaborators
            function loadCollaborators() {
                fetch(`/documents/${window.documentId}/collaborators`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Failed to load collaborators');
                        }
                        return response.json();
                    })
                    .then(data => {
                        const container = document.getElementById('collaboratorsList');
                        if (!container) return;

                        container.innerHTML = '';

                        // Add owner
                        if (data.owner) {
                            const ownerHtml = `
                    <div class="flex items-center justify-between p-2 bg-blue-50 rounded">
                        <div>
                            <div class="font-medium text-sm">${data.owner.name}</div>
                            <div class="text-xs text-gray-500">${data.owner.email}</div>
                        </div>
                        <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">Owner</span>
                    </div>
                `;
                            container.insertAdjacentHTML('beforeend', ownerHtml);
                        }

                        // Add collaborators
                        if (data.collaborators && data.collaborators.length > 0) {
                            data.collaborators.forEach(collaborator => {
                                const collabHtml = `
                        <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                            <div>
                                <div class="font-medium text-sm">${collaborator.name}</div>
                                <div class="text-xs text-gray-500">${collaborator.email}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs bg-gray-100 text-gray-800 px-2 py-1 rounded capitalize">${collaborator.permission}</span>
                                ${collaborator.can_remove ? `<button onclick="removeCollaborator(${collaborator.id})" class="text-red-500 hover:text-red-700 text-xs"><i class="fas fa-times"></i></button>` : ''}
                            </div>
                        </div>
                    `;
                                container.insertAdjacentHTML('beforeend', collabHtml);
                            });
                        } else {
                            container.innerHTML =
                                '<div class="text-sm text-gray-500 text-center py-4">No collaborators yet</div>';
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load collaborators:', error);
                    });

                // Load document public status
                fetch(`/documents/${window.documentId}/data`)
                    .then(response => response.json())
                    .then(data => {
                        const publicCheckbox = document.getElementById('publicAccess');
                        if (publicCheckbox && data.meta) {
                            publicCheckbox.checked = data.meta.is_public || false;
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load document status:', error);
                    });
            }

            // Remove collaborator
            function removeCollaborator(collaboratorId) {
                if (window.app) {
                    window.app.showConfirmModal(
                        'Remove Collaborator',
                        'Are you sure you want to remove this collaborator?',
                        () => removeCollaboratorConfirmed(collaboratorId)
                    );
                }
            }

            function removeCollaboratorConfirmed(collaboratorId) {
                fetch(`/documents/${window.documentId}/collaborators/${collaboratorId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showStatus('Collaborator removed', 'success');
                            loadCollaborators();
                        } else {
                            showStatus('Failed to remove collaborator', 'error');
                        }
                    })
                    .catch(error => {
                        showStatus('Failed to remove collaborator', 'error');
                    });
            }

            // Load timeline preview
            function loadTimeline(page = 1) {
                const documentId = window.documentId === 'demo' ? 'demo' : window.documentId;

                if (documentId === 'demo') {
                    const container = document.getElementById('timelineContent');
                    if (container) {
                        container.innerHTML = `
                            <div class="text-center text-gray-500 py-8">
                                <i class="fas fa-clock text-4xl mb-4"></i>
                                <div class="font-medium mb-2">Demo Timeline</div>
                                <div class="text-sm">Sign up to track document activities and view timeline</div>
                            </div>
                        `;
                    }
                    return;
                }

                fetch(`/documents/${documentId}/timeline?page=${page}`)
                    .then(response => response.json())
                    .then(result => {
                        const container = document.getElementById('timelineContent');
                        if (!container) return;

                        if (result.data.length === 0) {
                            container.innerHTML = `
                                <div class="text-center py-12">
                                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <i class="fas fa-route text-gray-400 text-2xl"></i>
                                    </div>
                                    <h3 class="text-lg font-medium text-gray-900 mb-2">No Timeline Available</h3>
                                    <p class="text-gray-500">This document doesn't have any blocks yet. Add some content to see the timeline.</p>
                                </div>
                            `;
                            return;
                        }

                        const timelineHtml = result.data.map((item, index) => {
                            const typeIcons = {
                                'heading': 'fas fa-heading',
                                'text': 'fas fa-font',
                                'paragraph': 'fas fa-paragraph',
                                'image': 'fas fa-image',
                                'video': 'fas fa-video',
                                'audio': 'fas fa-music',
                                'table': 'fas fa-table',
                                'list': 'fas fa-list',
                                'link': 'fas fa-link',
                                'code': 'fas fa-code'
                            };
                            const typeColors = {
                                'heading': 'bg-purple-100 text-purple-600',
                                'text': 'bg-blue-100 text-blue-600',
                                'paragraph': 'bg-green-100 text-green-600',
                                'image': 'bg-pink-100 text-pink-600',
                                'video': 'bg-red-100 text-red-600',
                                'audio': 'bg-yellow-100 text-yellow-600',
                                'table': 'bg-indigo-100 text-indigo-600',
                                'list': 'bg-orange-100 text-orange-600',
                                'link': 'bg-cyan-100 text-cyan-600',
                                'code': 'bg-gray-100 text-gray-600'
                            };
                            return `
                <div class="relative">
                    ${index < result.data.length - 1 ? '<div class="absolute left-6 top-16 w-0.5 h-8 bg-gray-200"></div>' : ''}
                    <div class="flex items-start gap-4 p-4 bg-white border border-gray-200 rounded-xl hover:shadow-md transition-all duration-200 hover:border-blue-300">
                        <div class="flex-shrink-0 w-12 h-12 ${typeColors[item.type] || 'bg-gray-100 text-gray-600'} rounded-xl flex items-center justify-center">
                            <i class="${typeIcons[item.type] || 'fas fa-cube'}"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 capitalize">${item.type}</span>
                                <span class="text-xs text-gray-400">Position: ${item.x}, ${item.y}</span>
                            </div>
                            <h3 class="font-medium text-gray-900 mb-1 truncate">${item.title}</h3>
                            <div class="text-sm text-gray-600 bg-gray-50 px-3 py-2 rounded-lg font-mono">${item.thumbnail}</div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <button onclick="viewBlock('${item.id}')" class="px-3 py-1.5 text-xs bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors flex items-center gap-1">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button onclick="editBlock('${item.id}')" class="px-3 py-1.5 text-xs bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors flex items-center gap-1">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </div>
                    </div>
                </div>
            `;
                        }).join('');

                        const paginationHtml = result.last_page > 1 ? `
                            <div class="flex justify-between items-center mt-6 pt-6 border-t border-gray-200">
                                <button onclick="loadTimeline(${result.current_page - 1})" 
                                        ${result.current_page === 1 ? 'disabled' : ''} 
                                        class="flex items-center gap-2 px-4 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </button>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm text-gray-500">Page</span>
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-lg font-medium">${result.current_page}</span>
                                    <span class="text-sm text-gray-500">of ${result.last_page}</span>
                                </div>
                                <button onclick="loadTimeline(${result.current_page + 1})" 
                                        ${result.current_page === result.last_page ? 'disabled' : ''} 
                                        class="flex items-center gap-2 px-4 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                                    Next <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        ` : '';

                        container.innerHTML = timelineHtml + paginationHtml;
                    })
                    .catch(error => {
                        console.error('Failed to load timeline:', error);
                        document.getElementById('timelineContent').innerHTML =
                            '<div class="text-center text-red-500 py-8">Failed to load timeline</div>';
                    });
            }

            // View block in view mode
            function viewBlock(blockId) {
                document.getElementById('timelineModal').classList.add('hidden');
                switchMode('view');
                focusBlock(blockId);
            }

            // Edit block in design mode
            function editBlock(blockId) {
                document.getElementById('timelineModal').classList.add('hidden');
                switchMode('design');
                focusBlock(blockId);
            }

            // Switch between modes
            function switchMode(mode) {
                document.querySelectorAll('.mode-button').forEach(btn => btn.classList.remove('active'));
                document.querySelector(`[data-mode="${mode}"]`).classList.add('active');

                document.getElementById('designTools').style.display = mode === 'design' ? 'flex' : 'none';
                document.getElementById('viewTools').style.display = mode === 'view' ? 'flex' : 'none';
                document.getElementById('commentTools').style.display = mode === 'comment' ? 'flex' : 'none';

                if (window.app) {
                    window.app.currentMode = mode;
                }
            }

            // Focus on a specific block
            function focusBlock(blockId) {
                if (window.app && window.app.currentDocument) {
                    const block = window.app.currentDocument.blocks.find(b => b.id === blockId);
                    if (block) {
                        window.app.selectedBlocks.clear();
                        window.app.selectedBlocks.add(blockId);

                        document.querySelectorAll('.block').forEach(el => el.classList.remove('selected'));
                        const blockElement = document.getElementById(blockId);
                        if (blockElement) {
                            blockElement.classList.add('selected');
                        }

                        if (window.app.canvas) {
                            const centerX = block.x + (block.width || 200) / 2;
                            const centerY = block.y + (block.height || 100) / 2;

                            const container = document.getElementById('canvasContainer');
                            const rect = container.getBoundingClientRect();

                            window.app.canvas.panX = rect.width / 2 - centerX * window.app.canvas.zoom;
                            window.app.canvas.panY = rect.height / 2 - centerY * window.app.canvas.zoom;
                            window.app.canvas.updateTransform();
                        }
                    }
                }
            }

            // Auto-save every 30 seconds
            setInterval(() => {
                if (window.canEdit && window.app && window.app.autoSaveEnabled &&
                    window.app.currentDocument && window.app.currentDocument.blocks &&
                    window.app.currentDocument.blocks.length > 0) {
                    window.app.saveDocument();
                }
            }, 30000);

            // Demo mode reminder every 2 minutes
            if (window.isDemoMode) {
                setInterval(() => {
                    if (window.app && window.app.currentDocument && window.app.currentDocument.blocks &&
                        window.app.currentDocument.blocks.length > 0) {
                        showStatus('Demo Mode: 1/1 documents used. Sign up for unlimited documents!', 'warning');
                    }
                }, 120000); // 2 minutes
            }

            // Transfer demo data after login/signup
            function transferDemoData() {
                const demoData = localStorage.getItem('demo_document');
                if (demoData && !window.isDemoMode) {
                    try {
                        const parsedData = JSON.parse(demoData);
                        if (parsedData.blocks && parsedData.blocks.length > 0) {
                            fetch('/demo/transfer', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                            'content')
                                    },
                                    body: JSON.stringify({
                                        data: parsedData
                                    })
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        localStorage.removeItem('demo_document');
                                        localStorage.removeItem('demo_document_timestamp');
                                        showStatus('Demo document saved to your account!', 'success');
                                        setTimeout(() => {
                                            window.location.href = data.document_url;
                                        }, 2000);
                                    }
                                })
                                .catch(error => {
                                    console.error('Failed to transfer demo data:', error);
                                });
                        }
                    } catch (error) {
                        console.error('Failed to parse demo data:', error);
                    }
                }
            }

            // Check for demo data transfer on page load
            if (!window.isDemoMode) {
                setTimeout(transferDemoData, 1000);
            }
        </script>
    @endpush
@endsection
