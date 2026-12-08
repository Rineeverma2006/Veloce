"""Create a fresh VELOCE MySQL/TiDB schema and demo seed safely.

Reads .env plus DB_* or TIDB_* variables. Refuses to run if car_rental already
has tables because car_rental.sql intentionally resets demo tables.
"""
from pathlib import Path
import os
import sys

try:
    import mysql.connector
except ImportError as exc:
    raise SystemExit("Install the driver first: python -m pip install mysql-connector-python") from exc

ROOT = Path(__file__).resolve().parents[1]


def load_env_file() -> None:
    env_file = ROOT / ".env"
    if not env_file.is_file():
        return
    for line in env_file.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        os.environ.setdefault(key.strip(), value.strip().strip("\"'"))


def split_sql(source: str) -> list[str]:
    """Split statements without breaking quoted strings or SQL comments."""
    statements: list[str] = []
    chunk: list[str] = []
    quote = ""
    line_comment = False
    block_comment = False
    i = 0
    while i < len(source):
        char = source[i]
        nxt = source[i + 1] if i + 1 < len(source) else ""
        if line_comment:
            if char == "\n":
                line_comment = False
                chunk.append("\n")
            i += 1
            continue
        if block_comment:
            if char == "*" and nxt == "/":
                block_comment = False
                i += 2
            else:
                i += 1
            continue
        if quote:
            chunk.append(char)
            if char == "\\" and quote != "`" and nxt:
                chunk.append(nxt)
                i += 2
                continue
            if char == quote:
                if nxt == quote:
                    chunk.append(nxt)
                    i += 2
                    continue
                quote = ""
            i += 1
            continue
        if char in ("'", '"', "`"):
            quote = char
            chunk.append(char)
            i += 1
        elif char == "#" or (char == "-" and nxt == "-" and (i + 2 == len(source) or source[i + 2].isspace())):
            line_comment = True
            i += 2 if char == "-" else 1
        elif char == "/" and nxt == "*":
            block_comment = True
            i += 2
        elif char == ";":
            statement = "".join(chunk).strip()
            if statement:
                statements.append(statement)
            chunk.clear()
            i += 1
        else:
            chunk.append(char)
            i += 1
    tail = "".join(chunk).strip()
    if tail:
        statements.append(tail)
    return statements


def main() -> None:
    load_env_file()
    host = os.getenv("DB_HOST") or os.getenv("TIDB_HOST") or "127.0.0.1"
    port = int(os.getenv("DB_PORT") or os.getenv("TIDB_PORT") or "3306")
    user = os.getenv("DB_USER") or os.getenv("TIDB_USER") or "root"
    password = os.getenv("DB_PASS") or os.getenv("TIDB_PASSWORD") or ""
    local = host.lower() in {"localhost", "127.0.0.1", "::1"}
    connection = mysql.connector.connect(
        host=host, port=port, user=user, password=password,
        ssl_disabled=local, ssl_verify_cert=not local, ssl_verify_identity=not local,
        autocommit=True,
    )
    cursor = connection.cursor()
    try:
        try:
            cursor.execute("SHOW TABLES FROM car_rental")
            existing = cursor.fetchall()
        except mysql.connector.Error as error:
            if error.errno != 1049:
                raise
            existing = []
        if existing:
            raise SystemExit(
                f"Refusing to reset car_rental: it already contains {len(existing)} table(s). "
                "Use an empty database or back it up before migrating."
            )
        if sys.stdin.isatty():
            print(f"This creates the car_rental schema and demo records on {host}:{port}.")
            if input("Type CREATE to continue: ").strip() != "CREATE":
                raise SystemExit("Cancelled; no schema was imported.")
        elif os.getenv("VELOCE_CONFIRM_CREATE") != "YES":
            raise SystemExit("Set VELOCE_CONFIRM_CREATE=YES to import into an empty database.")
        for relative in ("database/car_rental.sql", "database/platform_foundation.sql"):
            statements = split_sql((ROOT / relative).read_text(encoding="utf-8"))
            for number, statement in enumerate(statements, start=1):
                try:
                    cursor.execute(statement)
                except mysql.connector.Error as error:
                    raise RuntimeError(f"Import failed in {relative}, statement {number}: {error}") from error
            print(f"Imported {relative} ({len(statements)} SQL statements).")
        print("VELOCE schema and seed data are ready in database car_rental.")
    finally:
        cursor.close()
        connection.close()


if __name__ == "__main__":
    main()
