import serial
import time

class ThermalPrinter:
    def __init__(self, port, baudrate=115200, timeout=2):
        """
        Connects to the thermal printer via Serial.
        """
        self.ser = serial.Serial(port, baudrate=baudrate, timeout=timeout)
        time.sleep(0.2)  # Allow connection to settle
        self.reset()

    def send_raw(self, data):
        """Sends raw bytes to the printer."""
        if isinstance(data, str):
            # CP437 is the standard encoding for thermal printers
            data = data.encode('cp437', errors='replace') 
        self.ser.write(data)

    def reset(self):
        """Resets printer to default state."""
        self.send_raw(b'\x1b\x40')

    def text(self, text_str, new_line=True):
        """Prints text (auto-encodes to bytes)."""
        self.send_raw(text_str)
        if new_line:
            self.send_raw(b'\n')

    def set_align(self, align='left'):
        """
        Sets text alignment.
        Options: 'left', 'center', 'right'
        """
        if align == 'center':
            self.send_raw(b'\x1b\x61\x01')
        elif align == 'right':
            self.send_raw(b'\x1b\x61\x02')
        else:
            self.send_raw(b'\x1b\x61\x00') # Default left

    def set_style(self, bold=False, double_height=False, double_width=False):
        """
        Sets text styles using ESC ! (Select print mode).
        """
        # Base byte is 0. 
        # Bit 3 (8) = Bold
        # Bit 4 (16) = Double Height
        # Bit 5 (32) = Double Width
        mode = 0
        if bold: mode += 8
        if double_height: mode += 16
        if double_width: mode += 32
        
        self.send_raw(b'\x1b\x21' + bytes([mode]))

    def feed(self, lines=1):
        """Feeds paper by N lines."""
        self.send_raw(b'\x1b\x64' + bytes([lines]))

    def cut(self):
        """Cuts the paper (GS V)."""
        self.feed(3)  # Feed slightly so cut doesn't clip text
        self.send_raw(b'\x1d\x56\x00')

    def close(self):
        self.ser.close()


# ==========================================
# MAIN EXECUTION
# ==========================================
if __name__ == "__main__":
    # REPLACE THIS with your specific port found in the previous step
    # Mac/Linux example: "/dev/tty.usbserial-110"
    # Windows example: "COM3"
    PORT_NAME = "/dev/cu.usbserial-795A12F116" 
    
    try:
        print(f"Connecting to {PORT_NAME}...")
        p = ThermalPrinter(PORT_NAME, baudrate=115200)

        # 1. Title (Centered, Double Size, Bold)
        p.set_align('center')
        p.set_style(bold=True, double_width=True, double_height=True)
        p.text("MY SHOP")
        
        # 2. Reset style for normal text
        p.set_style(bold=False) 
        p.text("Official Receipt")
        p.feed(1)

        # 3. Left aligned item list
        p.set_align('left')
        p.text("Item A ................. $10.00")
        p.text("Item B ................. $ 5.50")
        
        # 4. Bold Total
        p.feed(1)
        p.set_style(bold=True)
        p.set_align('right')
        p.text("TOTAL: $15.50")

        # 5. Footer
        p.feed(1)
        p.set_align('center')
        p.set_style(bold=False) # Reset normal
        p.text("Thank you for visiting!")
        p.text("www.example.com")

        # 6. Finish
        p.cut()
        p.close()
        print("✅ Print job complete.")

    except serial.SerialException as e:
        print(f"❌ Error: Could not open port {PORT_NAME}.")
        print("Check if the printer is plugged in and the port name is correct.")
    except Exception as e:
        print(f"❌ Error: {e}")