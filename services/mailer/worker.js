'use strict';
const mysql = require('mysql2/promise');
const nodemailer = require('nodemailer');

const env = (key, fallback = '') => process.env[key] || fallback;
const required = ['SMTP_HOST', 'SMTP_USER', 'SMTP_PASS', 'MAIL_FROM'];
if (required.some((key) => !env(key))) {
  console.error('VELOCE mail worker is idle: SMTP_HOST, SMTP_USER, SMTP_PASS and MAIL_FROM are required.');
  process.exit(0);
}
const host = env('TIDB_HOST', env('DB_HOST', '127.0.0.1'));
const external = !['127.0.0.1', 'localhost', '::1'].includes(host);
const pool = mysql.createPool({
  host,
  port: Number(env('TIDB_PORT', env('DB_PORT', '3306'))),
  database: env('TIDB_DATABASE', env('DB_NAME', 'car_rental')),
  user: env('TIDB_USER', env('DB_USER', 'root')),
  password: env('TIDB_PASSWORD', env('DB_PASS')),
  waitForConnections: true, connectionLimit: 2, queueLimit: 0,
  ssl: external ? { rejectUnauthorized: true } : undefined,
  connectTimeout: 8000,
});
const smtpPort = Number(env('SMTP_PORT', '587'));
const transport = nodemailer.createTransport({
  host: env('SMTP_HOST'), port: smtpPort, secure: smtpPort === 465,
  auth: { user: env('SMTP_USER'), pass: env('SMTP_PASS') },
  connectionTimeout: 5000, greetingTimeout: 5000, socketTimeout: 10000,
});
const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
function content(template, data) {
  const heading = template === 'otp' ? 'Your secure verification code' : (data.heading || 'A VELOCE journey update');
  const booking = template === 'booking';
  const photo = booking && /^https:\/\//i.test(String(data.car_image_url || ''))
    ? `<img src="${escape(data.car_image_url)}" alt="${escape(data.car_name || 'Your VELOCE car')}" width="536" style="display:block;width:100%;max-width:536px;height:auto;border-radius:12px;margin:20px 0">` : '';
  const main = template === 'otp'
    ? `<p>Use this code to continue:</p><p style="font-size:34px;letter-spacing:8px;font-weight:700">${escape(data.code)}</p><p>This code expires in ${escape(data.expires_minutes || 10)} minutes and can be used once.</p>`
    : booking
      ? `${photo}<p>${escape(data.message || 'Your VELOCE booking is confirmed.')}</p><table role="presentation" style="width:100%;border-collapse:collapse;margin:18px 0"><tr><td style="padding:10px 0;color:#a3a9b1">Booking ID</td><td style="padding:10px 0;text-align:right">#V${escape(String(data.booking_id || ''))}</td></tr><tr><td style="padding:10px 0;color:#a3a9b1">Car</td><td style="padding:10px 0;text-align:right">${escape(data.car_name)}</td></tr><tr><td style="padding:10px 0;color:#a3a9b1">Pickup</td><td style="padding:10px 0;text-align:right">${escape(data.pickup_location)}</td></tr><tr><td style="padding:10px 0;color:#a3a9b1">Trip dates</td><td style="padding:10px 0;text-align:right">${escape(data.start_at)} – ${escape(data.end_at)}</td></tr><tr><td style="padding:10px 0;color:#a3a9b1">Total</td><td style="padding:10px 0;text-align:right;font-weight:bold">${escape(data.total)}</td></tr></table>${/^https:\/\//i.test(String(data.invoice_url || '')) ? `<p style="margin:26px 0"><a href="${escape(data.invoice_url)}" style="display:inline-block;padding:13px 20px;border-radius:8px;background:#d7dde5;color:#101216;text-decoration:none;font-weight:bold">Download invoice</a></p>` : ''}`
      : `<p>${escape(data.message || 'There is an update to your VELOCE account.')}</p>${data.details ? `<div style="padding:16px;background:#20252d;border-radius:10px;white-space:pre-line">${escape(data.details)}</div>` : ''}`;
  return `<!doctype html><html><body style="margin:0;background:#090b0f;color:#f4f5f7;font:15px/1.6 Arial,sans-serif"><div style="max-width:600px;margin:30px auto;padding:32px;background:#14171c;border:1px solid #ffffff20"><div style="color:#d7dde5;letter-spacing:4px;font-size:12px">VELOCE · DRIVE YOUR WAY</div><h1 style="font:32px Georgia,serif;color:#eef1f5">${escape(heading)}</h1>${main}<p style="color:#a3a9b1;font-size:12px">If you did not request this message, you can ignore it.</p></div></body></html>`;
}
let busy = false;
async function workOne() {
  if (busy) return;
  busy = true;
  let connection;
  let job;
  try {
    connection = await pool.getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.query("SELECT * FROM mail_outbox WHERE status IN ('pending','failed') AND attempts<5 AND available_at<=UTC_TIMESTAMP() ORDER BY id LIMIT 1 FOR UPDATE");
    job = rows[0];
    if (!job) { await connection.commit(); connection.release(); busy = false; return; }
    await connection.execute("UPDATE mail_outbox SET status='processing',attempts=attempts+1 WHERE id=?", [job.id]);
    await connection.commit();
    connection.release(); connection = null;
    const payload = typeof job.payload_json === 'string' ? JSON.parse(job.payload_json) : job.payload_json;
    const attachments = payload.invoice_pdf_base64 && /^[A-Za-z0-9+/]+={0,2}$/.test(payload.invoice_pdf_base64)
      ? [{ filename: String(payload.invoice_filename || 'VELOCE-invoice.pdf').replace(/[^A-Za-z0-9._-]/g, '_'), content: Buffer.from(payload.invoice_pdf_base64, 'base64'), contentType: 'application/pdf' }]
      : [];
    await transport.sendMail({ from: env('MAIL_FROM'), to: job.recipient_email, subject: job.subject, html: content(job.template, payload), attachments });
    await pool.execute("UPDATE mail_outbox SET status='sent',sent_at=UTC_TIMESTAMP(),last_error=NULL WHERE id=?", [job.id]);
  } catch (error) {
    if (connection) { try { await connection.rollback(); } catch {} connection.release(); }
    if (job) {
      const delay = Math.min(3600, 30 * (2 ** Math.min(6, Number(job.attempts) || 0)));
      try { await pool.execute("UPDATE mail_outbox SET status=IF(attempts>=5,'failed','pending'),available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? SECOND),last_error=? WHERE id=?", [delay, String(error.message).slice(0, 500), job.id]); } catch (updateError) { console.error('Could not record mail retry:', updateError.message); }
      console.error(`Mail delivery failed for outbox item ${job.id}:`, error.message);
    } else console.error('Mail outbox connection error:', error.message);
  } finally { busy = false; }
}
console.log('VELOCE transactional mail worker started.');
workOne();
setInterval(workOne, 1500);
process.on('SIGTERM', async () => { clearInterval(); await pool.end(); process.exit(0); });
