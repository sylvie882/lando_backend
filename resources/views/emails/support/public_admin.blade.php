<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>New Public Support Ticket</title>
</head>
<body>
    <h1>New Public Support Ticket</h1>
    <p>A new support ticket has been submitted by a guest user.</p>
    <p><strong>Ticket Number:</strong> {{ $ticket->ticket_number }}</p>
    <p><strong>Customer:</strong> {{ $customer_name }} ({{ $customer_email }})</p>
    <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
    <p><strong>Priority:</strong> {{ $ticket->priority }}</p>
    <p><strong>Category:</strong> {{ $ticket->category }}</p>
    <p><strong>Description:</strong> {{ $ticket->description }}</p>
</body>
</html>