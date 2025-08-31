@props(['document'])

<!-- Invite Modal -->
<div id="inviteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center h-full p-4">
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
            <form id="inviteForm" action="/documents/{{ $document->id }}/invite" method="POST">
                @csrf
                <div class="mb-4">
                    <input type="email" name="email" placeholder="Email address" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="mb-4">
                    <select name="permission" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="view">View Only</option>
                        <option value="edit">Can Edit</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" id="cancelInvite" class="px-4 py-2 text-gray-600 hover:text-gray-800">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Send Invite</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Invite modal
    $('#inviteCollaborator').on('click', function() {
        $('#inviteModal').removeClass('hidden');
    });
    
    $('#cancelInvite').on('click', function() {
        $('#inviteModal').addClass('hidden');
        $('#inviteForm')[0].reset();
    });
    
    // Close modal on outside click
    $('#inviteModal').on('click', function(e) {
        if (e.target === this) {
            $(this).addClass('hidden');
            $('#inviteForm')[0].reset();
        }
    });
    
    // Handle form submission
    $('#inviteForm').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.text();
        
        // Disable submit button and show loading
        submitBtn.prop('disabled', true).text('Sending...');
        
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function(response) {
                if (response.success) {
                    showNotification(response.message || 'Invitation sent successfully!', 'success');
                    $('#inviteModal').addClass('hidden');
                    form[0].reset();
                    
                    // Refresh collaborators list if it exists
                    if (typeof refreshCollaborators === 'function') {
                        refreshCollaborators();
                    }
                } else {
                    showNotification(response.error || 'Failed to send invitation', 'error');
                }
            },
            error: function(xhr) {
                let errorMessage = 'Failed to send invitation';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMessage = xhr.responseJSON.error;
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                showNotification(errorMessage, 'error');
            },
            complete: function() {
                // Re-enable submit button
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });
});
</script>
@endpush