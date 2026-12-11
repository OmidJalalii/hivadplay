using System;
using System.IO;
using System.Runtime.InteropServices;
using System.Text;

// Read-only inspection; unsupported layouts or access failures fail closed.
public static class HivadProcessDirectory {
    [DllImport("kernel32.dll", SetLastError=true)]
    private static extern IntPtr OpenProcess(uint access, bool inherit, int pid);
    [DllImport("kernel32.dll")]
    private static extern bool CloseHandle(IntPtr handle);
    [DllImport("kernel32.dll", SetLastError=true)]
    private static extern bool ReadProcessMemory(IntPtr handle, IntPtr address, byte[] data, UIntPtr size, out UIntPtr read);
    [DllImport("ntdll.dll")]
    private static extern int NtQueryInformationProcess(IntPtr handle, int info, IntPtr buffer, int size, out int returned);
    [DllImport("kernel32.dll", SetLastError=true)]
    private static extern bool IsWow64Process(IntPtr handle, out bool wow64);
    private static byte[] Read(IntPtr h, long address, int size) {
        if (address <= 0 || size <= 0 || size > 32768) throw new IOException();
        byte[] b = new byte[size]; UIntPtr n;
        if (!ReadProcessMemory(h, new IntPtr(address), b, (UIntPtr)(uint)size, out n) || n.ToUInt64() != (ulong)size) throw new IOException();
        return b;
    }
    private static long Pointer(byte[] b, int offset, int width) {
        return width == 4 ? (long)BitConverter.ToUInt32(b, offset) : BitConverter.ToInt64(b, offset);
    }
    public static string Get(int pid) {
        if (Environment.Is64BitOperatingSystem && !Environment.Is64BitProcess) return null;
        IntPtr h = OpenProcess(0x0410, false, pid);
        if (h == IntPtr.Zero) return null;
        IntPtr buf = IntPtr.Zero;
        try {
            bool wow;
            if (!IsWow64Process(h, out wow)) return null;
            int width = wow ? 4 : IntPtr.Size;
            int size = 6 * IntPtr.Size, returned;
            buf = Marshal.AllocHGlobal(size);
            long peb;
            if (wow && IntPtr.Size == 8) {
                if (NtQueryInformationProcess(h, 26, buf, IntPtr.Size, out returned) != 0) return null;
                peb = Marshal.ReadIntPtr(buf).ToInt64();
            } else {
                if (NtQueryInformationProcess(h, 0, buf, size, out returned) != 0) return null;
                peb = Marshal.ReadIntPtr(buf, IntPtr.Size).ToInt64();
            }
            long pp = Pointer(Read(h, peb + (width == 8 ? 0x20 : 0x10), width), 0, width);
            byte[] us = Read(h, pp + (width == 8 ? 0x38 : 0x24), width == 8 ? 16 : 8);
            int length = BitConverter.ToUInt16(us, 0), max = BitConverter.ToUInt16(us, 2);
            if (length == 0 || length > max || length > 32766 || length % 2 != 0) return null;
            long address = Pointer(us, width == 8 ? 8 : 4, width);
            string path = Encoding.Unicode.GetString(Read(h, address, length));
            if (path.IndexOf('\0') >= 0 || path.Length < 3 || path[1] != ':' || (path[2] != '\\' && path[2] != '/')) return null;
            return Path.GetFullPath(path);
        } catch { return null; }
        finally { if (buf != IntPtr.Zero) Marshal.FreeHGlobal(buf); CloseHandle(h); }
    }
}
