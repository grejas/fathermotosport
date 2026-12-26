import "server-only";

import sanitizeHtml from "sanitize-html";

/**
 * Sanitiza en el servidor la descripción del producto (RichEditor del panel) antes de
 * mandarla en el HTML. En el navegador, ProductDescription la vuelve a pasar por DOMPurify;
 * acá se quita lo ejecutable (scripts, iframes, on*, javascript:) y se conserva el formato.
 */
export function sanitizeProductHtml(html: string | null | undefined): string {
  if (!html) return "";
  return sanitizeHtml(html, {
    allowedTags: [...sanitizeHtml.defaults.allowedTags, "h1", "h2", "img", "del", "ins", "picture", "source", "video"],
    allowedAttributes: {
      "*": ["class", "style", "title", "lang", "dir", "align", "width", "height", "colspan", "rowspan", "start"],
      a: ["href", "target", "rel"],
      img: ["src", "srcset", "sizes", "alt", "loading"],
      source: ["src", "srcset", "sizes", "type", "media"],
      video: ["src", "poster", "controls", "muted", "loop", "playsinline", "preload"],
    },
    allowedSchemes: ["http", "https", "mailto", "tel"],
    allowProtocolRelative: false,
  });
}
