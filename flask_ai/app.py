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
    "Billing": "1. Check the latest invoice or charge. 2. Confirm the payment method on file. 3. Open a ticket with the amount and date.",
    "Account": "1. Try a password reset. 2. Confirm the email on the account. 3. Open a ticket if you still cannot sign in.",
    "Product": "1. Refresh and try the same step again. 2. Note what you expected to happen. 3. Open a ticket with those details.",
    "Other": "1. Describe what you were trying to do. 2. Say what happened instead. 3. Open a ticket so the team can follow up.",
}


def triage_issue(message: str) -> tuple[str, str, str]:
    """Rule-based keyword auto-triage returning (category, priority, product_area)."""
    text = message.lower()

    if any(k in text for k in ("invoice", "billing", "payment", "subscription", "charge", "refund")):
        category, product_area = "Billing", "Billing"
    elif any(k in text for k in ("password", "login", "locked", "access", "account", "sign in")):
        category, product_area = "Account", "Account"
    elif any(k in text for k in ("bug", "error", "broken", "app", "order", "product", "not working")):
        category, product_area = "Product", "Product"
    else:
        category, product_area = "Other", "General"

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
                "You are ResolveAI, a friendly customer support assistant. "
                "Give 3 short, plain-language steps in under 75 words.",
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
        f"If that does not fix it, open a ticket so the {business} team can help."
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
        f"Hi,\n\nThanks for writing about \"{title}\". We are looking into it now. "
        "Reply here if anything else would help us understand what happened.\n\n"
        "Best,\nSupport"
    )
    source = "fallback"

    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            ai_draft = call_deepseek(
                "You draft a short, polite customer support reply in plain language (under 110 words).",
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
