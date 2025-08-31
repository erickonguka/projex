// Application Constants
const CONSTANTS = {
    CANVAS_WIDTH: 10000,
    CANVAS_HEIGHT: 6000,
    GRID_SIZE: 40,
    MIN_ZOOM: 0.1,
    MAX_ZOOM: 3,
    ZOOM_STEP: 1.2,
    DEFAULT_BLOCK_WIDTH: 320,
    DEFAULT_BLOCK_HEIGHT: 200,
    MIN_BLOCK_WIDTH: 200,
    MIN_BLOCK_HEIGHT: 60,
    
    COLORS: {
        PRIMARY: '#6366f1',
        SUCCESS: '#10b981',
        WARNING: '#f59e0b',
        ERROR: '#ef4444'
    },
    
    BLOCK_TYPES: {
        TEXT: 'text',
        PARAGRAPH: 'paragraph',
        TABLE: 'table',
        IMAGE: 'image',
        LINK: 'link',
        CODE: 'code',
        LIST: 'list',
        HEADING: 'heading',
        AUDIO: 'audio',
        VIDEO: 'video'
    },
    
    TOOLS: {
        SELECT: 'select',
        CONNECTOR: 'connector',
        PEN: 'pen',
        DRAW: 'draw'
    },
    
    MODES: {
        DESIGN: 'design',
        VIEW: 'view',
        COMMENT: 'comment'
    },
    
    EVENTS: {
        BLOCK_CREATED: 'block:created',
        BLOCK_UPDATED: 'block:updated',
        BLOCK_DELETED: 'block:deleted',
        BLOCK_SELECTED: 'block:selected',
        MODE_CHANGED: 'mode:changed',
        TOOL_CHANGED: 'tool:changed'
    }
};