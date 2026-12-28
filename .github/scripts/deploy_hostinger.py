#!/usr/bin/env python3
"""Upload the Ideal School site to Hostinger over FTPS."""

from __future__ import annotations

import os
import socket
import ssl
import sys
import traceback
from ftplib import FTP, FTP_TLS, error_perm, error_reply
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
SKIP_DIR_NAMES = {".git", ".github"}
SKIP_FILE_NAMES = {
    ".gitignore",
    ".gitattributes",
    ".editorconfig",
    "AGENTS.md",
    "CLAUDE.md",
    "README.md",
    "router.php",
    "serve.ps1",
}
SKIP_RELATIVE_PATHS = {"config/db.php"}


class ReusedFTP_TLS(FTP_TLS):
    """Hostinger FTPS needs the TLS session reused on data connections."""

    def ntransfercmd(self, cmd, rest=None):
        # Wrap the data socket once, and reuse the control-channel TLS session.
        conn, size = FTP.ntransfercmd(self, cmd, rest)
        if self._prot_p:
            conn = self.context.wrap_socket(
                conn,
                server_hostname=self.host,
                session=self.sock.session,
            )
        return conn, size


def notice(message: str) -> None:
    compact = " ".join(message.split())
    print(f"::notice::{compact[:900]}")
    print(message)


def connect() -> ReusedFTP_TLS:
    host = os.environ["FTP_SERVER"]
    user = os.environ["FTP_USERNAME"]
    password = os.environ["FTP_PASSWORD"]
    context = ssl.create_default_context()
    context.check_hostname = False
    context.verify_mode = ssl.CERT_NONE
    ftp = ReusedFTP_TLS(context=context, timeout=180)
    ftp.af = socket.AF_INET
    print("Connecting to Hostinger FTPS")
    ftp.connect(host, 21)
    print("Starting TLS")
    ftp.auth()
    print("Logging in")
    ftp.login(user, password)
    print("Protecting the data channel")
    ftp.prot_p()
    ftp.set_pasv(True)
    ftp.voidcmd("TYPE I")
    print("Connected. Login folder:", ftp.pwd())
    notice("Connected to Hostinger FTPS.")
    return ftp


def close_quietly(ftp: ReusedFTP_TLS | None) -> None:
    if ftp is None:
        return
    try:
        ftp.quit()
    except Exception:
        try:
            ftp.close()
        except Exception:
            pass


def list_names(ftp: ReusedFTP_TLS) -> set[str]:
    names: set[str] = set()
    try:
        raw_names = ftp.nlst()
    except (error_reply, error_perm, OSError) as exc:
        print("NLST listing failed:", exc)
        lines: list[str] = []
        ftp.retrlines("LIST", lines.append)
        raw_names = []
        for line in lines:
            parts = line.split(maxsplit=8)
            if len(parts) >= 9:
                raw_names.append(parts[8])
    for raw_name in raw_names:
        name = raw_name.rstrip("/").split("/")[-1]
        if name not in {".", "..", ""}:
            names.add(name)
    return names


def is_dir(ftp: ReusedFTP_TLS, name: str) -> bool:
    here = ftp.pwd()
    try:
        ftp.cwd(name)
        return True
    except error_perm:
        return False
    finally:
        ftp.cwd(here)


def folder_looks_like_site(names: set[str]) -> bool:
    return bool({"index.php", "website", "admin", "lib"} & names)


def choose_web_root(ftp: ReusedFTP_TLS) -> str:
    start = ftp.pwd()
    notice("Listing the FTP login folder.")
    root_names = list_names(ftp)
    notice(f"FTP login folder: {start}")
    notice("FTP root entries: " + ", ".join(sorted(root_names)))

    if "public_html" in root_names and is_dir(ftp, "public_html"):
        ftp.cwd("public_html")
        public_names = list_names(ftp)
        notice("public_html entries: " + ", ".join(sorted(public_names)))
        if folder_looks_like_site(public_names) or not public_names:
            web_root = ftp.pwd()
            notice("Deploying into public_html.")
            return web_root
        ftp.cwd(start)

    if "domains" in root_names and is_dir(ftp, "domains"):
        ftp.cwd("domains")
        domain_names = sorted(list_names(ftp))
        notice("domains entries: " + ", ".join(domain_names))
        preferred = [name for name in domain_names if "idealems" in name.lower()]
        candidates = preferred + [name for name in domain_names if name not in preferred]
        for domain_name in candidates:
            if not is_dir(ftp, domain_name):
                continue
            ftp.cwd(domain_name)
            domain_entries = list_names(ftp)
            notice(f"{domain_name} entries: " + ", ".join(sorted(domain_entries)))
            if "public_html" in domain_entries and is_dir(ftp, "public_html"):
                ftp.cwd("public_html")
                public_names = list_names(ftp)
                notice(f"{domain_name}/public_html entries: " + ", ".join(sorted(public_names)))
                web_root = ftp.pwd()
                notice(f"Deploying into domains/{domain_name}/public_html.")
                return web_root
            ftp.cwd("..")
        ftp.cwd(start)

    if folder_looks_like_site(root_names) and "domains" not in root_names:
        notice("Deploying into the FTP login folder.")
        return start

    raise SystemExit("Could not find the Hostinger public_html folder for idealems.in.")


def should_skip(relative: Path) -> bool:
    posix = relative.as_posix()
    if posix in SKIP_RELATIVE_PATHS:
        return True
    if relative.name in SKIP_FILE_NAMES:
        return True
    return any(part in SKIP_DIR_NAMES for part in relative.parts)


def ensure_remote_dir(ftp: ReusedFTP_TLS, web_root: str, relative_dir: str) -> None:
    ftp.cwd(web_root)
    if not relative_dir or relative_dir == ".":
        return
    for part in relative_dir.split("/"):
        if not part:
            continue
        try:
            ftp.cwd(part)
        except error_perm:
            ftp.mkd(part)
            ftp.cwd(part)


def upload_tree(ftp: ReusedFTP_TLS, web_root: str) -> tuple[int, int]:
    uploaded = 0
    skipped = 0
    for dirpath, dirnames, filenames in os.walk(ROOT):
        current = Path(dirpath)
        relative_dir = current.relative_to(ROOT)
        dirnames[:] = [
            name
            for name in dirnames
            if name not in SKIP_DIR_NAMES and not should_skip(relative_dir / name)
        ]
        remote_dir = "" if relative_dir.as_posix() == "." else relative_dir.as_posix()
        ensure_remote_dir(ftp, web_root, remote_dir)
        for filename in filenames:
            relative = relative_dir / filename if remote_dir else Path(filename)
            if should_skip(relative):
                skipped += 1
                continue
            local_file = current / filename
            with local_file.open("rb") as handle:
                ftp.storbinary(f"STOR {filename}", handle)
            uploaded += 1
            print(f"uploaded {relative.as_posix()}")
    return uploaded, skipped


def verify(ftp: ReusedFTP_TLS, web_root: str) -> None:
    ftp.cwd(web_root)
    names = list_names(ftp)
    missing = [name for name in ("index.php", "lib", "admin", "website", "config") if name not in names]
    if missing:
        raise SystemExit("Deploy finished, but these required paths are missing: " + ", ".join(missing))
    if not is_dir(ftp, "lib"):
        raise SystemExit("Deploy finished, but lib is not a folder on the server.")
    ftp.cwd("config")
    config_names = list_names(ftp)
    if "db.php" not in config_names:
        raise SystemExit("Live config/db.php is missing after deploy.")
    notice("Verified index.php, lib, admin, website, and live config/db.php.")


def deploy_once() -> None:
    ftp = connect()
    try:
        web_root = choose_web_root(ftp)
        uploaded, skipped = upload_tree(ftp, web_root)
        notice(f"Uploaded {uploaded} files and skipped {skipped} excluded files.")
        verify(ftp, web_root)
    finally:
        close_quietly(ftp)


def main() -> int:
    try:
        deploy_once()
    except (error_reply, OSError) as first_error:
        print("First FTPS attempt failed:", first_error)
        print("Retrying with a fresh FTPS connection")
        deploy_once()
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except SystemExit as exc:
        if exc.code not in (0, None):
            print(f"::error::{exc}")
        raise
    except Exception as exc:
        print(f"::error::{type(exc).__name__}: {exc}")
        traceback.print_exc()
        sys.exit(1)
