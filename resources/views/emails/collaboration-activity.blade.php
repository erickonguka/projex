<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: white; padding: 20px; border: 1px solid #e5e7eb; }
        .activity { background: #f3f4f6; padding: 15px; border-radius: 6px; margin: 15px 0; }
        .button { display: inline-block; background: #6366f1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; }
        .footer { background: #f9fafb; padding: 15px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 8px 8px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>📋 Document Update</h2>
        </div>
        
        <div class="content">
            <h3>{{ $document->title }}</h3>
            
            <div class="activity">
                <strong>{{ $activity->user->name }}</strong> {{ $activity->description }}
                <br><small>{{ $activity->created_at->format('M j, Y g:i A') }}</small>
            </div>
            
            <div style="text-align: center; margin: 20px 0;">
                <a href="{{ url('/d/' . $document->slug) }}" class="button">View Document</a>
            </div>
            
            <p><small>You're receiving this because you're a collaborator on this document. <a href="{{ url('/collaboration/unsubscribe/' . $document->id . '/' . base64_encode($collaboratorEmail)) }}">Unsubscribe from notifications</a></small></p>
        </div>
        
        <div class="footer">
            <p>© {{ date('Y') }} Projex - Collaborative Whiteboard Platform</p>
        </div>
    </div>
</body>
</html>