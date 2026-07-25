"""
Futsal Management System — Python Analytics Helper
====================================================
This is a STANDALONE utility, separate from the live website (which is fully
PHP + MySQL and works on its own). Run this script whenever you want deeper
offline analytics than the built-in Reports page — it connects to the same
`futsal_system` database and produces PNG charts + a text summary in ./output/.

Setup:
    pip install mysql-connector-python matplotlib pandas

Usage:
    python generate_analytics.py
"""

import os
import sys
from datetime import datetime

import mysql.connector
import pandas as pd
import matplotlib
matplotlib.use("Agg")  # no GUI needed
import matplotlib.pyplot as plt

# ---- Match these to includes/db_connect.php ----
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "futsal_system",
}

OUTPUT_DIR = os.path.join(os.path.dirname(__file__), "output")


def connect():
    try:
        return mysql.connector.connect(**DB_CONFIG)
    except mysql.connector.Error as err:
        print(f"❌ Could not connect to MySQL: {err}")
        print("   Check DB_CONFIG at the top of this script matches includes/db_connect.php")
        sys.exit(1)


def load_data(conn):
    bookings = pd.read_sql(
        """
        SELECT b.booking_id, b.booking_date, b.time_slot, b.status, b.amount,
               c.court_name, u.name AS player_name
        FROM bookings b
        JOIN courts c ON b.court_id = c.court_id
        JOIN users u ON b.user_id = u.user_id
        """,
        conn,
    )
    payments = pd.read_sql(
        "SELECT payment_id, booking_id, amount, method, payment_date FROM payments", conn
    )
    return bookings, payments


def chart_monthly_bookings(bookings: pd.DataFrame, out_dir: str):
    if bookings.empty:
        print("  (skipping monthly bookings chart — no bookings yet)")
        return
    df = bookings.copy()
    df["month"] = pd.to_datetime(df["booking_date"]).dt.to_period("M").astype(str)
    counts = df.groupby("month").size()

    plt.figure(figsize=(7, 4))
    counts.plot(kind="bar", color="#1e8e3e")
    plt.title("Bookings per Month")
    plt.xlabel("Month")
    plt.ylabel("Bookings")
    plt.tight_layout()
    path = os.path.join(out_dir, "monthly_bookings.png")
    plt.savefig(path, dpi=150)
    plt.close()
    print(f"  saved {path}")


def chart_revenue_trend(payments: pd.DataFrame, out_dir: str):
    if payments.empty:
        print("  (skipping revenue chart — no payments yet)")
        return
    df = payments.copy()
    df["month"] = pd.to_datetime(df["payment_date"]).dt.to_period("M").astype(str)
    revenue = df.groupby("month")["amount"].sum()

    plt.figure(figsize=(7, 4))
    revenue.plot(kind="line", marker="o", color="#f5a623")
    plt.title("Revenue Trend")
    plt.xlabel("Month")
    plt.ylabel("Revenue (₹)")
    plt.tight_layout()
    path = os.path.join(out_dir, "revenue_trend.png")
    plt.savefig(path, dpi=150)
    plt.close()
    print(f"  saved {path}")


def chart_court_popularity(bookings: pd.DataFrame, out_dir: str):
    if bookings.empty:
        return
    counts = bookings.groupby("court_name").size().sort_values(ascending=False)

    plt.figure(figsize=(7, 4))
    counts.plot(kind="barh", color="#16222e")
    plt.title("Bookings by Court")
    plt.xlabel("Bookings")
    plt.tight_layout()
    path = os.path.join(out_dir, "court_popularity.png")
    plt.savefig(path, dpi=150)
    plt.close()
    print(f"  saved {path}")


def write_summary(bookings: pd.DataFrame, payments: pd.DataFrame, out_dir: str):
    total_revenue = payments["amount"].sum() if not payments.empty else 0
    lines = [
        f"Futsal Management System — Analytics Summary",
        f"Generated: {datetime.now().strftime('%Y-%m-%d %H:%M')}",
        "-" * 45,
        f"Total bookings: {len(bookings)}",
        f"Total payments: {len(payments)}",
        f"Total revenue: Rs. {total_revenue:,.2f}",
    ]
    if not bookings.empty:
        top_court = bookings["court_name"].value_counts().idxmax()
        lines.append(f"Most booked court: {top_court}")
    if not bookings.empty:
        top_player = bookings["player_name"].value_counts().idxmax()
        lines.append(f"Most active player: {top_player}")

    path = os.path.join(out_dir, "summary.txt")
    with open(path, "w") as f:
        f.write("\n".join(lines))
    print(f"  saved {path}")
    print("\n".join(lines))


def main():
    os.makedirs(OUTPUT_DIR, exist_ok=True)
    conn = connect()
    print("Loading data from MySQL...")
    bookings, payments = load_data(conn)
    conn.close()

    print("Generating charts...")
    chart_monthly_bookings(bookings, OUTPUT_DIR)
    chart_revenue_trend(payments, OUTPUT_DIR)
    chart_court_popularity(bookings, OUTPUT_DIR)

    print("Writing summary...")
    write_summary(bookings, payments, OUTPUT_DIR)

    print(f"\n✅ Done — see the '{OUTPUT_DIR}' folder.")


if __name__ == "__main__":
    main()
