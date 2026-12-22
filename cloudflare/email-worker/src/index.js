import PostalMime from 'postal-mime';

export default {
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

      const payload = {
        to,
        from_name: fromName.slice(0, 255),
        from_email: fromEmail.slice(0, 255),
        subject: (parsed.subject || '(no subject)').slice(0, 500),
        body_html: bodyHtml || null,
        body_text: bodyText || null,
        size_kb: Math.min(sizeKb, 5000),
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
        // Don't reject — worker retry policy can cause loops. Just log.
      }
    } catch (err) {
      console.error('Worker error', err);
    }
  },
};

