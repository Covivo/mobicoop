import DOMPurify from 'dompurify'

/**
 * HTML that can be displayed whoever wrote it: scripts, event handlers, frames, forms and styles are removed.
 */
export default function sanitizeHtml(html) {
  if (html === null || html === undefined) {
    return ''
  }

  return DOMPurify.sanitize(String(html), {
    USE_PROFILES: { html: true },
    ADD_ATTR: ['target'],
    FORBID_TAGS: ['style', 'form', 'input', 'button', 'textarea', 'select'],
    FORBID_ATTR: ['style']
  })
}
