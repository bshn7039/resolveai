"""ResolveAI — Exp 11 Program 2: Flask AI Triage (/chat) & Analytics (/stats) Service (DeepSeek API)."""

import json
import os
import urllib.request
from collections import Counter
from flask import Flask, jsonify, request

try:
    from dotenv import load_dotenv
    load_dotenv()
except ImportError:
    pass

app = Flask(__name__)

DEEPSEEK_API_URL = os.getenv("DEEPSEEK_BASE_URL", "https://api.deepseek.com").rstrip("/") + "/chat/completions"

FALLBACK_TIPS = {
    "Network": "1. Toggle Wi-Fi off for 10s and reconnect to Campus-5G. 2. Check Ethernet patch cable or proxy auto-detect. 3. If the whole lab is affected, submit this High-priority ticket.",
    "Hardware": "1. Verify power & HDMI/DisplayPort cables are firmly seated. 2. Switch projector input source (HDMI 1 / HDMI 2). 3. Submit a ticket with your room number for technician inspection.",
    "Account": "1. Check Caps Lock and institutional email spelling. 2. Wait 5 minutes if locked out after failed attempts. 3. Submit an Account ticket so IT Admin can reset access.",
    "Software": "1. Restart the application and verify required ports (e.g., Apache port 80/443) are free. 2. Check campus lab software permissions. 3. Submit a ticket with the exact error text.",
    "Other": "1. Restart the workstation safely and note any error code. 2. Check Help Centre guides. 3. Submit a ticket with your campus location attached.",
}


def triage_issue(message: str) -> tuple[str, str]:
    """Rule-based Level-1 keyword auto-triage for Category and Priority."""
    text = message.lower()

    if any(k in text for k in ("wifi", "wi-fi", "lan", "network", "internet", "dns", "switch", "router")):
        category = "Network"
    elif any(k in text for k in ("projector", "hdmi", "printer", "mouse", "keyboard", "monitor", "cable", "pc")):
        category = "Hardware"
    elif any(k in text for k in ("password", "login", "account", "locked", "reset", "portal")):
        category = "Account"
    elif any(k in text for k in ("xampp", "apache", "mysql", "python", "vscode", "install", "software", "error")):
        category = "Software"
    else:
        category = "Other"

    if any(k in text for k in ("server", "whole lab", "entire", "outage", "urgent", "floor", "down", "no internet")):
        priority = "High"
    elif any(k in text for k in ("install", "request", "slow", "minor")):
        priority = "Low"
    else:
        priority = "Medium"

    return category, priority


def call_deepseek(message: str) -> str:
    """Call DeepSeek OpenAI-compatible /chat/completions endpoint using stdlib urllib."""
    api_key = os.getenv("DEEPSEEK_API_KEY", "").strip()
    model_name = os.getenv("DEEPSEEK_MODEL", "deepseek-chat").strip() or "deepseek-chat"
    body = json.dumps({
        "model": model_name,
        "messages": [
            {
                "role": "system",
                "content": (
                    "You are ResolveAI, a concise campus IT Level-1 helpdesk assistant. "
                    "Reply in 3 short numbered troubleshooting steps (under 75 words)."
                ),
            },
            {"role": "user", "content": message},
        ],
        "stream": False,
    }).encode("utf-8")

    req = urllib.request.Request(
        DEEPSEEK_API_URL,
        data=body,
        headers={
            "Content-Type": "application/json",
            "Authorization": f"Bearer {api_key}",
        },
        method="POST",
    )
    with urllib.request.urlopen(req, timeout=15) as resp:
        data = json.loads(resp.read().decode("utf-8"))
        return data["choices"][0]["message"]["content"].strip()


@app.get("/health")
def health():
    return jsonify(status="ok", deepseek_configured=bool(os.getenv("DEEPSEEK_API_KEY")))


@app.post("/chat")
def chat():
    payload = request.get_json(silent=True) or {}
    msg = str(payload.get("message", "")).strip()
    if not msg:
        return jsonify(error="Message is required"), 400

    category, priority = triage_issue(msg)
    source = "fallback"
    reply = FALLBACK_TIPS[category]

    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            ai_text = call_deepseek(msg)
            if ai_text:
                reply = ai_text
                source = "deepseek"
        except Exception:
            # Keep deterministic fallback response so the helpdesk stays available
            source = "fallback"

    return jsonify(
        reply=reply,
        suggested_category=category,
        suggested_priority=priority,
        source=source,
    )


@app.post("/stats")
def stats():
    payload = request.get_json(silent=True) or {}
    tickets = payload.get("tickets", [])
    if not isinstance(tickets, list):
        return jsonify(error="tickets must be a list"), 400

    status_counts = Counter(t.get("status", "Open") for t in tickets if isinstance(t, dict))
    priority_counts = Counter(t.get("priority", "Medium") for t in tickets if isinstance(t, dict))

    return jsonify(
        total=len(tickets),
        by_status={
            "Open": status_counts.get("Open", 0),
            "In Progress": status_counts.get("In Progress", 0),
            "Resolved": status_counts.get("Resolved", 0),
        },
        by_priority={
            "High": priority_counts.get("High", 0),
            "Medium": priority_counts.get("Medium", 0),
            "Low": priority_counts.get("Low", 0),
        },
    )


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=False)
