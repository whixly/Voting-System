import argparse
import sys
import time
from dataclasses import dataclass

import serial
from serial.tools import list_ports


# -----------------------------
# M5Stack Unit Fingerprint UART Protocol (EF01 packets)
# -----------------------------
# Packet basics and command formats are based on the M5Stack Unit-Fingerprint protocol:
# - Header: 0xEF01
# - Address: usually 0xFFFFFFFF
# - Identifier: 0x01 (command), 0x07 (ACK)
# - Length includes: (cmd+params) + checksum(2 bytes)
#
# Key commands:
# - PS_GetImage        0x01
# - PS_GetEnrollImage  0x29
# - PS_GenChar         0x02
# - PS_Search          0x04
# - PS_RegModel        0x05
# - PS_StoreChar       0x06
# - PS_DeletChar       0x0C
# - PS_Empty           0x0D
# - PS_ValidTemplateNum 0x1D
# - PS_HandShake       0x35
# - PS_ActivateModule  0xD4
# - PS_Cancel          0x30
# - PS_AutoEnroll      0x31
# - PS_AutoIdentify    0x32


@dataclass
class Packet:
    addr: int
    pid: int
    length: int
    data: bytes  # excludes checksum (already removed)


class M5FingerUnit:
    HEADER = b"\xEF\x01"
    DEFAULT_ADDR = 0xFFFFFFFF

    PID_COMMAND = 0x01
    PID_ACK = 0x07

    # Commands
    CMD_GET_IMAGE = 0x01
    CMD_GET_ENROLL_IMAGE = 0x29
    CMD_GEN_CHAR = 0x02
    CMD_SEARCH = 0x04
    CMD_REG_MODEL = 0x05
    CMD_STORE_CHAR = 0x06
    CMD_DELETE_CHAR = 0x0C
    CMD_EMPTY = 0x0D
    CMD_VALID_TEMPLATE_NUM = 0x1D
    CMD_HANDSHAKE = 0x35
    CMD_ACTIVATE = 0xD4

    CMD_CANCEL = 0x30
    CMD_AUTO_ENROLL = 0x31
    CMD_AUTO_IDENTIFY = 0x32

    # Confirmation codes (partial, most common)
    CONFIRM_MSG = {
        0x00: "OK / Success",
        0x01: "Packet reception error",
        0x02: "No finger detected",
        0x03: "Failed to capture image",
        0x06: "Image too messy to generate features",
        0x07: "Too few feature points",
        0x08: "Fingerprint mismatch",
        0x09: "No match found",
        0x0A: "Merge failed",
        0x0B: "ID out of range",
        0x10: "Delete failed",
        0x11: "Clear database failed",
        0x18: "Flash read/write error",
        0x1F: "Database full",
        0x22: "Template already exists (AutoEnroll)",
        0x23: "Template empty / does not exist (AutoIdentify)",
        0x24: "Database empty (AutoIdentify)",
        0x26: "Timeout",
        0x27: "Fingerprint already registered",
        0x3B: "Poor template quality",
        0xFE: "Module not activated (needs Activate)",
    }

    def __init__(self, ser: serial.Serial, addr: int = DEFAULT_ADDR):
        self.ser = ser
        self.addr = addr

    @staticmethod
    def _u16(v: int) -> bytes:
        return int(v).to_bytes(2, "big", signed=False)

    @staticmethod
    def _readable_confirm(code: int) -> str:
        return M5FingerUnit.CONFIRM_MSG.get(code, f"Unknown code 0x{code:02X}")

    def _checksum(self, pid: int, length: int, data: bytes) -> int:
        # checksum = pid + length_hi + length_lo + sum(data bytes)
        return (pid + (length >> 8) + (length & 0xFF) + sum(data)) & 0xFFFF

    def _build_command_packet(self, cmd: int, params: bytes = b"") -> bytes:
        payload = bytes([cmd]) + params
        length = len(payload) + 2  # include checksum itself
        chk = self._checksum(self.PID_COMMAND, length, payload)

        return (
            self.HEADER
            + self.addr.to_bytes(4, "big")
            + bytes([self.PID_COMMAND])
            + length.to_bytes(2, "big")
            + payload
            + chk.to_bytes(2, "big")
        )

    def _read_exact(self, n: int, timeout_s: float) -> bytes:
        deadline = time.time() + timeout_s
        out = bytearray()
        while len(out) < n and time.time() < deadline:
            chunk = self.ser.read(n - len(out))
            if chunk:
                out.extend(chunk)
            else:
                time.sleep(0.005)
        if len(out) != n:
            raise TimeoutError(f"Timeout reading {n} bytes (got {len(out)})")
        return bytes(out)

    def read_packet(self, timeout_s: float = 2.0) -> Packet:
        # Find header EF01 in stream
        deadline = time.time() + timeout_s
        window = bytearray()

        while time.time() < deadline:
            b = self.ser.read(1)
            if not b:
                continue
            window.extend(b)
            if len(window) > 2:
                window = window[-2:]

            if bytes(window) == self.HEADER:
                # read addr(4) + pid(1) + len(2)
                rest = self._read_exact(7, timeout_s)
                addr = int.from_bytes(rest[0:4], "big")
                pid = rest[4]
                length = int.from_bytes(rest[5:7], "big")

                payload_with_chk = self._read_exact(length, timeout_s)
                data = payload_with_chk[:-2]
                recv_chk = int.from_bytes(payload_with_chk[-2:], "big")

                calc_chk = self._checksum(pid, length, data)
                if recv_chk != calc_chk:
                    raise ValueError(
                        f"Checksum mismatch: got 0x{recv_chk:04X}, expected 0x{calc_chk:04X}"
                    )

                return Packet(addr=addr, pid=pid, length=length, data=data)

        raise TimeoutError("No EF01 header received (check wiring/baud/power).")

    def cmd_ack(self, cmd: int, params: bytes = b"", timeout_s: float = 2.0) -> Packet:
        self.ser.reset_input_buffer()
        pkt = self._build_command_packet(cmd, params)
        self.ser.write(pkt)
        resp = self.read_packet(timeout_s=timeout_s)
        if resp.pid != self.PID_ACK:
            raise ValueError(f"Unexpected packet identifier 0x{resp.pid:02X}")
        return resp

    # -----------------------------
    # Basic operations
    # -----------------------------
    def handshake(self) -> int:
        resp = self.cmd_ack(self.CMD_HANDSHAKE, timeout_s=2.0)
        return resp.data[0]

    def activate(self) -> int:
        # Needed if device returns 0xFE
        resp = self.cmd_ack(self.CMD_ACTIVATE, timeout_s=2.0)
        return resp.data[0]

    def valid_template_count(self) -> int:
        # Response includes: confirm(1) + count(2)
        resp = self.cmd_ack(self.CMD_VALID_TEMPLATE_NUM, timeout_s=2.0)
        confirm = resp.data[0]
        if confirm != 0x00:
            raise RuntimeError(f"ValidTemplateNum failed: {self._readable_confirm(confirm)}")
        if len(resp.data) < 3:
            raise RuntimeError("Unexpected response length for template count.")
        return int.from_bytes(resp.data[1:3], "big")

    def delete_id(self, page_id: int, n: int = 1) -> int:
        params = self._u16(page_id) + self._u16(n)
        resp = self.cmd_ack(self.CMD_DELETE_CHAR, params, timeout_s=2.0)
        return resp.data[0]

    def empty_db(self) -> int:
        resp = self.cmd_ack(self.CMD_EMPTY, timeout_s=3.0)
        return resp.data[0]

    # -----------------------------
    # Manual enroll + identify
    # -----------------------------
    def get_enroll_image(self) -> int:
        resp = self.cmd_ack(self.CMD_GET_ENROLL_IMAGE, timeout_s=2.0)
        return resp.data[0]

    def get_image(self) -> int:
        resp = self.cmd_ack(self.CMD_GET_IMAGE, timeout_s=2.0)
        return resp.data[0]

    def gen_char(self, buffer_id: int = 1) -> int:
        resp = self.cmd_ack(self.CMD_GEN_CHAR, bytes([buffer_id]), timeout_s=2.0)
        return resp.data[0]

    def reg_model(self) -> int:
        resp = self.cmd_ack(self.CMD_REG_MODEL, timeout_s=2.0)
        return resp.data[0]

    def store_char(self, buffer_id: int, page_id: int) -> int:
        params = bytes([buffer_id]) + self._u16(page_id)
        resp = self.cmd_ack(self.CMD_STORE_CHAR, params, timeout_s=2.0)
        return resp.data[0]

    def search(self, buffer_id: int = 1, start_page: int = 0, page_num: int = 200) -> tuple[int, int, int]:
        # Response: confirm(1) + page_id(2) + score(2)
        params = bytes([buffer_id]) + self._u16(start_page) + self._u16(page_num)
        resp = self.cmd_ack(self.CMD_SEARCH, params, timeout_s=2.0)
        confirm = resp.data[0]
        if len(resp.data) < 5:
            return confirm, 0, 0
        pid = int.from_bytes(resp.data[1:3], "big")
        score = int.from_bytes(resp.data[3:5], "big")
        return confirm, pid, score

    def manual_enroll(self, page_id: int, tries_per_step: int = 40) -> int:
        """
        Typical flow:
          1) GetEnrollImage + GenChar(buffer 1)
          2) GetEnrollImage + GenChar(buffer 2)
          3) RegModel
          4) StoreChar(buffer 1, page_id)
        """
        print("\n[Manual Enroll] Place finger on sensor...")

        # Step 1
        for _ in range(tries_per_step):
            c = self.get_enroll_image()
            if c == 0x00:
                break
            if c != 0x02:
                print("  GetEnrollImage:", self._readable_confirm(c))
            time.sleep(0.15)
        else:
            return 0x26  # timeout-like

        c = self.gen_char(1)
        if c != 0x00:
            return c

        print("[Manual Enroll] Lift finger, then place the SAME finger again...")

        # Step 2
        time.sleep(1.0)
        for _ in range(tries_per_step):
            c = self.get_enroll_image()
            if c == 0x00:
                break
            if c != 0x02:
                print("  GetEnrollImage:", self._readable_confirm(c))
            time.sleep(0.15)
        else:
            return 0x26

        c = self.gen_char(2)
        if c != 0x00:
            return c

        # Step 3
        c = self.reg_model()
        if c != 0x00:
            return c

        # Step 4
        c = self.store_char(1, page_id)
        return c

    def manual_identify(self, start_page: int = 0, page_num: int = 200, tries: int = 50) -> tuple[int, int, int]:
        """
        Typical flow:
          1) GetImage
          2) GenChar(buffer 1)
          3) Search
        Returns: (confirm_code, matched_id, score)
        """
        print("\n[Manual Identify] Place finger on sensor...")

        for _ in range(tries):
            c = self.get_image()
            if c == 0x00:
                break
            if c != 0x02:
                print("  GetImage:", self._readable_confirm(c))
            time.sleep(0.15)
        else:
            return 0x26, 0, 0

        c = self.gen_char(1)
        if c != 0x00:
            return c, 0, 0

        confirm, pid, score = self.search(1, start_page, page_num)
        return confirm, pid, score

    # -----------------------------
    # Auto enroll + auto identify
    # -----------------------------
    def cancel(self) -> int:
        resp = self.cmd_ack(self.CMD_CANCEL, timeout_s=2.0)
        return resp.data[0]

    def auto_enroll(self, page_id: int, entry_times: int = 2, allow_overwrite: bool = True,
                    forbid_duplicates: bool = False, require_lift: bool = True, status_updates: bool = True,
                    overall_timeout_s: float = 60.0) -> int:
        """
        Uses PS_AutoEnroll (0x31) for one-stop registration.
        The module may return progress packets (key steps) when status_updates=True.
        """
        param = 0x0000
        # bit2: 0=return key status, 1=no status
        if not status_updates:
            param |= (1 << 2)
        # bit3: allow overwrite
        if allow_overwrite:
            param |= (1 << 3)
        # bit4: 0=allowed repeated registration, 1=not allowed
        if forbid_duplicates:
            param |= (1 << 4)
        # bit5: 0=require lift finger, 1=no lift required
        if not require_lift:
            param |= (1 << 5)

        params = self._u16(page_id) + bytes([entry_times]) + self._u16(param)

        self.ser.reset_input_buffer()
        self.ser.write(self._build_command_packet(self.CMD_AUTO_ENROLL, params))

        # Read until stage indicates final storage (para1=0x06, para2=0xF2) or timeout
        t0 = time.time()
        final_confirm = 0x26
        while time.time() - t0 < overall_timeout_s:
            pkt = self.read_packet(timeout_s=5.0)
            if pkt.pid != self.PID_ACK or len(pkt.data) < 3:
                continue

            confirm = pkt.data[0]
            stage = pkt.data[1]
            stage2 = pkt.data[2]

            # Print progress
            if status_updates:
                print(f"  AutoEnroll: confirm=0x{confirm:02X} ({self._readable_confirm(confirm)}), "
                      f"stage=0x{stage:02X}, stage2=0x{stage2:02X}")

            # Final stage
            if stage == 0x06 and stage2 == 0xF2:
                final_confirm = confirm
                return final_confirm

            # If command rejects immediately, return
            if stage == 0x00 and stage2 == 0x00 and confirm in (0x0B, 0x22, 0x25, 0x1F, 0x31):
                return confirm

        return final_confirm

    def auto_identify(self, security_level: int = 1, target_id: int = 0xFFFF,
                      status_updates: bool = True, overall_timeout_s: float = 25.0) -> tuple[int, int, int]:
        """
        Uses PS_AutoIdentify (0x32).
        If target_id=0xFFFF => 1:N search.
        Returns: (confirm_code, matched_id, score)
        """
        param = 0x0000
        if not status_updates:
            param |= (1 << 2)

        params = bytes([security_level & 0xFF]) + self._u16(target_id) + self._u16(param)

        self.ser.reset_input_buffer()
        self.ser.write(self._build_command_packet(self.CMD_AUTO_IDENTIFY, params))

        t0 = time.time()
        last_confirm, last_id, last_score = 0x26, 0, 0

        while time.time() - t0 < overall_timeout_s:
            pkt = self.read_packet(timeout_s=5.0)
            if pkt.pid != self.PID_ACK or len(pkt.data) < 6:
                continue

            confirm = pkt.data[0]
            stage = pkt.data[1]
            matched_id = int.from_bytes(pkt.data[2:4], "big")
            score = int.from_bytes(pkt.data[4:6], "big")

            last_confirm, last_id, last_score = confirm, matched_id, score

            if status_updates:
                print(f"  AutoIdentify: confirm=0x{confirm:02X} ({self._readable_confirm(confirm)}), "
                      f"stage=0x{stage:02X}, id={matched_id}, score={score}")

            # Final stage is typically stage=0x05 (comparison/search result)
            if stage == 0x05:
                return confirm, matched_id, score

            # If immediate fail / database empty etc.
            if stage == 0x00 and confirm in (0x24, 0x23, 0x0B, 0x31):
                return confirm, 0, 0

        return last_confirm, last_id, last_score


def pick_working_baud(port: str, baud_candidates=(19200, 115200)) -> int:
    """
    Some M5Stack Finger Units are sold as 19200 baud by default,
    but the protocol documents also mention 115200 for some firmware variants.
    This tries both using HandShake (0x35).
    """
    for b in baud_candidates:
        try:
            with serial.Serial(port, b, timeout=0.2) as ser:
                dev = M5FingerUnit(ser)
                code = dev.handshake()
                if code == 0x00:
                    return b
        except Exception:
            pass
    return 0


def print_ports():
    print("Available serial ports:")
    for p in list_ports.comports():
        print(f"  {p.device:15}  {p.description}")


def main():
    parser = argparse.ArgumentParser(
        description="M5Stack Finger Unit via CP2102 (USB-UART) - Enroll / Identify / Delete"
    )
    parser.add_argument("--list", action="store_true", help="List available COM/tty ports")
    parser.add_argument("--port", help="Serial port (ex: COM5, /dev/ttyUSB0)")
    parser.add_argument("--baud", type=int, default=0, help="Baud rate (0 = auto-detect 19200/115200)")

    sub = parser.add_subparsers(dest="cmd", required=False)

    sub.add_parser("count", help="Read number of stored templates")

    p_enroll = sub.add_parser("enroll", help="Enroll a fingerprint (AUTO by default)")
    p_enroll.add_argument("--id", type=int, required=True, help="Template/Page ID (e.g., 1..200)")
    p_enroll.add_argument("--times", type=int, default=2, help="Entry times (auto enroll)")
    p_enroll.add_argument("--manual", action="store_true", help="Use manual enroll flow instead of auto")

    p_ident = sub.add_parser("identify", help="Identify fingerprint (AUTO by default)")
    p_ident.add_argument("--manual", action="store_true", help="Use manual identify flow instead of auto")

    p_del = sub.add_parser("delete", help="Delete a template by ID")
    p_del.add_argument("--id", type=int, required=True, help="Template/Page ID to delete")

    sub.add_parser("empty", help="Clear all templates in the database")

    args = parser.parse_args()

    if args.list:
        print_ports()
        return

    if not args.port:
        print("ERROR: Please specify --port (use --list to see available ports).")
        sys.exit(1)

    baud = args.baud
    if baud == 0:
        baud = pick_working_baud(args.port)
        if baud == 0:
            print("ERROR: Could not handshake at 19200 or 115200.")
            print("Check wiring (TX/RX swap), power (5V), and port name.")
            sys.exit(2)

    print(f"Using port={args.port}, baud={baud}")

    with serial.Serial(args.port, baud, timeout=0.25) as ser:
        dev = M5FingerUnit(ser)

        # Try handshake
        h = dev.handshake()
        print("Handshake:", f"0x{h:02X}", "-", dev._readable_confirm(h))

        # If not activated, activate
        if h == 0xFE:
            a = dev.activate()
            print("Activate:", f"0x{a:02X}", "-", dev._readable_confirm(a))

        # Default command if none provided
        if not args.cmd:
            print("\nNo command given. Examples:")
            print("  python m5_finger_cp2102.py --port COM5 count")
            print("  python m5_finger_cp2102.py --port COM5 enroll --id 1")
            print("  python m5_finger_cp2102.py --port COM5 identify")
            print("  python m5_finger_cp2102.py --port COM5 delete --id 1")
            return

        if args.cmd == "count":
            try:
                n = dev.valid_template_count()
                print("Valid templates:", n)
            except Exception as e:
                print("Count error:", e)

        elif args.cmd == "empty":
            code = dev.empty_db()
            print("Empty DB:", f"0x{code:02X}", "-", dev._readable_confirm(code))

        elif args.cmd == "delete":
            code = dev.delete_id(args.id, 1)
            print("Delete:", f"0x{code:02X}", "-", dev._readable_confirm(code))

        elif args.cmd == "enroll":
            if args.manual:
                code = dev.manual_enroll(args.id)
                print("Manual Enroll Result:", f"0x{code:02X}", "-", dev._readable_confirm(code))
            else:
                print("\n[Auto Enroll] Place finger when prompted by sensor...")
                code = dev.auto_enroll(
                    page_id=args.id,
                    entry_times=args.times,
                    allow_overwrite=True,
                    forbid_duplicates=False,
                    require_lift=True,
                    status_updates=True,
                    overall_timeout_s=90.0,
                )
                print("Auto Enroll Result:", f"0x{code:02X}", "-", dev._readable_confirm(code))

        elif args.cmd == "identify":
            if args.manual:
                confirm, pid, score = dev.manual_identify(start_page=0, page_num=200)
                print("Manual Identify:", f"0x{confirm:02X}", "-", dev._readable_confirm(confirm))
                if confirm == 0x00:
                    print(f"Matched ID={pid}, Score={score}")
            else:
                print("\n[Auto Identify] Place finger on sensor...")
                confirm, pid, score = dev.auto_identify(
                    security_level=1,
                    target_id=0xFFFF,   # 1:N search
                    status_updates=True,
                    overall_timeout_s=25.0,
                )
                print("Auto Identify:", f"0x{confirm:02X}", "-", dev._readable_confirm(confirm))
                if confirm == 0x00:
                    print(f"Matched ID={pid}, Score={score}")


if __name__ == "__main__":
    main()
