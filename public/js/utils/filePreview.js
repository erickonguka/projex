// File Preview Manager
class FilePreviewManager {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
    }

    setupEventListeners() {
        document.addEventListener('change', (e) => {
            if (e.target.type === 'file' && e.target.id === 'profileAvatar') {
                this.previewAvatar(e.target);
            }
        });
    }

    previewAvatar(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            
            // Validate file type
            if (!file.type.startsWith('image/')) {
                this.showError('Please select an image file');
                return;
            }
            
            // Validate file size (2MB)
            if (file.size > 2 * 1024 * 1024) {
                this.showError('Image must be less than 2MB');
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                this.displayAvatarPreview(e.target.result);
            };
            reader.readAsDataURL(file);
        }
    }

    displayAvatarPreview(src) {
        let preview = document.getElementById('avatarPreview');
        if (!preview) {
            preview = document.createElement('div');
            preview.id = 'avatarPreview';
            preview.className = 'mt-2';
            document.getElementById('profileAvatar').parentNode.appendChild(preview);
        }
        
        preview.innerHTML = `
            <div class="flex items-center gap-3">
                <img src="${src}" alt="Avatar preview" class="w-16 h-16 rounded-full object-cover border-2 border-gray-200">
                <div class="text-sm text-gray-600">
                    <div class="font-medium">Preview</div>
                    <div>Ready to upload</div>
                </div>
            </div>
        `;
    }

    showError(message) {
        if (window.app) {
            window.app.showStatus(message, 'error');
        } else {
            alert(message);
        }
    }

    previewFile(file, container) {
        const fileType = file.type.split('/')[0];
        
        switch (fileType) {
            case 'image':
                this.previewImage(file, container);
                break;
            case 'video':
                this.previewVideo(file, container);
                break;
            default:
                this.previewGeneric(file, container);
        }
    }

    previewImage(file, container) {
        const reader = new FileReader();
        reader.onload = (e) => {
            container.innerHTML = `
                <div class="file-preview">
                    <img src="${e.target.result}" alt="${file.name}" class="max-w-full h-32 object-cover rounded">
                    <div class="text-xs text-gray-500 mt-1">${file.name}</div>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    }

    previewVideo(file, container) {
        const url = URL.createObjectURL(file);
        container.innerHTML = `
            <div class="file-preview">
                <video src="${url}" class="max-w-full h-32 rounded" controls></video>
                <div class="text-xs text-gray-500 mt-1">${file.name}</div>
            </div>
        `;
    }

    previewGeneric(file, container) {
        const icon = this.getFileIcon(file.type);
        container.innerHTML = `
            <div class="file-preview flex items-center gap-2 p-2 border rounded">
                <i class="${icon} text-2xl text-gray-400"></i>
                <div>
                    <div class="text-sm font-medium">${file.name}</div>
                    <div class="text-xs text-gray-500">${this.formatFileSize(file.size)}</div>
                </div>
            </div>
        `;
    }

    getFileIcon(mimeType) {
        if (mimeType.startsWith('image/')) return 'fas fa-image';
        if (mimeType.startsWith('video/')) return 'fas fa-video';
        if (mimeType.includes('pdf')) return 'fas fa-file-pdf';
        if (mimeType.includes('word')) return 'fas fa-file-word';
        return 'fas fa-file';
    }

    formatFileSize(bytes) {
        const units = ['B', 'KB', 'MB', 'GB'];
        let size = bytes;
        let unitIndex = 0;
        
        while (size >= 1024 && unitIndex < units.length - 1) {
            size /= 1024;
            unitIndex++;
        }
        
        return `${size.toFixed(1)} ${units[unitIndex]}`;
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.filePreviewManager = new FilePreviewManager();
});