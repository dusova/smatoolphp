<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .test-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        button {
            background: #1877f2;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
        }
        button:hover {
            background: #166fe5;
        }
        #result {
            margin-top: 20px;
            padding: 15px;
            background: #f0f2f5;
            border-radius: 6px;
            white-space: pre-wrap;
            font-family: monospace;
            max-height: 500px;
            overflow-y: auto;
        }
        .success {
            color: #28a745;
        }
        .error {
            color: #dc3545;
        }
        .info {
            color: #17a2b8;
        }
    </style>
</head>
<body>
    <h1>🔧 API Test Aracı</h1>
    
    <div class="test-card">
        <h2>Bildirim API Test</h2>
        <button onclick="testNotificationsList()">Bildirimleri Listele</button>
        <button onclick="testNotificationsCount()">Okunmamış Sayısı</button>
        <button onclick="clearResult()">Temizle</button>
        <div id="result"></div>
    </div>

    <script>
        const resultDiv = document.getElementById('result');

        function clearResult() {
            resultDiv.innerHTML = '';
        }

        function showResult(message, type = 'info') {
            const timestamp = new Date().toLocaleTimeString();
            const className = type === 'success' ? 'success' : type === 'error' ? 'error' : 'info';
            resultDiv.innerHTML += `<div class="${className}">[${timestamp}] ${message}</div>\n`;
        }

        async function testNotificationsList() {
            clearResult();
            showResult('📡 Bildirimler çekiliyor...', 'info');
            
            try {
                const response = await fetch('api/notifications.php?action=list');
                showResult(`Response Status: ${response.status} ${response.statusText}`, 'info');
                
                const text = await response.text();
                showResult(`Response Length: ${text.length} bytes`, 'info');
                showResult(`Raw Response:\n${text}`, 'info');
                
                try {
                    const data = JSON.parse(text);
                    showResult('✅ JSON Parse Başarılı', 'success');
                    showResult(`Success: ${data.success}`, 'success');
                    
                    if (data.success) {
                        showResult(`📊 Bildirim Sayısı: ${data.data.count}`, 'success');
                        showResult(`🔔 Okunmamış: ${data.data.unread_count}`, 'success');
                        showResult(`\nBildirimler:\n${JSON.stringify(data.data.notifications, null, 2)}`, 'info');
                    } else {
                        showResult(`❌ API Error: ${data.message}`, 'error');
                    }
                } catch (parseError) {
                    showResult(`❌ JSON Parse Hatası: ${parseError.message}`, 'error');
                }
            } catch (error) {
                showResult(`❌ Fetch Hatası: ${error.message}`, 'error');
            }
        }

        async function testNotificationsCount() {
            clearResult();
            showResult('📡 Okunmamış sayısı çekiliyor...', 'info');
            
            try {
                const response = await fetch('api/notifications.php?action=unread_count');
                const data = await response.json();
                
                if (data.success) {
                    showResult(`✅ Okunmamış Bildirim: ${data.data.count}`, 'success');
                } else {
                    showResult(`❌ Hata: ${data.message}`, 'error');
                }
            } catch (error) {
                showResult(`❌ Hata: ${error.message}`, 'error');
            }
        }

        // Sayfa yüklendiğinde otomatik test
        window.addEventListener('load', () => {
            showResult('🚀 Test sayfası hazır', 'success');
            showResult('Lütfen bir test butonu seçin', 'info');
        });
    </script>
</body>
</html>
