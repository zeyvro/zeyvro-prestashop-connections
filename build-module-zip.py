# ZEYVRO-BUILD-WRAPPER v1 — delega en _ecosystem/scripts/build-module-zip.py
import subprocess, sys, pathlib

_CENTRAL = pathlib.Path(r"C:\Dev\_ecosystem\scripts\build-module-zip.py")
_MODULE_NAME = pathlib.Path(__file__).resolve().parent.name
sys.exit(subprocess.run([sys.executable, str(_CENTRAL), _MODULE_NAME] + sys.argv[1:]).returncode)
