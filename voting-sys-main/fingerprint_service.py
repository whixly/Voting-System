#!/usr/bin/env python3
"""
fingerprint_service.py
Flask REST API for fingerprint sensor on Raspberry Pi 5.

Supported sensors (UART-based via pyfingerprint):
  R305 / R307 / R308 / ZFM-20 / FPM10A / GT-511C series

Wiring (Raspberry Pi GPIO UART):
  Sensor VCC  → Pi 3.3V or 5V (check your sensor datasheet)
  Sensor GND  → Pi GND
  Sensor TX   → Pi GPIO15 / RXD (pin 10)
  Sensor RX   → Pi GPIO14 / TXD (pin 8)

  OR via USB-TTL adapter → /dev/ttyUSB0

Enable UART on Pi:
  sudo raspi-config → Interface Options → Serial Port
  Disable login shell, Enable serial hardware → reboot

Install dependencies:
  pip install flask pyfingerprint

Environment variables (set in .env.pi or export before running):
  FINGERPRINT_API_KEY   — must match FINGERPRINT_KEY in Laravel .env
  FINGERPRINT_PORT      — serial port  (default: /dev/ttyUSB0)
  FINGERPRINT_BAUD      — baud rate    (default: 57600)
  PORT                  — HTTP port    (default: 5005)

Run:
  python fingerprint_service.py

Run as a service (systemd):
  See fingerprint_service.service file
"""

import os
import sys
import time
import threading

from flask import Flask, request, jsonify

app = Flask(__name__)

# ── Config ────────────────────────────────────────────────────────────────────
API_KEY      = os.environ.get('FINGERPRINT_API_KEY', 'changeme-set-in-env')
SENSOR_PORT  = os.environ.get('FINGERPRINT_PORT', '/dev/ttyUSB0')
SENSOR_BAUD  = int(os.environ.get('FINGERPRINT_BAUD', 57600))
SENSOR_ADDR  = int(os.environ.get('FINGERPRINT_ADDR', '0xFFFFFFFF'), 16) \
               if os.environ.get('FINGERPRINT_ADDR', '').startswith('0x') \
               else int(os.environ.get('FINGERPRINT_ADDR', str(0xFFFFFFFF)))
SENSOR_PASS  = int(os.environ.get('FINGERPRINT_PASS', '0x00000000'), 16) \
               if os.environ.get('FINGERPRINT_PASS', '').startswith('0x') \
               else int(os.environ.get('FINGERPRINT_PASS', str(0x00000000)))

# Only one operation at a time
sensor_lock = threading.Lock()

# ── Helpers ───────────────────────────────────────────────────────────────────

def auth_error():
    """Return 401 if API key is wrong, else None."""
    key = request.headers.get('X-API-KEY', '')
    if key != API_KEY:
        return jsonify({'ok': False, 'error': 'Unauthorized'}), 401
    return None


def get_sensor():
    """Open and return a connected PyFingerprint instance."""
    try:
        from pyfingerprint.pyfingerprint import PyFingerprint
    except ImportError:
        raise RuntimeError(
            'pyfingerprint not installed. Run: pip install pyfingerprint'
        )

    try:
        f = PyFingerprint(SENSOR_PORT, SENSOR_BAUD, SENSOR_ADDR, SENSOR_PASS)
    except Exception as e:
        raise RuntimeError(f'Cannot open sensor on {SENSOR_PORT}: {e}')

    if not f.verifyPassword():
        raise RuntimeError('Sensor password verification failed. Check SENSOR_PASS.')

    return f


def wait_for_finger(sensor, timeout_sec=30, slot=0x01):
    """
    Block until a finger is detected and image captured.
    Converts image into characteristic slot (0x01 or 0x02).
    Raises TimeoutError if no finger within timeout_sec.
    """
    deadline = time.time() + timeout_sec
    while True:
        if time.time() > deadline:
            raise TimeoutError('Timed out waiting for finger placement.')
        if sensor.readImage():
            sensor.convertImage(slot)
            return
        time.sleep(0.1)


# ── Routes ────────────────────────────────────────────────────────────────────

@app.route('/health', methods=['GET'])
def health():
    """Quick liveness check — no auth required."""
    try:
        f = get_sensor()
        count = f.getTemplateCount()
        return jsonify({
            'ok': True,
            'service': 'fingerprint',
            'sensor_port': SENSOR_PORT,
            'templates_stored': count,
            'template_capacity': f.getStorageCapacity(),
        })
    except Exception as e:
        return jsonify({'ok': False, 'error': str(e)}), 503


@app.route('/enroll', methods=['POST'])
def enroll():
    """
    Enroll a new fingerprint (2 scans required).

    Response:
      { ok: true, template_no: <int> }
      { ok: false, error: <str> }
    """
    err = auth_error()
    if err:
        return err

    with sensor_lock:
        try:
            f = get_sensor()

            # ── First scan ────────────────────────────────────────────────────
            print('[enroll] Waiting for first scan...', flush=True)
            wait_for_finger(f, timeout_sec=30, slot=0x01)
            print('[enroll] First scan captured.', flush=True)

            # Ask user to lift finger
            time.sleep(1.5)

            # ── Second scan ───────────────────────────────────────────────────
            print('[enroll] Waiting for second scan...', flush=True)
            wait_for_finger(f, timeout_sec=30, slot=0x02)
            print('[enroll] Second scan captured.', flush=True)

            # Compare both scans
            score = f.compareCharacteristics()
            if score == 0:
                return jsonify({
                    'ok': False,
                    'error': 'The two scans did not match. Please try again with the same finger.',
                }), 422

            # Find next free slot and store
            position = f.storeTemplate()
            print(f'[enroll] Enrolled at template #{position}', flush=True)

            return jsonify({
                'ok': True,
                'template_no': int(position),
                'message': f'Fingerprint enrolled at slot #{position}.',
            })

        except TimeoutError as e:
            return jsonify({'ok': False, 'error': str(e)}), 408
        except Exception as e:
            print(f'[enroll] ERROR: {e}', flush=True)
            return jsonify({'ok': False, 'error': str(e)}), 500


@app.route('/verify', methods=['POST'])
def verify():
    """
    Scan one finger and search all stored templates.

    Response:
      { ok: true, matched: true,  template_no: <int>, accuracy: <int> }
      { ok: true, matched: false, message: '...' }
      { ok: false, error: '...' }
    """
    err = auth_error()
    if err:
        return err

    with sensor_lock:
        try:
            f = get_sensor()

            print('[verify] Waiting for finger...', flush=True)
            wait_for_finger(f, timeout_sec=30, slot=0x01)
            print('[verify] Finger captured. Searching...', flush=True)

            result      = f.searchTemplate()
            template_no = result[0]
            accuracy    = result[1]

            if template_no == -1:
                print('[verify] No match found.', flush=True)
                return jsonify({
                    'ok': True,
                    'matched': False,
                    'message': 'No matching fingerprint found.',
                })

            print(f'[verify] Matched template #{template_no} (accuracy {accuracy})', flush=True)
            return jsonify({
                'ok': True,
                'matched': True,
                'template_no': int(template_no),
                'accuracy': int(accuracy),
                'message': f'Matched template #{template_no}.',
            })

        except TimeoutError as e:
            return jsonify({'ok': False, 'error': str(e)}), 408
        except Exception as e:
            print(f'[verify] ERROR: {e}', flush=True)
            return jsonify({'ok': False, 'error': str(e)}), 500


@app.route('/delete', methods=['POST'])
def delete():
    """
    Delete a stored template by slot number.

    Body: { "template_no": <int> }
    Response: { ok: true } | { ok: false, error: '...' }
    """
    err = auth_error()
    if err:
        return err

    data        = request.get_json(silent=True) or {}
    template_no = data.get('template_no')

    if template_no is None:
        return jsonify({'ok': False, 'error': 'template_no is required.'}), 400

    with sensor_lock:
        try:
            f = get_sensor()
            f.deleteTemplate(int(template_no))
            print(f'[delete] Deleted template #{template_no}', flush=True)
            return jsonify({'ok': True, 'message': f'Template #{template_no} deleted.'})
        except Exception as e:
            print(f'[delete] ERROR: {e}', flush=True)
            return jsonify({'ok': False, 'error': str(e)}), 500


# ── Entry point ───────────────────────────────────────────────────────────────

if __name__ == '__main__':
    port = int(os.environ.get('PORT', 5005))
    print(f'Fingerprint service starting on 0.0.0.0:{port}', flush=True)
    print(f'  Sensor port : {SENSOR_PORT}', flush=True)
    print(f'  Baud rate   : {SENSOR_BAUD}', flush=True)
    print(f'  API key set : {"yes" if API_KEY != "changeme-set-in-env" else "NO — set FINGERPRINT_API_KEY"}', flush=True)
    app.run(host='0.0.0.0', port=port, threaded=False)
