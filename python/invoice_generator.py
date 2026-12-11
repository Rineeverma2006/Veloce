"""Create a printable HTML invoice by booking ID.

Install dependency: python -m pip install mysql-connector-python
Usage: python invoice_generator.py 1 [output.html]
"""
import os, sys, html
from datetime import date
import mysql.connector

def main():
    if len(sys.argv) < 2: raise SystemExit("Usage: python invoice_generator.py BOOKING_ID [output.html]")
    cfg = dict(host=os.getenv("DB_HOST", "127.0.0.1"), port=int(os.getenv("DB_PORT", "3306")), database=os.getenv("DB_NAME", "veloce_demo"), user=os.getenv("DB_USER", "root"), password=os.getenv("DB_PASS", ""))
    conn = mysql.connector.connect(**cfg)
    cur = conn.cursor(dictionary=True)
    cur.execute("""SELECT b.*,u.name,u.email,c.model,br.name brand_name FROM bookings b
      JOIN users u ON u.id=b.user_id JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id WHERE b.id=%s""", (int(sys.argv[1]),))
    b = cur.fetchone(); cur.close(); conn.close()
    if not b: raise SystemExit("Booking ID was not found.")
    safe = lambda v: html.escape(str(v))
    ref = f"V{b['id']:06d}"
    rows = [("Vehicle",f"{b['brand_name']} {b['model']}"),("Rental dates",f"{b['pickup_date']} — {b['return_date']} ({b['days']} days)"),("Pickup",b['pickup_location']),("Return",b['dropoff_location']),("Vehicle rental",inr(b['base_amount'])),("Add-ons",inr(b['addons_amount'])),("Tax",inr(b['tax_amount'])),("TOTAL",inr(b['total_amount']))]
    body = ''.join(f"<tr><td>{safe(k)}</td><td>{safe(v)}</td></tr>" for k,v in rows)
    doc = f"<!doctype html><meta charset='utf-8'><title>VELOCE Invoice {ref}</title><style>body{{font:15px Arial;color:#222;max-width:720px;margin:50px auto;padding:25px}}h1{{letter-spacing:6px}}small{{color:#987544}}table{{width:100%;border-collapse:collapse;margin-top:30px}}td{{padding:13px;border-bottom:1px solid #ddd}}tr:last-child{{font-weight:bold;font-size:20px}}footer{{margin-top:38px;color:#777}}</style><h1>VELOCE</h1><small>INVOICE {ref}</small><p>{date.today():%B %d, %Y}</p><p><b>{safe(b['name'])}</b><br>{safe(b['email'])}</p><table>{body}</table><footer>Payment status: simulated. No payment has been collected.</footer>"
    out = sys.argv[2] if len(sys.argv)>2 else f"invoice-{ref}.html"
    with open(out,"w",encoding="utf-8") as f: f.write(doc)
    print(f"Created {out}")

if __name__ == "__main__": main()
