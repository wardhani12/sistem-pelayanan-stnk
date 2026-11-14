import os
import sys
import ftplib
import ssl

server = os.environ.get('FTP_SERVER', '').strip()
user = os.environ.get('FTP_USERNAME', '').strip()
passwd = os.environ.get('FTP_PASSWORD', '')

if not server or not user or not passwd:
    print("Error: FTP_SERVER, FTP_USERNAME, or FTP_PASSWORD is not set in GitHub Secrets!")
    sys.exit(1)

# Remove protocol if user included ftp:// or http://
server = server.replace('ftp://', '').replace('http://', '').replace('https://', '').split('/')[0]

# List of usernames to try
domain = server.replace('ftp.', '')
user_candidates = [user]
if '@' not in user:
    user_candidates.append(f"{user}@{domain}")
    user_candidates.append(f"{user}@sipelitareksrimpolestabatang.com")

print(f"Connecting to FTP server: {server}...")

ftp_client = None
active_user = None

# 1. Try FTPS (TLS)
for u in user_candidates:
    print(f"Testing FTPS (port 21 TLS) as '{u}'...")
    try:
        ctx = ssl._create_unverified_context()
        ftps = ftplib.FTP_TLS(context=ctx)
        ftps.connect(server, 21, timeout=15)
        ftps.auth()
        ftps.login(u, passwd)
        ftps.prot_p()
        print(f"✓ Berhasil login via FTPS sebagai '{u}'!")
        ftp_client = ftps
        active_user = u
        break
    except Exception as e:
        print(f"  FTPS login gagal untuk '{u}': {e}")

# 2. Try plain FTP if FTPS didn't authenticate
if not ftp_client:
    for u in user_candidates:
        print(f"Testing Plain FTP (port 21) as '{u}'...")
        try:
            ftp = ftplib.FTP(timeout=15)
            ftp.connect(server, 21)
            ftp.login(u, passwd)
            print(f"✓ Berhasil login via Plain FTP sebagai '{u}'!")
            ftp_client = ftp
            active_user = u
            break
        except Exception as e:
            print(f"  Plain FTP login gagal untuk '{u}': {e}")

if not ftp_client:
    print("\n" + "="*60)
    print("❌ SEMUA PERCOBAAN LOGIN FTP GAGAL (Error 530)")
    print("="*60)
    print("Server FTP merespon tetapi menolak login. Penyebabnya adalah:")
    print("1. Password cPanel salah: periksa apakah ada spasi/karakter khusus yang tidak sesuai.")
    print("2. Akun cPanel utama di hosting Anda tidak diberi izin akses FTP langsung.")
    print("="*60)
    sys.exit(1)

print(f"\n🚀 Menuju folder target 'public_html'...")
try:
    ftp_client.cwd('public_html')
except Exception as e:
    print(f"Catatan: Sudah berada di root folder atau public_html: {e}")

IGNORE_DIRS = {'.git', '.github', 'tests', '__pycache__'}
IGNORE_FILES = {'database.sql', 'config.local.php', '.gitignore', 'README.md'}

def upload_directory(local_path):
    for item in sorted(os.listdir(local_path)):
        if item in IGNORE_FILES or item in IGNORE_DIRS:
            continue
        full_path = os.path.join(local_path, item)
        if os.path.isdir(full_path):
            try:
                ftp_client.mkd(item)
            except Exception:
                pass
            ftp_client.cwd(item)
            upload_directory(full_path)
            ftp_client.cwd('..')
        else:
            with open(full_path, 'rb') as f:
                ftp_client.storbinary(f'STOR {item}', f)
                print(f"Uploaded: {os.path.relpath(full_path, '.')}")

print("\n📦 Mengunggah seluruh file proyek ke cPanel...")
upload_directory('.')
ftp_client.quit()
print("\n🎉 SELAMAT! Seluruh file website berhasil dideploy ke cPanel!")

