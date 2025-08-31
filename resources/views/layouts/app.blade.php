<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Projex - Collaborative Whiteboard')</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --glass: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.15);
            --canvas-width: 999999px;
            --canvas-height: 999999px;
        }

        .canvas-board {
            position: absolute;
            background: white;
            will-change: transform;
        }
        
        #canvasContainer {
            background: #f8fafc;
            position: fixed;
            overflow: hidden;
            user-select: none;
        }
        
        #canvasBoard {
            position: absolute;
            background: white;
            width: 999999px;
            height: 999999px;
            transform-origin: 0 0;
            will-change: transform;
        }
        
        #canvasBlocks {
            position: absolute;
            inset: 0;
            pointer-events: auto;
            z-index: 10;
        }
        
        .canvas-board.theme-white {
            background: white;
        }
        
        .canvas-board.theme-grid {
            background: white;
            background-image: 
                linear-gradient(rgba(0,0,0,.1) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0,0,0,.1) 1px, transparent 1px);
            background-size: 20px 20px;
        }
        
        .canvas-board.theme-dots {
            background: white;
            background-image: radial-gradient(circle, #e5e7eb 1px, transparent 1px);
            background-size: 20px 20px;
        }
        
        .gradient-bg {
            background: var(--gradient);
        }
        
        .glass-morphism {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .block,
        .block-floating {
            position: absolute;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 16px;
            box-shadow: var(--shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: move;
            min-width: 100px;
            min-height: 50px;
        }

        .block:hover,
        .block-floating:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .block.selected,
        .block-floating.selected {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2);
        }

        .block-content {
            padding: 12px;
            width: 100%;
            height: 100%;
            border: none;
            outline: none;
            background: transparent;
            resize: none;
            font-family: inherit;
        }

        .resize-handle {
            position: absolute;
            width: 12px;
            height: 12px;
            background: var(--primary);
            border: 2px solid white;
            border-radius: 50%;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.2s;
        }

        .block:hover .resize-handle,
        .block.selected .resize-handle,
        .block-floating:hover .resize-handle,
        .block-floating.selected .resize-handle {
            opacity: 1;
        }
        
        .resize-handle.resize-e {
            top: 50%;
            right: -6px;
            transform: translateY(-50%);
            cursor: e-resize;
        }
        
        .resize-handle.resize-s {
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
            cursor: s-resize;
        }
        
        /* Connector points */
        .connector-point {
            position: absolute;
            width: 12px;
            height: 12px;
            background: #10b981;
            border: 2px solid white;
            border-radius: 50%;
            opacity: 0;
            transition: opacity 0.2s;
            cursor: crosshair;
        }
        
        .block-floating:hover .connector-point {
            opacity: 1;
        }
        
        .connector-top {
            top: -6px;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .connector-right {
            top: 50%;
            right: -6px;
            transform: translateY(-50%);
        }
        
        .connector-bottom {
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .connector-left {
            top: 50%;
            left: -6px;
            transform: translateY(-50%);
        }
        
        /* Connection lines */
        .connector-line {
            stroke: #10b981;
            stroke-width: 2;
            fill: none;
            marker-end: url(#arrowhead);
        }
        
        /* Group outlines */
        .group-outline {
            position: absolute;
            border: 2px dashed #10b981;
            border-radius: 8px;
            background: rgba(16, 185, 129, 0.05);
            pointer-events: none;
        }

        .resize-handle.se {
            bottom: -6px;
            right: -6px;
            cursor: se-resize;
        }

        .floating-toolbar {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 50px;
            padding: 8px 16px;
            box-shadow: var(--shadow);
            z-index: 1000;
            display: flex;
            gap: 12px;
        }

        .tool-button {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: none;
            background: rgba(255, 255, 255, 0.9);
            color: var(--primary);
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            border: 1px solid rgba(0,0,0,0.05);
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            min-width: 36px;
            flex-shrink: 0;
        }
        
        @media (min-width: 640px) {
            .tool-button {
                width: 48px;
                height: 48px;
                border-radius: 12px;
                font-size: 18px;
                min-width: 48px;
            }
        }

        .tool-button:hover,
        .tool-button.active {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .mode-switcher {
            display: flex;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
            padding: 4px;
        }

        .mode-button {
            padding: 8px 16px;
            border-radius: 50px;
            border: none;
            background: transparent;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
            color: #6b7280;
        }

        .mode-button:hover {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }

        .mode-button.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 2px 4px rgba(99, 102, 241, 0.3);
        }
        
        /* Doc item styling */
        .doc-item {
            transition: all 0.2s ease;
        }
        
        .doc-item:hover {
            transform: translateX(4px);
        }

        .zoom-controls {
            position: fixed;
            bottom: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 50px;
            padding: 8px;
            box-shadow: var(--shadow);
            z-index: 999;
            display: flex;
            gap: 8px;
        }

        .status-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 50px;
            padding: 8px 20px;
            box-shadow: var(--shadow);
            z-index: 999;
            font-size: 14px;
            color: #6b7280;
        }
        
        @media (max-width: 768px) {
            .status-indicator {
                bottom: 120px;
                font-size: 12px;
                padding: 6px 16px;
            }
        }

        .mini-sidebar {
            position: fixed;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 16px 8px;
            box-shadow: var(--shadow);
            z-index: 999;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .context-menu {
            position: fixed;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border: 1px solid #e5e7eb;
            padding: 4px 0;
            z-index: 2000;
            min-width: 200px;
        }

        .context-menu-item {
            padding: 8px 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.2s;
        }

        .context-menu-item:hover {
            background: #f3f4f6;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: -320px;
            width: 320px;
            height: 100vh;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar.open {
            left: 0;
        }
        
        .sidebar-modern {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .sidebar-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
        }
        
        .sidebar-content {
            position: relative;
            z-index: 1;
        }
        
        .collaboration-avatars {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: -8px;
            z-index: 1001;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 3px solid white;
            background: var(--gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .collaboration-indicator {
            width: 8px;
            height: 8px;
            background: #10b981;
            border-radius: 50%;
            margin-left: 8px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 16px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 2000;
            transform: translateX(400px);
            transition: transform 0.3s ease;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.success { background: #10b981; }
        .notification.error { background: #ef4444; }
        .notification.warning { background: #f59e0b; }
        .notification.info { background: var(--primary); }
        
        /* Block animations */
        .scale-in {
            animation: scaleIn 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .slide-in {
            animation: slideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Enhanced block styling */
        .block-floating {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: move;
        }
        
        .block-floating:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .block-floating.dragging {
            transform: scale(1.02) rotate(2deg);
            z-index: 1000 !important;
        }
        
        @media (max-width: 640px) {
            .tool-button { 
                width: 36px; 
                height: 36px; 
                font-size: 14px;
                min-width: 36px;
                flex-shrink: 0;
            }
            .mode-button { padding: 4px 8px; font-size: 12px; }
            .sidebar { width: 280px; left: -280px; }
            .collaboration-avatars .avatar { width: 28px; height: 28px; font-size: 10px; }
            .zoom-controls {
                bottom: 70px;
                left: 16px;
                padding: 4px;
                gap: 2px;
            }
            #zoomLevel {
                padding: 4px 8px;
                font-size: 12px;
            }
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: -320px;
            width: 320px;
            height: 100vh;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1002;
            overflow-y: auto;
        }

        .sidebar.open {
            left: 0;
        }
    </style>
    
    @stack('styles')
</head>
<body class="bg-gray-50 h-screen overflow-hidden" id="app-body">
    @yield('content')
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // CSRF token setup for AJAX
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        // Notification system
        function showNotification(message, type = 'info', duration = 3000) {
            const notification = $(`
                <div class="notification ${type}">
                    <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : type === 'warning' ? 'exclamation' : 'info'}-circle mr-2"></i>
                    ${message}
                </div>
            `);
            
            $('body').append(notification);
            
            setTimeout(() => notification.addClass('show'), 100);
            
            setTimeout(() => {
                notification.removeClass('show');
                setTimeout(() => notification.remove(), 300);
            }, duration);
        }

        // Show Laravel flash messages
        @if(session('success'))
            showNotification('{{ session('success') }}', 'success');
        @endif
        
        @if(session('error'))
            showNotification('{{ session('error') }}', 'error');
        @endif
        
        @if($errors->any())
            @foreach($errors->all() as $error)
                showNotification('{{ $error }}', 'error');
            @endforeach
        @endif
    </script>
    
    @stack('scripts')
</body>
</html>