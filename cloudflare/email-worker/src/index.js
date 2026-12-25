import PostalMime from 'postal-mime';

const MAX_ATTACHMENTS_COUNT = 3;
const MAX_ATTACHMENTS_TOTAL_KB = 2048;

function arrayBufferToBase64(bytes) {
  let binary = '';
  const chunkSize = 0x8000;
  for (let i = 0; i < bytes.length; i += chunkSize) {
    const chunk = bytes.subarray(i, i + chunkSize);
    binary += String.fromCharCode(...chunk);
  }
  return btoa(binary);
}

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
