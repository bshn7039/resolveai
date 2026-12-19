"""ResolveAI — Flask AI Service (2-Layer Context, Structured Form Auto-Fill & Analytics)."""

import json
import os
import re
import urllib.request
from collections import Counter
from pathlib import Path
from flask import Flask, jsonify, request

try:
    from dotenv import load_dotenv
    load_dotenv(Path(__file__).resolve().parent / ".env", override=True)
except ImportError:
    pass

app = Flask(__name__)

DEEPSEEK_API_URL = os.getenv("DEEPSEEK_BASE_URL", "https://api.deepseek.com").rstrip("/") + "/chat/completions"
VALID_CATEGORIES = ("Billing", "Account", "Product", "Other")
VALID_PRIORITIES = ("Low", "Medium", "High", "Critical")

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


def build_system_prompt(base_role: str, global_context: str = "", company_context: str = "") -> str:
    """Compose layered system prompt: base role + global platform context + company-specific context."""
    parts = [base_role.strip()]
    if global_context.strip():
        parts.append(f"GLOBAL PLATFORM GUIDELINES (apply everywhere):\n{global_context.strip()}")
    if company_context.strip():
        parts.append(f"COMPANY-SPECIFIC CONTEXT & COMMON ISSUES:\n{company_context.strip()}")
    return "\n\n".join(parts)


def call_deepseek(system_prompt: str, user_prompt: str, history: list | None = None, json_mode: bool = False) -> str:
    """Call DeepSeek OpenAI-compatible /chat/completions endpoint via stdlib urllib."""
    api_key = os.getenv("DEEPSEEK_API_KEY", "").strip()
    model_name = os.getenv("DEEPSEEK_MODEL", "deepseek-chat").strip() or "deepseek-chat"
    messages = [{"role": "system", "content": system_prompt}]
    if history:
        for item in history[-8:]:
            if isinstance(item, dict) and item.get("role") in ("user", "assistant"):
                messages.append({"role": item["role"], "content": str(item.get("content", ""))[:800]})
    messages.append({"role": "user", "content": user_prompt})

    payload = {
        "model": model_name,
        "messages": messages,
        "stream": False,
    }
    if json_mode:
        payload["response_format"] = {"type": "json_object"}

    req = urllib.request.Request(
        DEEPSEEK_API_URL,
        data=json.dumps(payload).encode("utf-8"),
        headers={
            "Content-Type": "application/json",
            "Authorization": f"Bearer {api_key}",
            "User-Agent": "ResolveAI/1.0",
        },
        method="POST",
    )
    with urllib.request.urlopen(req, timeout=20) as resp:
        data = json.loads(resp.read().decode("utf-8"))
        return data["choices"][0]["message"]["content"].strip()


@app.get("/health")
def health():
    return jsonify(status="ok", deepseek_configured=bool(os.getenv("DEEPSEEK_API_KEY")))


@app.post("/chat")
def chat():
    payload = request.get_json(silent=True) or {}
    msg = str(payload.get("message", "")).strip()
    global_ctx = str(payload.get("global_context", ""))
    company_ctx = str(payload.get("company_context", ""))
    if not msg:
        return jsonify(error="Message is required"), 400

    category, priority, product_area = triage_issue(msg)
    source = "fallback"
    reply = FALLBACK_TIPS[category]

    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            sys_prompt = build_system_prompt(
                "You are ResolveAI, a friendly customer support assistant. "
                "Give 3 short, plain-language steps in under 75 words.",
                global_ctx,
                company_ctx,
            )
            ai_text = call_deepseek(sys_prompt, msg)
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
    global_ctx = str(payload.get("global_context", ""))
    company_ctx = str(payload.get("company_context", ""))
    history = payload.get("history") if isinstance(payload.get("history"), list) else []
    if not msg:
        return jsonify(error="Message is required"), 400

    category, priority, _ = triage_issue(msg)
    source = "fallback"
    fill_form = bool(re.search(r"\b(fill|create|open|submit|raise|file|log)\b.*\b(form|ticket|issue)\b|\bfill it\b|\bopen ticket\b", msg, re.I))
    email_match = re.search(r"[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}", msg)
    name_match = re.search(r"\b(?:my name is|i am|i'm)\s+([A-Z][a-z]+(?:\s+[A-Z][a-z]+)?)", msg)
    reply = (
        f"I've filled out the {business} ticket form with your details. Please review it and click Submit Ticket."
        if fill_form
        else f"For {product}: {FALLBACK_TIPS[category]} If that does not fix it, ask me to fill the ticket form so the {business} team can help."
    )
    ticket_draft = {
        "full_name": name_match.group(1).strip() if name_match else "",
        "email": email_match.group(0).lower() if email_match else "",
        "title": msg[:72],
        "category": category,
        "priority": priority,
        "description": msg,
        "location": "",
    }

    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            sys_prompt = build_system_prompt(
                f"You are the friendly AI support assistant for {business}, supporting {product}.\n"
                "You MUST respond strictly as a valid JSON object with this exact schema:\n"
                "{\n"
                '  "reply": "Short, helpful reply in plain language (under 90 words).",\n'
                '  "fill_form": true or false,\n'
                '  "ticket_draft": {\n'
                '    "full_name": "customer name if mentioned in conversation, else empty string",\n'
                '    "email": "customer email if mentioned in conversation, else empty string",\n'
                '    "title": "concise 4-10 word ticket subject based on the issue",\n'
                '    "category": "Billing" | "Account" | "Product" | "Other",\n'
                '    "priority": "Low" | "Medium" | "High" | "Critical",\n'
                '    "description": "clear summary of the problem from the conversation",\n'
                '    "location": "office/city/location if mentioned, else empty string"\n'
                "  }\n"
                "}\n"
                "Set fill_form to true whenever the user asks you to open, create, submit, report, or fill a ticket/form "
                "(e.g., 'fill the form for me', 'open a ticket', 'submit this', 'my name is ... email ... please file it'). "
                "When fill_form is true, confirm in reply that you filled the form and ask them to review and submit.",
                global_ctx,
                company_ctx,
            )
            raw_text = call_deepseek(sys_prompt, msg, history=history, json_mode=True)
            parsed = json.loads(raw_text)
            if isinstance(parsed, dict) and parsed.get("reply"):
                reply = str(parsed["reply"]).strip()
                fill_form = bool(parsed.get("fill_form", False))
                raw_draft = parsed.get("ticket_draft") if isinstance(parsed.get("ticket_draft"), dict) else {}
                draft_cat = str(raw_draft.get("category") or category)
                draft_prio = str(raw_draft.get("priority") or priority)
                ticket_draft = {
                    "full_name": str(raw_draft.get("full_name") or "").strip(),
                    "email": str(raw_draft.get("email") or "").strip(),
                    "title": str(raw_draft.get("title") or msg[:72]).strip(),
                    "category": draft_cat if draft_cat in VALID_CATEGORIES else category,
                    "priority": draft_prio if draft_prio in VALID_PRIORITIES else priority,
                    "description": str(raw_draft.get("description") or msg).strip(),
                    "location": str(raw_draft.get("location") or "").strip(),
                }
                category = ticket_draft["category"]
                priority = ticket_draft["priority"]
                source = "deepseek"
        except Exception:
            source = "fallback"

    return jsonify(
        reply=reply,
        fill_form=fill_form,
        ticket_draft=ticket_draft,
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
    global_ctx = str(payload.get("global_context", ""))
    company_ctx = str(payload.get("company_context", ""))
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
            sys_prompt = build_system_prompt(
                "You draft a short, polite customer support reply in plain language (under 110 words).",
                global_ctx,
                company_ctx,
            )
            ai_draft = call_deepseek(
                sys_prompt,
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
