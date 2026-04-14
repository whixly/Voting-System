from pyfingerprint.pyfingerprint import PyFingerprint
import time

# ----------------------------
# CONFIG (edit these)
# ----------------------------
SERIAL_PORT = "COM4"     # e.g., COM4 on Windows, /dev/ttyUSB0 on Linux
BAUD_RATE   = 57600      # common: 57600
ADDRESS     = 0xFFFFFFFF # default address
PASSWORD    = 0x00000000 # default password


def connect():
    sensor = PyFingerprint(SERIAL_PORT, BAUD_RATE, ADDRESS, PASSWORD)

    if not sensor.verifyPassword():
        raise RuntimeError("❌ Fingerprint sensor password verification failed.")

    print("✅ Connected to fingerprint sensor.")
    print(f"   Templates used: {sensor.getTemplateCount()} / {sensor.getStorageCapacity()}")
    return sensor


def delete_one(sensor, template_no: int):
    try:
        sensor.deleteTemplate(int(template_no))
        print(f"✅ Deleted template slot #{template_no}")
    except Exception as e:
        print(f"❌ Failed deleting slot #{template_no}: {e}")


def delete_range(sensor, start_no: int, end_no: int):
    if end_no < start_no:
        start_no, end_no = end_no, start_no

    for n in range(start_no, end_no + 1):
        delete_one(sensor, n)
        time.sleep(0.05)

    print("✅ Range delete done.")


def clear_all(sensor):
    try:
        sensor.clearDatabase()
        print("✅ Sensor database cleared (ALL templates removed).")
    except Exception as e:
        print(f"❌ Failed clearing database: {e}")


def main():
    try:
        sensor = connect()
    except Exception as e:
        print("❌ Sensor init error:", e)
        print("Tip: Close Arduino Serial Monitor / any COM port user, and run as Admin.")
        return

    print("\nChoose action:")
    print("1) Delete ONE slot")
    print("2) Delete RANGE")
    print("3) CLEAR ALL templates (wipe sensor)")
    choice = input("Enter 1/2/3: ").strip()

    if choice == "1":
        slot = int(input("Enter template slot number to delete (e.g. 0,1,2...): ").strip())
        delete_one(sensor, slot)

    elif choice == "2":
        start_no = int(input("Start slot: ").strip())
        end_no = int(input("End slot: ").strip())
        delete_range(sensor, start_no, end_no)

    elif choice == "3":
        confirm = input("Type YES to confirm CLEAR ALL: ").strip().upper()
        if confirm == "YES":
            clear_all(sensor)
        else:
            print("Cancelled.")

    else:
        print("Invalid choice.")

    try:
        print(f"\nTemplates used now: {sensor.getTemplateCount()} / {sensor.getStorageCapacity()}")
    except:
        pass


if __name__ == "__main__":
    main()
