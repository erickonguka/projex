<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: white; padding: 30px; border: 1px solid #e5e7eb; }
        .button { display: inline-block; background: #6366f1; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
        .footer { background: #f9fafb; padding: 20px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 8px 8px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎨 Projex Collaboration</h1>
            <p>You've been invited to collaborate!</p>
        </div>
        
        <div class="content">
            <h2>Hello!</h2>
            <p><strong>{{ $inviter->name }}</strong> has invited you to collaborate on the document <strong>"{{ $document->title }}"</strong>.</p>
            
            <p><strong>Your permission level:</strong> {{ ucfirst($permission) }}</p>
            
            @if($permission === 'view')
                <p>You can view the document and add comments.</p>
            @elseif($permission === 'edit')
                <p>You can view, edit, and comment on the document.</p>
            @else
                <p>You have full administrative access to the document.</p>
            @endif
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ url('/collaboration/accept/' . $token) }}" class="button">Accept Invitation</a>
                <a href="{{ url('/collaboration/decline/' . $token) }}" class="button" style="background: #ef4444;">Decline</a>
            </div>
            
            <p><small>If you don't have a Projex account, you'll be prompted to create one to access editing features.</small></p>
        </div>
        
        <div class="footer">
            <p>This invitation was sent by {{ $inviter->name }} ({{ $inviter->email }})</p>
            <p>© {{ date('Y') }} Projex - Collaborative Whiteboard Platform</p>
        </div>
    </div>
</body>
</html>