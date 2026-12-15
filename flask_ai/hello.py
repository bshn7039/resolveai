"""ResolveAI — Exp 11 Program 1: Basic Flask 'Hello World' Application."""

from flask import Flask, jsonify

app = Flask(__name__)


@app.get("/")
def hello_world():
    return "Hello World from ResolveAI Flask Microservice!"


@app.get("/health")
def health():
    return jsonify(service="ResolveAI Hello", status="ok")


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5001, debug=False)
