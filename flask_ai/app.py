"""ResolveAI — Commercial Flask AI Triage (/chat), Agent Drafting (/draft-reply) & Analytics (/stats)."""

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
    "Network & VPN": "1. Verify WireGuard/VPN gateway health and regional failover. 2. Check DNS & split-tunnel routes. 3. Submit with site/region details for NOC escalation.",
    "Access & SSO": "1. Confirm SAML NameID/attribute mapping in Okta/IdP. 2. Verify system clock sync and user provisioning status. 3. Submit an Access & SSO ticket for identity team review.",
    "Billing & Ops": "1. Inspect webhook delivery logs and HTTP timeout thresholds. 2. Confirm Stripe/payment webhook secret rotation. 3. Submit with invoice or event ID.",
    "Hardware & Devices": "1. Check MDM enrollment profile and FileVault escrow status. 2. Verify power/display connections. 3. Attach office location for endpoint dispatch.",
    "Software & SaaS": "1. Check application service status and recent deployment logs. 2. Capture exact HTTP status or stack trace. 3. Submit for engineering triage.",
    "Other": "1. Document reproduction steps and affected users. 2. Check Knowledge Base runbooks. 3. Submit this ticket for SLA-tracked assignment.",
}


def triage_issue(message: str) -> tuple[str, str, str]:
    """Rule-based keyword auto-triage returning (category, priority, product_area)."""
    text = message.lower()

    if any(k in text for k in ("vpn", "wifi", "wi-fi", "lan", "network", "tunnel", "dns", "gateway")):
        category, product_area = "Network & VPN", "Cloud VPN"
    elif any(k in text for k in ("sso", "saml", "okta", "password", "login", "mfa", "locked", "access")):
        category, product_area = "Access & SSO", "SSO & Identity"
    elif any(k in text for k in ("invoice", "billing", "stripe", "webhook", "payment", "subscription")):
        category, product_area = "Billing & Ops", "Billing & API"
    elif any(k in text for k in ("macbook", "laptop", "mdm", "printer", "monitor", "hardware", "device")):
        category, product_area = "Hardware & Devices", "Workstation Fleet"
    elif any(k in text for k in ("software", "api", "app", "export", "audit", "crash", "502", "500")):
        category, product_area = "Software & SaaS", "Core Platform"
    else:
        category, product_area = "Other", "Core Platform"

    if any(k in text for k in ("production", "outage", "critical", "all users", "entire", "down", "p1")):
        priority = "Critical"
    elif any(k in text for k in ("urgent", "failing", "broken", "blocked", "timeout")):
        priority = "High"
    elif any(k in text for k in ("request", "enable", "scheduled", "minor")):
        priority = "Low"
    else:
        priority = "Medium"

    return category, priority, product_area


def call_deepseek(system_prompt: str, user_prompt: str, history: list | None = None) -> str:
    """Call DeepSeek OpenAI-compatible /chat/completions endpoint via stdlib urllib."""
    api_key = os.getenv("DEEPSEEK_API_KEY", "").strip()
    model_name = os.getenv("DEEPSEEK_MODEL", "deepseek-chat").strip() or "deepseek-chat"
    messages = [{"role": "system", "content": system_prompt}]
    if history:
        for item in history[-6:]:
            if isinstance(item, dict) and item.get("role") in ("user", "assistant"):
                messages.append({"role": item["role"], "content": str(item.get("content", ""))[:600]})
    messages.append({"role": "user", "content": user_prompt})

    body = json.dumps({
        "model": model_name,
        "messages": messages,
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

    category, priority, product_area = triage_issue(msg)
    source = "fallback"
    reply = FALLBACK_TIPS[category]

    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            ai_text = call_deepseek(
                "You are ResolveAI, an enterprise IT & SaaS support diagnostic assistant. "
                "Provide 3 concise, safe troubleshooting steps in under 75 words.",
                msg,
            )
            if ai_text:
                reply = ai_text
                source = "deepseek"
        except Exception:
            source = "fallback"

    return jsonify(
        reply=reply,
        suggested_category=category,
        suggested_priority=priority,
        suggested_product_area=product_area,
        source=source,
    )


@app.post("/portal-chat")
def portal_chat():
    payload = request.get_json(silent=True) or {}
    msg = str(payload.get("message", "")).strip()
    business = str(payload.get("business", "Support")).strip()
    product = str(payload.get("product_name", "the product")).strip()
    history = payload.get("history") if isinstance(payload.get("history"), list) else []
    if not msg:
        return jsonify(error="Message is required"), 400

    category, priority, _ = triage_issue(msg)
    source = "fallback"
    reply = (
        f"For {product}: {FALLBACK_TIPS[category]} "
        f"If unresolved, click 'Escalate to Support Ticket' to notify the {business} team."
    )

    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            ai_text = call_deepseek(
                f"You are the friendly customer support AI chatbot for {business}, supporting {product}. "
                "Give clear, helpful troubleshooting steps in under 80 words. If it seems like an outage or bug, suggest escalating to a support ticket.",
                msg,
                history=history,
            )
            if ai_text:
                reply = ai_text
                source = "deepseek"
        except Exception:
            source = "fallback"

    return jsonify(
        reply=reply,
        suggested_category=category,
        suggested_priority=priority,
        source=source,
    )


@app.post("/draft-reply")
def draft_reply():
    payload = request.get_json(silent=True) or {}
    title = str(payload.get("title", "")).strip()
    desc = str(payload.get("description", "")).strip()
    category = str(payload.get("category", "")).strip()
    if not title and not desc:
        return jsonify(error="Ticket title or description is required"), 400

    draft = (
        f"Hi,\n\nThank you for flagging \"{title}\". Our {category or 'support'} team is actively investigating "
        "this incident and validating root cause. Could you confirm if any additional users or regions are affected?\n\n"
        "Best regards,\nResolveAI Support Engineering"
    )
    source = "fallback"

    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            ai_draft = call_deepseek(
                "You are a senior B2B SaaS support engineer drafting a polite, clear, actionable customer reply (under 110 words).",
                f"Ticket Title: {title}\nCategory: {category}\nDescription: {desc}",
            )
            if ai_draft:
                draft = ai_draft
                source = "deepseek"
        except Exception:
            source = "fallback"

    return jsonify(draft=draft, source=source)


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
            "Waiting on Customer": status_counts.get("Waiting on Customer", 0),
            "Resolved": status_counts.get("Resolved", 0),
        },
        by_priority={
            "Critical": priority_counts.get("Critical", 0),
            "High": priority_counts.get("High", 0),
            "Medium": priority_counts.get("Medium", 0),
            "Low": priority_counts.get("Low", 0),
        },
    )


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=False)
