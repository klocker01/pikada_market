#!/usr/bin/env python3
"""
Export the AI-assistant (Claude Code) conversation logs of this project
into readable Markdown files inside docs/ai-logs/.

Why this script exists
----------------------
This project is an internship assessment that was built together with an AI
assistant. To be transparent, the whole conversation is kept in the repo.

Claude Code already records every session automatically as a "JSON Lines"
file (one JSON object per line) here:

    ~/.claude/projects/<project-path-with-dashes>/<session-id>.jsonl

Those raw files are hard to read and contain private data (email address,
home folder path, account ids, names of the owner's other projects).
This script:

    1. reads every session file of this project,
    2. keeps only the conversation itself (user messages, assistant replies,
       tool calls and short previews of their results),
    3. removes private data and secrets (see `redact()`),
    4. writes one Markdown file per session plus an index (README.md).

Usage (run from anywhere, it finds the repo root by itself):

    python3 scripts/export_conversation.py

It only uses the Python standard library, so there is nothing to install.
"""

from __future__ import annotations

import argparse
import json
import re
import subprocess
from datetime import datetime
from pathlib import Path

# --------------------------------------------------------------------------
# Settings
# --------------------------------------------------------------------------

REPO_ROOT = Path(__file__).resolve().parent.parent
DEFAULT_OUTPUT_DIR = REPO_ROOT / "docs" / "ai-logs"
HOME_DIR = str(Path.home())

# Long tool inputs/outputs (e.g. a whole file that was written) are cut,
# because the full content is in the git history anyway.
MAX_TOOL_INPUT_LINES = 40
MAX_TOOL_OUTPUT_LINES = 25

# Emails that are safe to keep (e.g. the AI co-author line in commits).
ALLOWED_EMAILS = {"noreply@anthropic.com"}


def default_source_dir() -> Path:
    """Folder where Claude Code stores this project's sessions.

    Claude Code names it after the project path with every character that is
    not a letter or digit replaced by "-", e.g.
    /home/me/Desktop/pikada_market -> -home-me-Desktop-pikada-market
    """
    encoded = re.sub(r"[^A-Za-z0-9]", "-", str(REPO_ROOT))
    return Path.home() / ".claude" / "projects" / encoded


# --------------------------------------------------------------------------
# Privacy: remove personal data and secrets from every piece of text
# --------------------------------------------------------------------------

EMAIL_RE = re.compile(r"[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}")

# (pattern, replacement) pairs applied in order.
SECRET_PATTERNS = [
    # Password inside a connection URL: postgresql://user:secret@host/db
    (re.compile(r"(://[^:/\s@]+):[^@\s/]+@"), r"\1:***@"),
    # Laravel APP_KEY values look like "base64:abc...="
    (re.compile(r"base64:[A-Za-z0-9+/=]{20,}"), "base64:***"),
    # Tokens with well-known prefixes (GitHub, Neon passwords, Stripe-like keys)
    (re.compile(r"\b(ghp|gho|ghs|github_pat|npg|sk)_[A-Za-z0-9_]{10,}"), r"\1_***"),
    # .env style lines whose name says it is a secret: DB_PASSWORD=xyz
    (re.compile(r"(?im)^(\s*[A-Z_]*(?:PASSWORD|SECRET|TOKEN|KEY)[A-Z_]*\s*=\s*)\S+"), r"\1***"),
]

# Hidden context the tool adds to messages (contains e.g. the user's email).
SYSTEM_REMINDER_RE = re.compile(r"<system-reminder>.*?</system-reminder>", re.DOTALL)


def git_emails() -> set[str]:
    """All emails set in git config: system, global (~/.gitconfig) and this repo.

    Several levels are read because this repo uses a public GitHub "no-reply"
    address, while the owner's real email stays in the global config.
    """
    emails = set()
    for scope in ("--system", "--global", "--local"):
        try:
            result = subprocess.run(
                ["git", "config", scope, "user.email"], capture_output=True, text=True, cwd=REPO_ROOT
            )
        except OSError:
            continue
        if "@" in result.stdout:
            emails.add(result.stdout.strip())
    return emails


def private_words() -> list[str]:
    """Personal words to remove that EMAIL_RE alone would miss.

    The owner's email is read from git config at runtime, so it never has
    to be written inside this (public) script. Its first part (before "@")
    is removed too, because it can appear on its own, for example inside a
    shell command. GitHub no-reply addresses are public by design, so they
    are skipped.
    """
    words = []
    for email in git_emails():
        if email.endswith("@users.noreply.github.com"):
            continue
        words.append(email)
        local_part = email.split("@")[0]
        if len(local_part) >= 4:  # too-short parts would match normal words
            words.append(local_part)
    return words


PRIVATE_WORDS = private_words()


def encode_path(path: Path) -> str:
    """Claude Code's folder name for a path (see default_source_dir)."""
    return re.sub(r"[^A-Za-z0-9]", "-", str(path))


def other_project_patterns() -> list[re.Pattern]:
    """Patterns that find the names of the owner's OTHER projects.

    Claude Code keeps one folder per project in ~/.claude/projects. A folder
    listing printed during this project put those names into the log, and
    they are private. The names are read from that folder at runtime, so
    they never appear in this public script.

    For a folder like "-home-me-Desktop-notes-app" this hides
      - the path form: "Desktop/notes-app", "Desktop-notes_app", ...
      - the bare name "notes-app" (only if it is at least 5 characters and
        shares no word with this project's own path, e.g. "pikada").
    """
    projects_dir = Path.home() / ".claude" / "projects"
    if not projects_dir.is_dir():
        return []
    own = encode_path(REPO_ROOT)
    own_words = {w.lower() for w in re.split(r"[^A-Za-z0-9]+", str(REPO_ROOT)) if w}
    # Parent folders of this repo (/, /home, /home/me, /home/me/Desktop):
    # their own Claude folders are not projects with a name to hide.
    parents = {encode_path(p): p for p in REPO_ROOT.parents}
    separator = r"[-_ .]"
    name_ends = r"(?![-_.]?[A-Za-z0-9])"  # "Desktop/pikada" but not "Desktop/pikada_market"
    patterns = []
    for folder in projects_dir.iterdir():
        name = folder.name
        if not folder.is_dir() or name in parents or name == own or name.startswith(own + "-"):
            continue
        parent = max((p for p in parents if name.startswith(p + "-")), key=len, default=None)
        if parent is None:
            continue
        words = [w for w in name[len(parent) + 1 :].split("-") if w]
        if not words:
            continue
        body = separator.join(re.escape(w) for w in words)
        parent_name = parents[parent].name
        if parent_name:
            patterns.append(re.compile(re.escape(parent_name) + r"[-/\\]" + body + name_ends, re.IGNORECASE))
        if len("-".join(words)) >= 5 and not {w.lower() for w in words} & own_words:
            patterns.append(re.compile(r"(?<![A-Za-z0-9])" + body + name_ends, re.IGNORECASE))
    return patterns


OTHER_PROJECTS = other_project_patterns()


def redact(text: str) -> str:
    """Return `text` with private data and secrets replaced by placeholders."""
    text = SYSTEM_REMINDER_RE.sub("", text)
    text = text.replace(HOME_DIR, "~")
    for pattern in OTHER_PROJECTS:
        text = pattern.sub("[other project]", text)
    for word in PRIVATE_WORDS:
        text = re.sub(re.escape(word), "[private]", text, flags=re.IGNORECASE)
    text = EMAIL_RE.sub(
        lambda match: match.group(0) if match.group(0) in ALLOWED_EMAILS else "[email removed]",
        text,
    )
    for pattern, replacement in SECRET_PATTERNS:
        text = pattern.sub(replacement, text)
    return text


# --------------------------------------------------------------------------
# Small Markdown helpers
# --------------------------------------------------------------------------

def truncate(text: str, max_lines: int) -> str:
    """Keep only the first `max_lines` lines and say how many were cut."""
    lines = text.splitlines()
    if len(lines) <= max_lines:
        return text
    hidden = len(lines) - max_lines
    return "\n".join(lines[:max_lines]) + f"\n... ({hidden} more lines not shown)"


def code_block(text: str, language: str = "") -> str:
    """Wrap text in a Markdown code fence that cannot be broken by the text.

    If the text itself contains ``` we use a longer fence (````), etc.
    """
    longest_backtick_run = max((len(run) for run in re.findall(r"`+", text)), default=0)
    fence = "`" * max(3, longest_backtick_run + 1)
    return f"{fence}{language}\n{text}\n{fence}"


def details(summary: str, body: str) -> str:
    """A collapsible section (<details>) so tool calls do not flood the page."""
    return f"<details><summary>{summary}</summary>\n\n{body}\n\n</details>\n"


# --------------------------------------------------------------------------
# Turning one tool call / tool result into Markdown
# --------------------------------------------------------------------------

def describe_tool_call(name: str, tool_input: dict) -> str:
    """Human-friendly Markdown for one tool call made by the assistant."""
    if name == "Bash":
        summary = f"🔧 Ran command: {tool_input.get('description') or 'shell command'}"
        body = code_block(truncate(tool_input.get("command", ""), MAX_TOOL_INPUT_LINES), "bash")
    elif name == "Write":
        summary = f"📝 Wrote file: <code>{tool_input.get('file_path', '?')}</code>"
        body = code_block(truncate(tool_input.get("content", ""), MAX_TOOL_INPUT_LINES))
    elif name == "Edit":
        summary = f"✏️ Edited file: <code>{tool_input.get('file_path', '?')}</code>"
        old = truncate(tool_input.get("old_string", ""), MAX_TOOL_INPUT_LINES // 2)
        new = truncate(tool_input.get("new_string", ""), MAX_TOOL_INPUT_LINES // 2)
        body = "Before:\n" + code_block(old) + "\n\nAfter:\n" + code_block(new)
    elif name == "Read":
        summary = f"📖 Read file: <code>{tool_input.get('file_path', '?')}</code>"
        body = "_(file content not repeated here)_"
    else:
        summary = f"🔧 Tool: {name}"
        body = code_block(truncate(json.dumps(tool_input, indent=2, ensure_ascii=False), MAX_TOOL_INPUT_LINES), "json")
    return redact(details(summary, body))


def describe_tool_result(content) -> str:
    """Markdown preview of what a tool returned (text only, images skipped)."""
    if isinstance(content, list):
        parts = [block.get("text", "") for block in content if block.get("type") == "text"]
        text = "\n".join(parts)
    else:
        text = str(content or "")
    if not text.strip():
        return ""
    return redact(details("📤 Result", code_block(truncate(text, MAX_TOOL_OUTPUT_LINES))))


# --------------------------------------------------------------------------
# One session file -> one Markdown document
# --------------------------------------------------------------------------

def load_entries(session_file: Path) -> list[dict]:
    """Read a .jsonl file into a list of dicts, skipping broken lines."""
    entries = []
    for line in session_file.read_text(encoding="utf-8").splitlines():
        try:
            entries.append(json.loads(line))
        except json.JSONDecodeError:
            continue
    return entries


def format_time(timestamp: str | None) -> str:
    if not timestamp:
        return ""
    moment = datetime.fromisoformat(timestamp.replace("Z", "+00:00"))
    return moment.strftime("%Y-%m-%d %H:%M UTC")


def render_session(entries: list[dict], session_id: str) -> tuple[str, str, str] | None:
    """Build the Markdown for one session.

    Returns (date, title, markdown) or None if the session has no messages.
    """
    title = "Untitled session"
    first_timestamp = None
    lines: list[str] = []
    last_speaker = None  # "user" or "assistant": we print a heading on change

    for entry in entries:
        kind = entry.get("type")

        if kind == "ai-title" and entry.get("aiTitle"):
            title = entry["aiTitle"]
            continue

        # Only real conversation messages. Skip helper sub-agents ("sidechain")
        # and hidden meta messages (e.g. "[Image: source: /tmp/...]").
        if kind not in ("user", "assistant") or entry.get("isSidechain") or entry.get("isMeta"):
            continue

        first_timestamp = first_timestamp or entry.get("timestamp")
        content = entry.get("message", {}).get("content", [])
        if isinstance(content, str):
            content = [{"type": "text", "text": content}]

        for block in content:
            block_type = block.get("type")

            if block_type == "text" and kind == "user":
                text = redact(block.get("text", "")).strip()
                if not text:
                    continue
                lines.append(f"\n---\n\n### 👤 User — {format_time(entry.get('timestamp'))}\n")
                lines.append(text + "\n")
                last_speaker = "user"

            elif block_type == "image":
                lines.append("_[screenshot attached]_\n")

            elif block_type == "text" and kind == "assistant":
                text = redact(block.get("text", "")).strip()
                if not text:
                    continue
                if last_speaker != "assistant":
                    lines.append("\n### 🤖 Claude\n")
                    last_speaker = "assistant"
                lines.append(text + "\n")

            elif block_type == "tool_use":
                if last_speaker != "assistant":
                    lines.append("\n### 🤖 Claude\n")
                    last_speaker = "assistant"
                lines.append(describe_tool_call(block.get("name", "?"), block.get("input", {})))

            elif block_type == "tool_result":
                # Tool results are technically "user" entries, but they belong
                # to the assistant's turn, so the speaker does not change.
                preview = describe_tool_result(block.get("content"))
                if preview:
                    lines.append(preview)

            # "thinking" and other internal block types are skipped.

    if first_timestamp is None:
        return None

    date = format_time(first_timestamp)[:10]
    header = (
        f"# AI conversation log — {title}\n\n"
        f"- Session: `{session_id}`\n"
        f"- Started: {format_time(first_timestamp)}\n"
        f"- Tool: Claude Code (AI coding assistant)\n"
        f"- Exported by `scripts/export_conversation.py` "
        f"(private data and secrets removed, long tool output shortened)\n"
    )
    return date, title, header + "\n".join(lines)


# --------------------------------------------------------------------------
# Main
# --------------------------------------------------------------------------

def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--source", type=Path, default=default_source_dir(), help="folder with the .jsonl session files")
    parser.add_argument("--output", type=Path, default=DEFAULT_OUTPUT_DIR, help="folder to write Markdown into")
    args = parser.parse_args()

    session_files = sorted(args.source.glob("*.jsonl"))
    if not session_files:
        raise SystemExit(f"No session files found in {args.source}")

    args.output.mkdir(parents=True, exist_ok=True)
    index_rows = []

    for session_file in session_files:
        session_id = session_file.stem
        rendered = render_session(load_entries(session_file), session_id)
        if rendered is None:
            continue
        date, title, markdown = rendered
        out_name = f"{date}_{session_id[:8]}.md"
        (args.output / out_name).write_text(markdown, encoding="utf-8")
        index_rows.append((date, title, out_name))
        print(f"exported {out_name}  ({title})")

    index_rows.sort()
    index = ["# AI conversation logs\n",
             "Full conversations with the AI assistant (Claude Code) used to build this project.",
             "Generated by `python3 scripts/export_conversation.py`. Private data and secrets are removed.\n",
             "| Date | Session | File |", "|---|---|---|"]
    index += [f"| {date} | {title} | [{name}]({name}) |" for date, title, name in index_rows]
    (args.output / "README.md").write_text("\n".join(index) + "\n", encoding="utf-8")


if __name__ == "__main__":
    main()
