<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f0f0f0;
        }
        .certificate-container {
            width: 100%;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            box-sizing: border-box;
            background-color: #ffffff;
            /* Add certificate background image here if desired */
            /* background-image: url('path/to/certificate_background.png'); */
            background-size: cover;
            background-position: center;
            border: 10px solid #ffd700; /* Gold border */
        }
        .certificate-content {
            text-align: center;
            padding: 50px;
            max-width: 800px;
        }
        .title {
            font-size: 3em;
            color: #333;
            margin-bottom: 20px;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 1.5em;
            color: #555;
            margin-bottom: 30px;
        }
        .name {
            font-family: 'Times New Roman', serif;
            font-size: 3.5em;
            color: #007bff; /* Blue for name */
            margin-bottom: 30px;
            text-transform: capitalize;
        }
        .description {
            font-size: 1.2em;
            color: #666;
            line-height: 1.5;
            margin-bottom: 40px;
        }
        .module-title {
            font-weight: bold;
            color: #333;
        }
        .date {
            font-size: 1.1em;
            color: #777;
            margin-top: 50px;
        }
        .score {
            font-size: 1.2em;
            color: #4CAF50; /* Green for score */
            font-weight: bold;
            margin-top: 20px;
        }
        .signature {
            margin-top: 80px;
            display: flex;
            justify-content: space-around;
            align-items: flex-end;
        }
        .signature-block {
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 10px auto 5px auto;
        }
        .signer {
            font-size: 1.1em;
            font-weight: bold;
            color: #333;
        }
        .role {
            font-size: 0.9em;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="certificate-container">
        <div class="certificate-content">
            <div class="title">Certificate of Completion</div>
            <div class="subtitle">This certifies that</div>
            <div class="name">{{ $employeeName }}</div>
            <div class="description">
                has successfully completed the online training module<br>
                "<span class="module-title">{{ $moduleTitle }}</span>"
            </div>
            <div class="score">
                With a score of {{ $score }} points.
            </div>
            <div class="date">
                Date Completed: {{ $completionDate }}
            </div>
            <div class="signature">
                <div class="signature-block">
                    <div class="signature-line"></div>
                    <div class="signer">HR Department</div>
                    <div class="role">Training Coordinator</div>
                </div>
                {{-- Add more signature blocks if needed --}}
            </div>
        </div>
    </div>
</body>
</html>
