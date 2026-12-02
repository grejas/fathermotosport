"use client";

import { MessageCircle } from "lucide-react";
import { whatsappUrl } from "@/lib/api/storeSettings";
import { useStoreSettings } from "@/components/layout/StoreSettingsProvider";
import { trackWhatsappClick } from "@/lib/analytics/events";

/** Botón de WhatsApp de «Quiénes somos» (el número sale del panel). */
export function AboutWhatsapp({ label, message }: { label: string; message: string }) {
  const { whatsappDigits } = useStoreSettings();
  const href = whatsappUrl(whatsappDigits, message);
  if (!href) return null;
  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      onClick={() => trackWhatsappClick("about")}
      className="inline-flex items-center gap-2 rounded-xl border border-[#25D366]/40 bg-[#25D366]/10 px-5 py-3 text-sm font-bold text-[#25D366] transition hover:bg-[#25D366]/20"
    >
      <MessageCircle size={16} aria-hidden />
      {label}
    </a>
  );
}
