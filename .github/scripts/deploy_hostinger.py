#!/usr/bin/env python3
"""Upload the Ideal School site to Hostinger over FTPS."""

from __future__ import annotations

import os
import socket
import ssl
import sys
import traceback
from ftplib import FTP_TLS, error_perm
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
        conn, size = super().ntransfercmd(cmd, rest)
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
    print("Connected. Login folder:", ftp.pwd())
    return ftp


def list_entries(ftp: ReusedFTP_TLS) -> list[tuple[str, str]]:
    entries: list[tuple[str, str]] = []
    try:
        for name, facts in ftp.mlsd():
            if name in {".", ".."}:
                continue
            entries.append((name, facts.get("type", "file")))
        return entries
    except Exception as mlsd_error:
        print("MLSD listing failed:", mlsd_error)
        try:
            lines: list[str] = []
            ftp.retrlines("LIST", lines.append)
            for line in lines:
                parts = line.split(maxsplit=8)
                if len(parts) < 9:
                    continue
                name = parts[8]
                if name in {".", ".."}:
                    continue
                kind = "dir" if line[:1].lower() == "d" else "file"
                entries.append((name, kind))
            return entries
        except Exception as list_error:
            print("LIST listing failed:", list_error)
            for raw_name in ftp.nlst():
                name = raw_name.rstrip("/").split("/")[-1]
                if name in {".", ".."}:
                    continue
                entries.append((name, "unknown"))
            return entries


def names_of(entries: list[tuple[str, str]]) -> set[str]:
    return {name for name, _kind in entries}


def choose_web_root(ftp: ReusedFTP_TLS) -> str:
    start = ftp.pwd()
    root_entries = list_entries(ftp)
    root_names = names_of(root_entries)
    notice(f"FTP login folder: {start}")
    notice("FTP root entries: " + ", ".join(sorted(root_names)[:80]))

    public_names: set[str] = set()
    if "public_html" in root_names:
        ftp.cwd("public_html")
        public_names = names_of(list_entries(ftp))
        notice("public_html entries: " + ", ".join(sorted(public_names)[:80]))
        ftp.cwd(start)

    if "public_html" in root_names and ({"index.php", "website", "admin"} & public_names):
        ftp.cwd("public_html")
        web_root = ftp.pwd()
        notice("Deploying into public_html.")
        return web_root

    if "index.php" in root_names:
        notice("Deploying into the FTP login folder.")
        return start

    if "public_html" in root_names:
        ftp.cwd("public_html")
        web_root = ftp.pwd()
        notice("Deploying into public_html.")
        return web_root

    notice("Deploying into the FTP login folder because public_html was not found.")
    return start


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


def remote_size(ftp: ReusedFTP_TLS, name: str) -> int | None:
    try:
        size = ftp.size(name)
    except Exception:
        return None
    return size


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
            local_size = local_file.stat().st_size
            if remote_size(ftp, filename) == local_size:
                skipped += 1
                continue
            with local_file.open("rb") as handle:
                ftp.storbinary(f"STOR {filename}", handle)
            uploaded += 1
            print(f"uploaded {relative.as_posix()}")
    return uploaded, skipped


def verify(ftp: ReusedFTP_TLS, web_root: str) -> None:
    ftp.cwd(web_root)
    names = names_of(list_entries(ftp))
    missing = [name for name in ("index.php", "lib", "admin", "website", "config") if name not in names]
    if missing:
        raise SystemExit("Deploy finished, but these required paths are missing: " + ", ".join(missing))
    ftp.cwd("config")
    config_names = names_of(list_entries(ftp))
    if "db.php" not in config_names:
        raise SystemExit("Live config/db.php is missing after deploy.")
    notice("Verified index.php, lib, admin, website, and live config/db.php.")


def main() -> int:
    ftp = connect()
    try:
        web_root = choose_web_root(ftp)
        uploaded, skipped = upload_tree(ftp, web_root)
        notice(f"Uploaded {uploaded} files and skipped {skipped} unchanged or excluded files.")
        verify(ftp, web_root)
    finally:
        try:
            ftp.quit()
        except Exception:
            ftp.close()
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
