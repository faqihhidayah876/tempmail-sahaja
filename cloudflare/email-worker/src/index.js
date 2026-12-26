import PostalMime from 'postal-mime';

const MAX_ATTACHMENTS_COUNT = 3;
const MAX_ATTACHMENTS_TOTAL_KB = 4096;

function arrayBufferToBase64(bytes) {
  let binary = '';
  const chunkSize = 0x8000;
  for (let i = 0; i < bytes.length; i += chunkSize) {
    const chunk = bytes.subarray(i, i + chunkSize);
    binary += String.fromCharCode(...chunk);
  }
  return btoa(binary);
}

function buildRawMime({ from, to, subject, text, html }) {
  const date = new Date().toUTCString();
  const boundary = '----=_SAHAJA_' + Date.now().toString(36);
  const safeSubject = (subject || '(no subject)').replace(/[\r\n]+/g, ' ');

  if (html) {
    return [
      `From: ${from}`,
      `To: ${to}`,
      `Subject: ${safeSubject}`,
      `Date: ${date}`,
      'MIME-Version: 1.0',
      `Content-Type: multipart/alternative; boundary="${boundary}"`,
      '',
      `--${boundary}`,
      'Content-Type: text/plain; charset="utf-8"',
      '',
      text || '',
      `--${boundary}`,
      'Content-Type: text/html; charset="utf-8"',
      '',
      html,
      `--${boundary}--`,
    ].join('\r\n');
  }

  return [
    `From: ${from}`,
    `To: ${to}`,
    `Subject: ${safeSubject}`,
    `Date: ${date}`,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset="utf-8"',
    '',
    text || '',
  ].join('\r\n');
}

export default {
  async fetch(request, env, ctx) {
    const url = new URL(request.url);

    if (request.method === 'POST' && url.pathname === '/send') {
      const expected = env.OUTBOUND_SECRET || '';
      const provided = request.headers.get('X-Outbound-Secret') || '';

      if (!expected || !provided || provided !== expected) {
        return new Response(JSON.stringify({ ok: false, error: 'forbidden' }), {
          status: 403,
          headers: { 'Content-Type': 'application/json' },
        });
      }

      if (!env.SEND_EMAIL) {
        return new Response(JSON.stringify({ ok: false, error: 'outbound_binding_not_configured' }), {
          status: 503,
          headers: { 'Content-Type': 'application/json' },
        });
      }

      try {
        const body = await request.json();
        const { from, to, subject, text, html } = body || {};

        if (!from || !to) {
          return new Response(JSON.stringify({ ok: false, error: 'missing_from_or_to' }), {
            status: 422,
            headers: { 'Content-Type': 'application/json' },
          });
        }

        // Cloudflare EmailMessage binding support
        const rawMime = buildRawMime({ from, to, subject, text, html });
        if (typeof env.SEND_EMAIL.send === 'function') {
          try {
            const { EmailMessage } = await import('cloudflare:email');
            await env.SEND_EMAIL.send(new EmailMessage(from, to, rawMime));
          } catch {
            await env.SEND_EMAIL.send({ from, to, subject, text, html });
          }
        }

        return new Response(JSON.stringify({ ok: true }), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        });
      } catch (err) {
        return new Response(
          JSON.stringify({ ok: false, error: err?.message || 'send_failed' }),
          { status: 502, headers: { 'Content-Type': 'application/json' } }
        );
      }
    }

    return new Response(JSON.stringify({ ok: true, service: 'sahaja-mail-worker' }), {
      status: 200,
      headers: { 'Content-Type': 'application/json' },
    });
  },

  async email(message, env, ctx) {
    try {
      // Reject if too large (>5MB)
      if (message.rawSize && message.rawSize > 5 * 1024 * 1024) {
        message.setReject('Message too large');
        return;
      }

      const raw = new Response(message.raw);
      const buf = await raw.arrayBuffer();
      const sizeKb = Math.round(buf.byteLength / 1024);

      const parser = new PostalMime();
      const parsed = await parser.parse(buf);

      const to = parsed.to?.[0]?.address || message.to;
      const fromEmail = parsed.from?.address || message.from;
      const fromName = parsed.from?.name || '';

      // Truncate to safe size (defense against huge bodies)
      const bodyHtml = (parsed.html || '').slice(0, 1_000_000);
      const bodyText = (parsed.text || '').slice(0, 200_000);

      // Parse attachments metadata & safe base64 payload (<= 2048 KB total, <= 3 files)
      const rawAttachments = Array.isArray(parsed.attachments) ? parsed.attachments : [];
      const attachmentsMeta = [];
      const attachmentsData = [];
      let totalAttachmentKb = 0;
      let attachmentsTruncated = false;

      for (const att of rawAttachments) {
        const contentBytes = att.content instanceof Uint8Array
          ? att.content
          : (att.content ? new Uint8Array(att.content) : new Uint8Array(0));
        const attSizeKb = Math.max(1, Math.ceil(contentBytes.byteLength / 1024));
        const name = (att.filename || 'attachment.bin').slice(0, 120);
        const mime = (att.mimeType || 'application/octet-stream').slice(0, 128);

        attachmentsMeta.push({ name, size_kb: attSizeKb, mime });

        if (
          attachmentsData.length < MAX_ATTACHMENTS_COUNT &&
          totalAttachmentKb + attSizeKb <= MAX_ATTACHMENTS_TOTAL_KB &&
          contentBytes.byteLength > 0
        ) {
          attachmentsData.push({
            name,
            mime,
            size_kb: attSizeKb,
            content_base64: arrayBufferToBase64(contentBytes),
          });
          totalAttachmentKb += attSizeKb;
        } else if (contentBytes.byteLength > 0) {
          attachmentsTruncated = true;
        }
      }

      const payload = {
        to,
        from_name: fromName.slice(0, 255),
        from_email: fromEmail.slice(0, 255),
        subject: (parsed.subject || '(no subject)').slice(0, 500),
        in_reply_to: parsed.inReplyTo || null,
        references: parsed.references || null,
        body_html: bodyHtml || null,
        body_text: bodyText || null,
        size_kb: Math.min(sizeKb, 5000),
        attachments_meta: attachmentsMeta,
        attachments_data: attachmentsData,
        attachments_truncated: attachmentsTruncated,
        received_at: new Date().toISOString(),
      };

      const resp = await fetch(env.WEBHOOK_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Webhook-Secret': env.WEBHOOK_SECRET,
        },
        body: JSON.stringify(payload),
      });

      if (!resp.ok) {
        console.error('Webhook failed', resp.status, await resp.text());
      }
    } catch (err) {
      console.error('Worker error', err);
    }
  },
};
