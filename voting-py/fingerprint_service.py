# fingerprint_service.py
# Flask API for fingerprint ENROLL + VERIFY using pyfingerprint (AS608/ZFM-like sensors)

from flask import Flask, jsonify, request
from pyfingerprint.pyfingerprint import PyFingerprint

import time
import os
import threading
import subprocess

# Sound libs
from playsound3 import playsound
import ctypes  # for Windows short path conversion


app = Flask(__name__)

SERIAL_PORT = os.getenv("FP_PORT", "COM4")
BAUD_RATE   = int(os.getenv("FP_BAUD", "57600"))
API_KEY     = os.getenv("FP_API_KEY", "super-secret")

ADDRESS     = 0xFFFFFFFF
PASSWORD    = 0x00000000

SENSOR = None
SENSOR_LOCK = threading.Lock()


# ---------------------------
# Sound config
# ---------------------------
BASE_DIR  = os.path.dirname(os.path.abspath(__file__))
SOUND_DIR = os.getenv("FP_SOUND_DIR", os.path.join(BASE_DIR, "sound"))

SOUNDS = {
    "verified": os.path.join(SOUND_DIR, "Verified.mp3"),
    "enroll":   os.path.join(SOUND_DIR, "Enroll.mp3"),
    "error":    os.path.join(SOUND_DIR, "Error.mp3"),
}

SOUND_LOCK = threading.Lock()


def to_short_path(path: str) -> str:
    """
    Convert a path to 8.3 short path on Windows to avoid MCI (playsound) errors.
    If conversion fails, return original path.
    """
    if os.name != "nt":
        return path
    try:
        buf = ctypes.create_unicode_buffer(2048)
        res = ctypes.windll.kernel32.GetShortPathNameW(path, buf, 2048)
        return buf.value if res else path
    except Exception:
        return path


def _play_mp3_powershell(full_path: str):
    """
    Fallback MP3 playback on Windows using PowerShell MediaPlayer.
    This avoids MCI errors from playsound.
    """
    if os.name != "nt":
        raise RuntimeError("PowerShell fallback is Windows-only.")

    # Escape single quotes for PowerShell single-quoted string
    ps_path = full_path.replace("'", "''")

    # Play for a short time; increase sleep if your mp3 is longer
    # (these are usually short kiosk sounds)
    ps = f"""
Add-Type -AssemblyName presentationCore;
$player = New-Object System.Windows.Media.MediaPlayer;
$player.Open([Uri]'{ps_path}');
$player.Volume = 1.0;
$player.Play();
Start-Sleep -Milliseconds 1500;
$player.Close();
"""

    subprocess.run(
        ["powershell", "-NoProfile", "-ExecutionPolicy", "Bypass", "-Command", ps],
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
        creationflags=0x08000000  # CREATE_NO_WINDOW
    )


def play_sound_async(key: str):
    """
    Play a sound on the host machine (non-blocking).
    Uses a lock so sounds don't overlap too badly.
    """
    path = SOUNDS.get(key)
    if not path:
        return

    full_path = os.path.abspath(path)
    if not os.path.exists(full_path):
        print(f"⚠️ Sound file not found: {full_path}")
        return

    # Key fix: Windows MCI prefers short paths
    safe_path = to_short_path(full_path)

    def _play():
        try:
            with SOUND_LOCK:
                try:
                    playsound(safe_path)
                except Exception as e:
                    # Fallback to PowerShell MediaPlayer for Windows MP3
                    if os.name == "nt":
                        try:
                            _play_mp3_powershell(full_path)
                        except Exception as e2:
                            print("⚠️ Sound play error (playsound + PS fallback):", e, "|", e2)
                    else:
                        print("⚠️ Sound play error:", e)
        except Exception as e:
            print("⚠️ Sound thread error:", e)

    threading.Thread(target=_play, daemon=True).start()


# ---------------------------
# Sensor init / helpers
# ---------------------------
def init_sensor():
    f = PyFingerprint(SERIAL_PORT, BAUD_RATE, ADDRESS, PASSWORD)
    if not f.verifyPassword():
        raise RuntimeError("Fingerprint sensor password verification failed.")
    return f


def ensure_sensor():
    global SENSOR
    if SENSOR is None:
        SENSOR = init_sensor()
    return SENSOR


def is_authorized(req):
    key = req.headers.get("X-API-KEY", "")
    return key == API_KEY


def wait_for_finger(timeout=15):
    start = time.time()
    while True:
        if time.time() - start > timeout:
            return False
        try:
            if SENSOR.readImage():
                return True
        except Exception:
            pass
        time.sleep(0.2)


def wait_for_no_finger(timeout=10):
    start = time.time()
    while True:
        if time.time() - start > timeout:
            return False
        try:
            if not SENSOR.readImage():
                return True
        except Exception:
            return True
        time.sleep(0.2)


def friendly_convert_error(err: Exception) -> str:
    msg = str(err).lower()

    if "too few feature points" in msg:
        return "Too few feature points. Clean sensor, press firmly, hold still."
    if "image is too messy" in msg:
        return "Image is too messy. Clean sensor and try again."
    if "could not open port" in msg or "access is denied" in msg:
        return f"Serial port error on {SERIAL_PORT}. Close other apps using the port and restart service."
    if "password verification failed" in msg:
        return "Sensor password verification failed. Check sensor model/password."
    return str(err)


def scan_to_buffer(buf_id: int, tries=5, per_try_timeout=10):
    last_err = None
    for _ in range(tries):
        if not wait_for_finger(timeout=per_try_timeout):
            last_err = "Timeout waiting for finger."
            continue

        try:
            SENSOR.convertImage(buf_id)
            return True, None
        except Exception as e:
            last_err = friendly_convert_error(e)
            wait_for_no_finger(timeout=5)
            time.sleep(0.4)
            continue

    return False, last_err


# ---------------------------
# Routes
# ---------------------------
@app.get("/health")
def health():
    return jsonify({
        "ok": True,
        "port": SERIAL_PORT,
        "baud": BAUD_RATE,
        "sensor_initialized": SENSOR is not None,
        "sound_dir": SOUND_DIR,
        "sound_files": {k: os.path.exists(os.path.abspath(v)) for k, v in SOUNDS.items()}
    })


@app.post("/enroll")
def enroll():
    if not is_authorized(request):
        play_sound_async("error")
        return jsonify({"ok": False, "error": "Unauthorized"}), 401

    global SENSOR
    with SENSOR_LOCK:
        try:
            SENSOR = ensure_sensor()
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": friendly_convert_error(e)}), 500

        # Scan 1
        ok, err = scan_to_buffer(0x01, tries=5, per_try_timeout=12)
        if not ok:
            play_sound_async("error")
            return jsonify({"ok": False, "error": f"Scan 1 failed: {err}"}), 400

        # Duplicate check
        try:
            pos, score = SENSOR.searchTemplate()
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": f"Search failed: {friendly_convert_error(e)}"}), 500

        if pos != -1:
            play_sound_async("enroll")
            return jsonify({
                "ok": True,
                "already_enrolled": True,
                "template_no": int(pos),
                "score": int(score),
                "message": "Fingerprint already enrolled."
            })

        # Require finger removed
        time.sleep(0.6)
        if not wait_for_no_finger(timeout=10):
            play_sound_async("error")
            return jsonify({"ok": False, "error": "Please remove finger then try again."}), 400

        # Scan 2
        ok, err = scan_to_buffer(0x02, tries=5, per_try_timeout=12)
        if not ok:
            play_sound_async("error")
            return jsonify({"ok": False, "error": f"Scan 2 failed: {err}"}), 400

        # Compare
        try:
            if SENSOR.compareCharacteristics() == 0:
                play_sound_async("error")
                return jsonify({"ok": False, "error": "Fingerprints did not match. Use the same finger and try again."}), 400
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": f"Compare failed: {friendly_convert_error(e)}"}), 500

        # Store
        try:
            SENSOR.createTemplate()
            template_no = SENSOR.storeTemplate()
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": f"Store failed: {friendly_convert_error(e)}"}), 500

        play_sound_async("enroll")
        return jsonify({
            "ok": True,
            "already_enrolled": False,
            "template_no": int(template_no),
            "message": "Enrolled successfully."
        })


@app.post("/verify")
def verify():
    if not is_authorized(request):
        play_sound_async("error")
        return jsonify({"ok": False, "error": "Unauthorized"}), 401

    global SENSOR
    with SENSOR_LOCK:
        try:
            SENSOR = ensure_sensor()
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": friendly_convert_error(e)}), 500

        ok, err = scan_to_buffer(0x01, tries=3, per_try_timeout=12)
        if not ok:
            play_sound_async("error")
            return jsonify({"ok": True, "matched": False, "message": f"Scan failed: {err}"}), 200

        try:
            pos, score = SENSOR.searchTemplate()
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": f"Search failed: {friendly_convert_error(e)}"}), 500

        if pos == -1:
            play_sound_async("error")
            return jsonify({"ok": True, "matched": False, "message": "No match found."}), 200

        play_sound_async("verified")
        return jsonify({
            "ok": True,
            "matched": True,
            "template_no": int(pos),
            "score": int(score)
        }), 200

@app.post("/delete")
def delete():
    if not is_authorized(request):
        play_sound_async("error")
        return jsonify({"ok": False, "error": "Unauthorized"}), 401

    body = request.get_json(silent=True) or {}
    template_no = body.get("template_no")

    if template_no is None:
        play_sound_async("error")
        return jsonify({"ok": False, "error": "template_no is required"}), 400

    global SENSOR
    with SENSOR_LOCK:
        try:
            SENSOR = ensure_sensor()
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": friendly_convert_error(e)}), 500

        try:
            template_no = int(template_no)
            SENSOR.deleteTemplate(template_no)
            play_sound_async("enroll")
            return jsonify({"ok": True, "deleted": True, "template_no": template_no}), 200
        except Exception as e:
            play_sound_async("error")
            return jsonify({"ok": False, "error": f"Delete failed: {friendly_convert_error(e)}"}), 500

@app.post("/clear")
def clear_sensor():
    key = request.headers.get("X-API-KEY", "")
    if key != API_KEY:
        play_sound_async("error")
        return jsonify({"ok": False, "error": "Unauthorized"}), 401

    if SENSOR is None:
        play_sound_async("error")
        return jsonify({"ok": False, "error": "Sensor not initialized"}), 500

    try:
        SENSOR.clearDatabase()
        play_sound_async("enroll")
        return jsonify({"ok": True, "cleared": True})
    except Exception as e:
        play_sound_async("error")
        return jsonify({"ok": False, "error": f"Clear failed: {str(e)}"}), 500


# ---------------------------
# Entry point
# ---------------------------
if __name__ == "__main__":
    try:
        SENSOR = init_sensor()
        print(f"✅ Sensor connected on {SERIAL_PORT} @ {BAUD_RATE}")
    except Exception as e:
        print("❌ Sensor init error:", friendly_convert_error(e))

    # IMPORTANT: use_reloader=False so COM port is not opened twice
    app.run(host="127.0.0.1", port=5005, debug=True, use_reloader=False)
