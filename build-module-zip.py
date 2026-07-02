"""
Genera _dist/zeyvro_connections-<VERSION>.zip y lo copia a produccion global.
Sigue REGLAS-DURAS §12-bis: date_time mtime real, normaliza CRLF->LF, SHA256 dual.
"""
import os, zipfile, pathlib, shutil, hashlib, sys, time, subprocess

REPO_ROOT = pathlib.Path(__file__).resolve().parent
VERSION   = "1.1.5"
OUT_DIR   = REPO_ROOT / "_dist"
PROD_DIR  = pathlib.Path(r"C:\Dev\zeyvro\_dist\produccion\free\zeyvro_connections")
OUT_ZIP   = OUT_DIR / f"zeyvro_connections-{VERSION}.zip"
PROD_ZIP  = PROD_DIR / f"zeyvro_connections-{VERSION}.zip"
ZIP_ROOT  = "zeyvro_connections"

EXCLUDE_DIRS = {
    ".git", "_dist", ".claude", ".cursor", ".vscode", "_docs",
    "node_modules", "vendor", ".phpstan", ".github", "scripts",
}

EXCLUDE_ROOT_FILES = {
    "composer.json", "composer.lock",
    "phpstan.neon", "phpstan.neon.dist",
    "CHANGELOG.md", "README.md", "SECURITY.md",
    "CLAUDE.md", ".gitignore", ".gitattributes",
    ".php-cs-fixer.dist.php", ".php-cs-fixer.cache",
    "build-module-zip.py", "verify-module-build.py",
    "config_es.xml",
}

EXCLUDE_SUFFIXES = {".template", ".bak", ".orig"}

TEXT_EXT = {".php", ".js", ".css", ".tpl", ".xml", ".json", ".md", ".txt"}

OUT_DIR.mkdir(exist_ok=True)
PROD_DIR.mkdir(parents=True, exist_ok=True)


def sha256(p: pathlib.Path) -> str:
    h = hashlib.sha256()
    with p.open("rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def add_file(zf, src: pathlib.Path, arc: str):
    data = src.read_bytes()
    if src.suffix.lower() in TEXT_EXT:
        data = data.replace(b"\r\n", b"\n").replace(b"\r", b"\n")
    dt = time.localtime(src.stat().st_mtime)[:6]
    zi = zipfile.ZipInfo(arc, date_time=dt)
    zi.compress_type = zipfile.ZIP_DEFLATED
    zi.external_attr = 0o644 << 16
    zf.writestr(zi, data)


added = 0
with zipfile.ZipFile(OUT_ZIP, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
    for dirpath, dirnames, filenames in os.walk(REPO_ROOT):
        dp = pathlib.Path(dirpath)
        rel = dp.relative_to(REPO_ROOT)

        dirnames[:] = [d for d in dirnames if d.lower() not in EXCLUDE_DIRS]

        for fname in sorted(filenames):
            if rel == pathlib.Path(".") and fname in EXCLUDE_ROOT_FILES:
                continue
            fp = dp / fname
            if fp.suffix.lower() in EXCLUDE_SUFFIXES:
                continue
            arc = ZIP_ROOT + "/" + str(rel / fname).replace("\\", "/")
            add_file(zf, fp, arc)
            added += 1

# Verify
err = zipfile.ZipFile(OUT_ZIP).testzip()
if err:
    print(f"ERROR ZIP corrupto: {err}", file=sys.stderr)
    sys.exit(1)

# ── Gate: verify-module-build.py (ENFORCEMENT 2026-07-02) ────────────────────
_VERIFY_GATE = pathlib.Path(r"C:\Dev\_ecosystem\scripts\verify-module-build.py")
if _VERIFY_GATE.exists():
    print(f"[verify-gate] Ejecutando puerta checks 1-37 sobre {OUT_ZIP.name}...")
    _gate_r = subprocess.run([sys.executable, str(_VERIFY_GATE), str(OUT_ZIP), "sale", ZIP_ROOT, VERSION])
    if _gate_r.returncode != 0:
        try:
            OUT_ZIP.unlink()
        except OSError:
            pass
        print(f"ERROR: verify-module-build.py ROJO — ZIP ELIMINADO. Corregir los fallos.", file=sys.stderr)
        sys.exit(1)
    print("[verify-gate] VERDE — todos los checks OK")
else:
    print(f"WARNING: verify-gate no encontrado en {_VERIFY_GATE} — puerta omitida", file=sys.stderr)

shutil.copy2(OUT_ZIP, PROD_ZIP)
err2 = zipfile.ZipFile(PROD_ZIP).testzip()
if err2:
    print(f"ERROR ZIP produccion corrupto: {err2}", file=sys.stderr)
    sys.exit(1)

sha_mod  = sha256(OUT_ZIP)
sha_prod = sha256(PROD_ZIP)
if sha_mod != sha_prod:
    print(f"ERROR SHA mismatch:\n  mod:  {sha_mod}\n  prod: {sha_prod}", file=sys.stderr)
    sys.exit(1)

print(f"ZIP: {OUT_ZIP.name}  ({OUT_ZIP.stat().st_size // 1024} KB)  {added} archivos")
print(f"SHA256: {sha_prod}")
