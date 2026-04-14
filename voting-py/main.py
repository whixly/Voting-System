import time
import socket
import network
from machine import UART

# ===== WiFi (STA) =====
WIFI_SSID = "BOSS KONEK?"
WIFI_PASSWORD = "kupalkababoss"

# ===== Security token (must match Laravel .env ATOM_PRINTER_TOKEN) =====
PRINTER_TOKEN = "PRINT_SECRET_123"

# ===== Printer UART (ATOM Printer Kit) =====
uart = UART(1, baudrate=9600, bits=8, parity=None, stop=1, tx=23, rx=33)

def percent_decode(s):
    s = s.replace("+", " ")
    out = ""
    i = 0
    while i < len(s):
        if s[i] == "%" and i + 2 < len(s):
            hx = s[i+1:i+3]
            try:
                out += chr(int(hx, 16))
                i += 3
                continue
            except:
                pass
        out += s[i]
        i += 1
    return out

def parse_kv(body):
    # body: "a=1&b=hello"
    data = {}
    parts = body.split("&")
    for p in parts:
        if "=" in p:
            k, v = p.split("=", 1)
            data[k] = percent_decode(v)
    return data

def escpos_send(b):
    for i in range(0, len(b), 64):
        uart.write(b[i:i+64])
        time.sleep_ms(10)

def printer_print(text):
    escpos_send(b"\x1b@")  # ESC @ init
    # normalize line endings
    text = text.replace("\r", "")
    escpos_send(text.encode("utf-8", "replace") + b"\n\n")
    escpos_send(b"\x1b\x64\x03")  # feed 3 lines

def wifi_connect():
    ap = network.WLAN(network.AP_IF)
    try:
        ap.active(False)
    except:
        pass

    sta = network.WLAN(network.STA_IF)
    sta.active(False)
    time.sleep(1)
    sta.active(True)
    time.sleep(1)

    if not sta.isconnected():
        print("Connecting:", WIFI_SSID)
        sta.connect(WIFI_SSID, WIFI_PASSWORD)

        t0 = time.ticks_ms()
        while (not sta.isconnected()) and time.ticks_diff(time.ticks_ms(), t0) < 20000:
            time.sleep(0.5)

    if not sta.isconnected():
        raise Exception("WiFi connect failed")

    print("WiFi:", sta.ifconfig())
    return sta

def start_server(port):
    s = socket.socket()
    try:
        s.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    except:
        pass
    s.bind(("0.0.0.0", port))
    s.listen(2)
    s.settimeout(0.2)
    return s

def http_send(conn, body, code="200 OK"):
    resp = "HTTP/1.1 " + code + "\r\n"
    resp += "Content-Type: text/html; charset=utf-8\r\n"
    resp += "Connection: close\r\n\r\n"
    resp += body
    conn.send(resp.encode("utf-8"))

def get_header(headers, name):
    name = name.lower()
    for line in headers.split("\r\n"):
        if ":" in line:
            k, v = line.split(":", 1)
            if k.strip().lower() == name:
                return v.strip()
    return None

# ===== MAIN =====
sta = wifi_connect()
ip = sta.ifconfig()[0]

PORT = 3000
srv = start_server(PORT)
print("Printer URL: http://" + ip + ":" + str(PORT) + "/")

# Optional boot print
try:
    printer_print("ATOM PRINTER READY\nIP: " + ip + ":" + str(PORT))
except Exception as e:
    print("Boot print failed:", e)

while True:
    try:
        conn, addr = srv.accept()
    except OSError:
        time.sleep_ms(20)
        continue

    try:
        req = conn.recv(2048)
        if not req:
            conn.close()
            continue

        # Split headers/body
        raw = req.decode("utf-8", "ignore")
        if "\r\n\r\n" in raw:
            head, body = raw.split("\r\n\r\n", 1)
        else:
            head, body = raw, ""

        # Request line
        lines = head.split("\r\n")
        first = lines[0]
        parts = first.split(" ")
        method = parts[0] if len(parts) > 0 else "GET"
        path = parts[1] if len(parts) > 1 else "/"

        # If POST, read full body using Content-Length
        if method == "POST":
            cl = get_header(head, "Content-Length")
            try:
                need = int(cl) if cl else 0
            except:
                need = 0

            # body we already got (in characters). Convert to bytes length roughly by re-encoding.
            got = len(body.encode("utf-8"))
            while got < need:
                more = conn.recv(1024)
                if not more:
                    break
                body += more.decode("utf-8", "ignore")
                got = len(body.encode("utf-8"))

        if path.startswith("/print"):
            data = {}

            # GET query support
            if method == "GET" and "?" in path:
                qs = path.split("?", 1)[1]
                data = parse_kv(qs)

            # POST form support
            if method == "POST":
                data = parse_kv(body)

            token = data.get("token", "")
            text = data.get("text", "")

            if token != PRINTER_TOKEN:
                http_send(conn, "<h3>Unauthorized</h3>", code="401 Unauthorized")
            elif text.strip() == "":
                http_send(conn, "<h3>No text provided</h3><a href='/'>Back</a>")
            else:
                try:
                    printer_print(text)
                    http_send(conn, "<h3>Printed ✅</h3><a href='/'>Back</a>")
                except Exception as e:
                    http_send(conn, "<h3>Print failed</h3><pre>" + str(e) + "</pre>", code="500 Internal Server Error")

        else:
            page = ""
            page += "<html><head><title>ATOM Printer</title></head>"
            page += "<body style='font-family:Arial;padding:16px;'>"
            page += "<h2>ATOM Lite + ATOM Printer</h2>"
            page += "<p><b>URL:</b> http://" + ip + ":" + str(PORT) + "/</p>"
            page += "<p>This endpoint expects POST /print with token + text.</p>"
            page += "</body></html>"
            http_send(conn, page)

    finally:
        try:
            conn.close()
        except:
            pass
