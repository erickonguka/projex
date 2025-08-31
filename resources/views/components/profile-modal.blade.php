<!-- Profile Modal -->
<style>
.iti {
    width: 100% !important;
}
.iti__flag-container {
    border-right: 1px solid #d1d5db;
}
.iti__selected-flag {
    padding: 0 8px;
}
</style>
<div id="profileModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 w-96 max-w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-semibold text-gray-900">Edit Profile</h2>
            <button id="closeProfile" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        
        <!-- Avatar Section -->
        <div class="text-center mb-6">
            <div class="relative inline-block">
                @if(auth()->user()->avatar)
                    <img id="currentAvatar" src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar" class="w-20 h-20 rounded-full object-cover mx-auto border-4 border-gray-200">
                @else
                    <div id="currentAvatar" class="w-20 h-20 bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-full flex items-center justify-center text-2xl font-semibold mx-auto border-4 border-gray-200">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                @endif
                <button type="button" id="changeAvatarBtn" class="absolute bottom-0 right-0 bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center hover:bg-blue-700 transition-colors">
                    <i class="fas fa-camera text-xs"></i>
                </button>
            </div>
            <p class="text-sm text-gray-500 mt-2">Click camera to change avatar</p>
        </div>

        <form id="profileForm" class="space-y-4">
            <input type="file" id="profileAvatar" accept="image/*" class="hidden">
            
            <div class="relative">
                <input type="text" id="profileName" value="{{ auth()->user()->name ?? '' }}"
                    class="peer w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-transparent" placeholder="Name" required>
                <label for="profileName" class="absolute left-3 top-2 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:top-2 peer-focus:text-xs peer-focus:text-blue-500">Full Name</label>
            </div>
            
            <div class="relative">
                <input type="email" id="profileEmail" value="{{ auth()->user()->email ?? '' }}"
                    class="peer w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-transparent" placeholder="Email" required>
                <label for="profileEmail" class="absolute left-3 top-2 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:top-2 peer-focus:text-xs peer-focus:text-blue-500">Email Address</label>
            </div>
            
            <div class="relative">
                <input type="tel" id="profilePhone" value="{{ auth()->user()->phone ?? '' }}"
                    class="w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Phone">
                <label for="profilePhone" class="absolute left-3 top-2 text-xs text-gray-500 bg-white px-1">Phone Number</label>
            </div>
            
            <div class="border-t pt-4">
                <h3 class="text-sm font-medium text-gray-900 mb-3">Change Password (Optional)</h3>
                <div class="space-y-3">
                    <div class="relative">
                        <input type="password" id="currentPassword"
                            class="peer w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-transparent" placeholder="Current Password">
                        <label for="currentPassword" class="absolute left-3 top-2 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:top-2 peer-focus:text-xs peer-focus:text-blue-500">Current Password</label>
                    </div>
                    <div class="relative">
                        <input type="password" id="newPassword"
                            class="peer w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-transparent" placeholder="New Password">
                        <label for="newPassword" class="absolute left-3 top-2 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:top-2 peer-focus:text-xs peer-focus:text-blue-500">New Password</label>
                    </div>
                    <div class="relative">
                        <input type="password" id="confirmPassword"
                            class="peer w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-transparent" placeholder="Confirm Password">
                        <label for="confirmPassword" class="absolute left-3 top-2 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:top-2 peer-focus:text-xs peer-focus:text-blue-500">Confirm New Password</label>
                    </div>
                </div>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors font-medium">
                    Save Changes
                </button>
                <button type="button" id="cancelProfile" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition-colors font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize intl-tel-input for phone field
    let iti;
    
    function initPhoneInput() {
        const phoneInput = document.getElementById('profilePhone');
        if (phoneInput && window.intlTelInput && !iti) {
            iti = window.intlTelInput(phoneInput, {
                initialCountry: 'auto',
                geoIpLookup: function(callback) {
                    fetch('https://ipapi.co/json/')
                        .then(res => res.json())
                        .then(data => callback(data.country_code))
                        .catch(() => callback('us'));
                },
                utilsScript: 'https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/utils.js'
            });
        }
    }
    
    // Initialize when modal opens
    document.getElementById('openProfile')?.addEventListener('click', () => {
        setTimeout(initPhoneInput, 100);
    });
    
    document.getElementById('openProfileFromActions')?.addEventListener('click', () => {
        setTimeout(initPhoneInput, 100);
    });
    
    // Avatar change functionality
    document.getElementById('changeAvatarBtn')?.addEventListener('click', () => {
        document.getElementById('profileAvatar').click();
    });
    
    document.getElementById('profileAvatar')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const currentAvatar = document.getElementById('currentAvatar');
                if (currentAvatar.tagName === 'IMG') {
                    currentAvatar.src = e.target.result;
                } else {
                    // Replace div with img
                    const img = document.createElement('img');
                    img.id = 'currentAvatar';
                    img.src = e.target.result;
                    img.className = 'w-20 h-20 rounded-full object-cover mx-auto border-4 border-gray-200';
                    img.alt = 'Avatar';
                    currentAvatar.parentNode.replaceChild(img, currentAvatar);
                }
            };
            reader.readAsDataURL(file);
        }
    });

    // Profile modal open/close
    document.getElementById('openProfile')?.addEventListener('click', () => {
        document.getElementById('profileModal').classList.remove('hidden');
        document.getElementById('userMenu')?.classList.add('hidden');
    });
    
    document.getElementById('openProfileFromActions')?.addEventListener('click', () => {
        document.getElementById('profileModal').classList.remove('hidden');
    });

    document.getElementById('closeProfile')?.addEventListener('click', () => {
        document.getElementById('profileModal').classList.add('hidden');
    });

    document.getElementById('cancelProfile')?.addEventListener('click', () => {
        document.getElementById('profileModal').classList.add('hidden');
    });

    // Form submission
    document.getElementById('profileForm')?.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const currentPassword = document.getElementById('currentPassword').value;
        
        // Password validation
        if (newPassword && newPassword !== confirmPassword) {
            alert('New passwords do not match');
            return;
        }
        
        if (newPassword && !currentPassword) {
            alert('Current password is required to change password');
            return;
        }
        
        const formData = new FormData();
        formData.append('name', document.getElementById('profileName').value);
        formData.append('email', document.getElementById('profileEmail').value);
        
        // Get full international phone number if intl-tel-input is available
        const phoneValue = iti && iti.getNumber ? iti.getNumber() : document.getElementById('profilePhone').value;
        formData.append('phone', phoneValue);
        
        if (currentPassword) {
            formData.append('current_password', currentPassword);
        }
        if (newPassword) {
            formData.append('password', newPassword);
            formData.append('password_confirmation', confirmPassword);
        }

        const avatarFile = document.getElementById('profileAvatar').files[0];
        if (avatarFile) {
            formData.append('avatar', avatarFile);
        }

        formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

        const submitBtn = document.querySelector('#profileForm button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Saving...';
        submitBtn.disabled = true;

        fetch('/profile/update', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showProfileSuccess();
                    setTimeout(() => {
                        document.getElementById('profileModal').classList.add('hidden');
                        location.reload();
                    }, 2000);
                } else {
                    alert(data.message || 'Failed to update profile');
                }
            })
            .catch(error => {
                console.error('Profile update error:', error);
                alert('Failed to update profile');
            })
            .finally(() => {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            });
    });
    
    function showProfileSuccess() {
        const modal = document.querySelector('#profileModal .bg-white');
        modal.innerHTML = `
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check text-green-600 text-2xl"></i>
                </div>
                <h2 class="text-xl font-semibold text-gray-900 mb-2">Profile Updated!</h2>
                <p class="text-gray-600">Your profile has been updated successfully.</p>
            </div>
        `;
    }
});

// Close modal when clicking outside
document.addEventListener('click', (e) => {
    if (e.target.id === 'profileModal') {
        document.getElementById('profileModal').classList.add('hidden');
    }
});
</script>