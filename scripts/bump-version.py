#!/usr/bin/env python3
"""
Increments the patch version in clicreport-assessment-engine.php,
updates version constants in config/constants.php (and main file if present),
synchronizes Stable tag in readme.txt, prepends a dated Changelog entry,
and writes version/tag outputs to GITHUB_OUTPUT.
"""

from datetime import datetime, timezone
import os
import re
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PLUGIN_FILE = ROOT / "clicreport-assessment-engine.php"
CONSTANTS_FILE = ROOT / "config" / "constants.php"
README_FILE = ROOT / "readme.txt"


def get_commit_summary() -> str:
    try:
        msg = subprocess.check_output(
            ["git", "log", "-1", "--pretty=%s"],
            cwd=ROOT,
            text=True,
        ).strip()
        msg = re.sub(r"\s*\[skip ci\]\s*", " ", msg, flags=re.IGNORECASE).strip()
        return msg or "Maintenance and bug fixes."
    except Exception:
        return "Maintenance and bug fixes."


def replace_version_constant(content: str, new_version: str) -> str:
    return re.sub(
        r"(define\(\s*['\"][A-Z0-9_]*VERSION['\"]\s*,\s*['\"])\d+\.\d+\.\d+(['\"]\s*\))",
        rf"\g<1>{new_version}\g<2>",
        content,
    )


def main() -> None:
    if not PLUGIN_FILE.exists():
        sys.exit(f"Error: {PLUGIN_FILE} not found.")
    if not README_FILE.exists():
        sys.exit(f"Error: {README_FILE} not found.")

    plugin_text = PLUGIN_FILE.read_text(encoding="utf-8")
    readme_text = README_FILE.read_text(encoding="utf-8")

    # 1. Extract current Version: X.Y.Z from main plugin header
    version_match = re.search(
        r"^([ \t]*\*[ \t]*Version:[ \t]*)(\d+)\.(\d+)\.(\d+)([ \t]*\r?)$",
        plugin_text,
        flags=re.MULTILINE,
    )
    if not version_match:
        sys.exit("Error: Could not locate 'Version: X.Y.Z' in clicreport-assessment-engine.php.")

    major, minor, patch = (
        int(version_match.group(2)),
        int(version_match.group(3)),
        int(version_match.group(4)),
    )
    new_version = f"{major}.{minor}.{patch + 1}"
    new_tag = f"v{new_version}"

    # 2. Update Version: in clicreport-assessment-engine.php (and any version constant if present)
    updated_plugin_text = re.sub(
        r"^([ \t]*\*[ \t]*Version:[ \t]*)\d+\.\d+\.\d+([ \t]*\r?)$",
        rf"\g<1>{new_version}\g<2>",
        plugin_text,
        count=1,
        flags=re.MULTILINE,
    )
    updated_plugin_text = replace_version_constant(updated_plugin_text, new_version)
    PLUGIN_FILE.write_text(updated_plugin_text, encoding="utf-8")

    # 3. Update version constant (e.g., CRAE_VERSION) in config/constants.php
    if CONSTANTS_FILE.exists():
        constants_text = CONSTANTS_FILE.read_text(encoding="utf-8")
        updated_constants_text = re.sub(
            r"(define\(\s*['\"]CRAE_VERSION['\"]\s*,\s*['\"])\d+\.\d+\.\d+(['\"]\s*\))",
            rf"\g<1>{new_version}\g<2>",
            constants_text,
        )
        if updated_constants_text != constants_text:
            CONSTANTS_FILE.write_text(updated_constants_text, encoding="utf-8")

    # 4. Update Stable tag: in readme.txt
    if not re.search(r"^Stable tag:[ \t]*\S+", readme_text, flags=re.MULTILINE):
        sys.exit("Error: Could not locate 'Stable tag:' in readme.txt.")

    updated_readme_text = re.sub(
        r"^(Stable tag:[ \t]*)\S+([ \t]*\r?)$",
        rf"\g<1>{new_version}\g<2>",
        readme_text,
        count=1,
        flags=re.MULTILINE,
    )

    # 5. Prepend dated changelog entry under == Changelog ==
    today = datetime.now(timezone.utc).strftime("%Y-%m-%d")
    summary = get_commit_summary()
    newline = "\r\n" if "\r\n" in updated_readme_text else "\n"
    new_entry = f"{newline}= {new_version} - {today} ={newline}* {summary}{newline}"

    if "== Changelog ==" in updated_readme_text:
        updated_readme_text = updated_readme_text.replace(
            "== Changelog ==",
            f"== Changelog =={newline}{new_entry}",
            1,
        )
    else:
        updated_readme_text = (
            updated_readme_text.rstrip()
            + f"{newline}{newline}== Changelog =={newline}{new_entry}"
        )

    README_FILE.write_text(updated_readme_text, encoding="utf-8")
    print(f"Bumped version: {major}.{minor}.{patch} -> {new_version}")

    # 6. Export outputs to GitHub Actions
    github_output = os.environ.get("GITHUB_OUTPUT")
    if github_output:
        with open(github_output, "a", encoding="utf-8") as f:
            f.write(f"version={new_version}\n")
            f.write(f"tag={new_tag}\n")


if __name__ == "__main__":
    main()
