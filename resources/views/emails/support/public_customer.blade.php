<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Support Ticket Created</title>
</head>
<body>
    <h1>Support Ticket Created</h1>
    <p>Dear {{ $name }},</p>
    <p>Your support ticket has been created successfully.</p>
    <p><strong>Ticket Number:</strong> {{ $ticket->ticket_number }}</p>
    <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
    <p><strong>Priority:</strong> {{ $ticket->priority }}</p>
    <p><strong>Status:</strong> {{ $ticket->status }}</p>
    <p>We will respond to your inquiry within {{ $ticket->priority == 'urgent' ? '1 hour' : '4 hours' }}.</p>
    <p>Thank you,<br>Lando Ranch Support Team</p>
</body>
</html>