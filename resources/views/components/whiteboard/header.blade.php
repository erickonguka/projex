@props(['document', 'documents', 'collaboratedDocuments'])

<!-- Gradient Background -->
<div class="fixed inset-0 gradient-bg"></div>

<!-- Mode Switcher -->
<div class="fixed top-20px left-50% transform -translate-x-1/2 z-50">
    <div class="mode-switcher glass-morphism">
        <button class="mode-button active" data-mode="design">Design</button>
        <button class="mode-button" data-mode="view">View</button>
        <button class="mode-button" data-mode="comment">Comment</button>
    </div>
</div>

<!-- Document Title -->
<div class="fixed top-20px left-20px z-50">
    <div class="glass-morphism rounded-2xl px-6 py-3">
        <h1 class="text-lg font-semibold text-white">{{ $document->title }}</h1>
    </div>
</div>

<!-- Collaboration Avatars -->
<div class="collaboration-avatars fixed top-20px right-20px z-50">
    <div class="avatar">
        {{ substr(auth()->user()->name, 0, 1) }}
    </div>
    @foreach($document->collaborators as $collaborator)
    <div class="avatar" title="{{ $collaborator->name }}">
        {{ substr($collaborator->name, 0, 1) }}
    </div>
    @endforeach
    <button class="avatar" id="inviteCollaborator" title="Invite Collaborator">
        <i class="fas fa-plus"></i>
    </button>
</div>

<!-- User Menu -->
<div class="fixed top-80px right-20px z-50">
    <div class="glass-morphism rounded-xl px-4 py-2 flex items-center gap-3">
        <span class="text-white text-sm">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button type="submit" class="text-white hover:text-gray-200 transition-colors">
                <i class="fas fa-sign-out-alt"></i>
            </button>
        </form>
    </div>
</div>