// Media Handler for Projex Whiteboard
class MediaHandler {
    constructor() {
        this.maxFileSize = 10 * 1024 * 1024; // 10MB
        this.supportedTypes = {
            image: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            audio: ['audio/wav', 'audio/mp3', 'audio/mpeg', 'audio/ogg'],
            video: ['video/mp4', 'video/webm', 'video/ogg']
        };
    }

    // Convert large base64 data to file URL
    async processMediaBlock(block) {
        if (!block.src || !block.src.startsWith('data:') || block.src.length < 100000) {
            return block; // Skip if not base64 or small enough
        }

        try {
            const response = await fetch('/media/upload-base64', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                body: JSON.stringify({
                    data: block.src,
                    type: block.type,
                    filename: block.fileName || 'media_file'
                })
            });

            const result = await response.json();
            
            if (result.success) {
                return {
                    ...block,
                    src: result.url,
                    fileName: result.filename,
                    fileSize: result.size,
                    mimeType: result.type
                };
            }
        } catch (error) {
            console.warn('Failed to convert base64 media:', error);
        }

        return block; // Return original if conversion fails
    }

    // Upload file directly
    async uploadFile(file, type) {
        if (file.size > this.maxFileSize) {
            throw new Error(`File size exceeds ${this.maxFileSize / 1024 / 1024}MB limit`);
        }

        if (!this.supportedTypes[type].includes(file.type)) {
            throw new Error(`Unsupported file type: ${file.type}`);
        }

        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', type);

        const response = await fetch('/media/upload', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            body: formData
        });

        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.error || 'Upload failed');
        }

        return result;
    }

    // Process document data before saving
    async processDocumentData(data) {
        if (!data.blocks) return data;

        const processedBlocks = [];
        
        for (const block of data.blocks) {
            if (['image', 'audio', 'video'].includes(block.type)) {
                processedBlocks.push(await this.processMediaBlock(block));
            } else {
                processedBlocks.push(block);
            }
        }

        return {
            ...data,
            blocks: processedBlocks
        };
    }
}

// Global instance
window.mediaHandler = new MediaHandler();