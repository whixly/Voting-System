import serial
from pyfingerprint.pyfingerprint import PyFingerprint

port = 'COM4' # Change to your port
baud_rates = [57600, 9600, 115200]

for baud in baud_rates:
    print(f"Testing baud rate: {baud}...")
    try:
        f = PyFingerprint(port, baud, address=0xFFFFFFFF, password=0x00000000)
        if f.verifyPassword():
            print(f"SUCCESS! Sensor found at {baud}")
            break
    except Exception:
        print(f"Failed at {baud}")
        continue