<!DOCTYPE html>
<html>
<head>
    <title>Request for Quotation</title>
</head>
<body>
    <h2>Request for Quotation: {{ $rfq->rfq_no }}</h2>
    
    <p>Dear Vendor,</p>
    
    <p>You have been invited to submit a quotation for the following items. Please provide your best prices by the due date.</p>
    
    <p><strong>Due Date:</strong> {{ $rfq->due_date ? $rfq->due_date->format('d M, Y') : 'N/A' }}</p>

    @if(!empty($rfq->specification))
        <div style="margin: 12px 0; padding: 10px 14px; background: #f8fafc; border-left: 4px solid #2563eb;">
            <strong>Specification / Comments:</strong><br>
            <span style="white-space: pre-line;">{{ $rfq->specification }}</span>
        </div>
    @endif
    
    <table border="1" cellpadding="10" cellspacing="0" style="border-collapse: collapse; width: 100%;">
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Quantity Requested</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rfq->items as $item)
                <tr>
                    <td>{{ $item->product->name }}</td>
                    <td>{{ $item->qty }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    
    <p>Please reply to this email with your quotation attached, or contact our procurement team directly.</p>
    
    <p>Thank you,<br>
    B2BViking ERP Procurement Team</p>
</body>
</html>
