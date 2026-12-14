import os
import sys
import webbrowser
from http.server import SimpleHTTPRequestHandler, HTTPServer

PORT = 8000
WORKSPACE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

class SignCafeHandler(SimpleHTTPRequestHandler):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=WORKSPACE_DIR, **kwargs)

    def end_headers(self):
        # السماح بـ CORS لتسهيل طلبات WebAssembly والموديل
        self.send_header('Access-Control-Allow-Origin', '*')
        self.send_header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
        self.send_header('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type')
        self.send_header('Cache-Control', 'no-cache, no-store, must-revalidate')
        super().end_headers()

    def do_GET(self):
        # إعادة التوجيه إلى البوابة الرئيسية عند طلب الرابط المباشر
        if self.path == '/' or self.path == '':
            self.send_response(302)
            self.send_header('Location', '/web/index.html')
            self.end_headers()
            return
        return super().do_GET()

def run_server():
    server_address = ('', PORT)
    httpd = HTTPServer(server_address, SignCafeHandler)
    url = f"http://localhost:{PORT}/web/index.html"
    print("=" * 60)
    print(f"🚀 SignCafe Service is running successfully!")
    print(f"🌐 Main Portal:     {url}")
    print(f"📷 Customer Screen: http://localhost:{PORT}/web/customer.html")
    print(f"🖥️ Cashier Screen:  http://localhost:{PORT}/web/cashier.html")
    print("=" * 60)
    print("Press Ctrl+C to stop the service.\n")
    
    # فتح المتصفح تلقائياً
    try:
        webbrowser.open(url)
    except Exception:
        pass

    try:
        httpd.serve_forever()
    except KeyboardInterrupt:
        print("\nShutting down SignCafe service...")
        httpd.server_close()

if __name__ == '__main__':
    run_server()
