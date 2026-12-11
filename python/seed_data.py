"""Add repeatable demo cars and users to the MySQL car_rental database.

Install dependency: python -m pip install mysql-connector-python
Environment overrides: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
The SQL import already seeds 20 cars; this script adds 3 clearly labelled extras.
"""
import os
import mysql.connector
from mysql.connector import Error

DB = dict(host=os.getenv("DB_HOST", "127.0.0.1"), port=int(os.getenv("DB_PORT", "3306")),
          database=os.getenv("DB_NAME", "veloce_demo"), user=os.getenv("DB_USER", "root"),
          password=os.getenv("DB_PASS", ""))

def main():
    try:
        conn = mysql.connector.connect(**DB)
        cur = conn.cursor()
        # Brand/category IDs are looked up by name so this remains portable after import.
        rows = [("Mercedes-Benz", "Sedan", "Demo Executive Sedan", 2025, 109, "Automatic", "Hybrid", 5, 220),
                ("BMW", "SUV", "Demo Family SUV", 2025, 119, "Automatic", "Petrol", 7, 260),
                ("Tesla", "Electric", "Demo City EV", 2025, 99, "Automatic", "Electric", 5, 300)]
        for brand, category, model, year, rate, trans, fuel, seats, hp in rows:
            cur.execute("""INSERT INTO cars(brand_id,category_id,model,year,daily_rate,transmission,fuel_type,seats,horsepower,tagline,description)
                SELECT b.id,ca.id,%s,%s,%s,%s,%s,%s,%s,'Added by Python demo seeder','Sample record for demonstrating repeatable seed automation.'
                FROM brands b JOIN categories ca ON ca.name=%s WHERE b.name=%s
                ON DUPLICATE KEY UPDATE daily_rate=VALUES(daily_rate)""",
                (model, year, rate, trans, fuel, seats, hp, category, brand))
        cur.execute("INSERT IGNORE INTO users(name,email,password_hash) VALUES(%s,%s,%s)",
                    ("Python Demo Guest", "python-guest@example.com", "$2y$12$x5buc13qG7edTCkAXRSMoOo8cA17El0FWj7714oVZLkvUp73SHhqi"))
        conn.commit()
        print(f"Seeded demo inventory ({cur.rowcount} changes). Demo guest email: python-guest@example.com")
    except Error as exc:
        raise SystemExit(f"MySQL connection/seed failed: {exc}")
    finally:
        if 'cur' in locals(): cur.close()
        if 'conn' in locals() and conn.is_connected(): conn.close()

if __name__ == "__main__": main()
