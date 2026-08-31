<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>بطاقة زائر - {{ $visit->first_name }} {{ $visit->last_name }}</title>
    <style>
        @page { size: 85mm 120mm; margin: 0; }
        body { font-family: sans-serif; background: #f8fafc; margin: 0; padding: 0; }
        .card { width: 85mm; height: 120mm; padding: 10px; box-sizing: border-box; text-align: center; border: 2px solid #0284c7; }
        .header { background: #0284c7; color: white; padding: 8px 4px; margin: -10px -10px 10px -10px; }
        .header h3 { margin: 0; font-size: 14px; }
        .info { text-align: right; font-size: 11px; margin-top: 10px; line-height: 1.6; }
        .badge { display: inline-block; background: #e0f2fe; color: #0369a1; padding: 3px 8px; border-radius: 10px; font-size: 10px; font-weight: bold; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="text-align: center; padding: 10px;">
        <button onclick="window.print()">طباعة البطاقة</button>
    </div>

    <div class="card">
        <div class="header">
            <h3>بطاقة زائر / Visitor Pass</h3>
        </div>

        <div class="badge">تصريح دخول مؤقت</div>

        <h2 style="margin: 8px 0 2px 0; font-size: 16px;">{{ $visit->first_name }} {{ $visit->last_name }}</h2>
        <p style="margin: 0; color: #64748b; font-size: 11px;">الهوية: {{ $visit->national_id }}</p>

        <div class="info">
            <p><strong>الموظف المزار:</strong> {{ $visit->employee_name }}</p>
            <p><strong>القسم:</strong> {{ $visit->department }}</p>
            <p><strong>الطابق:</strong> {{ $visit->floor }}</p>
            <p><strong>وقت الدخول:</strong> {{ $visit->check_in_at->format('Y-m-d h:i A') }}</p>
        </div>

        <p style="font-size: 9px; color: #94a3b8; margin-top: 15px;">يرجى إعادة البطاقة إلى مكتب الاستقبال عند المغادرة</p>
    </div>
</body>
</html>